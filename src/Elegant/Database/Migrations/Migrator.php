<?php

namespace Elegant\Database\Migrations;

use Elegant\Console\OutputStyle;
use RuntimeException;

class Migrator
{
    /**
     * @var MigrationRepository|null
     */
    protected $repository;

    /**
     * @var bool
     */
    protected $libraryLoaded = false;

    /**
     * @var callable|null
     */
    protected $outputHandler = null;

    /**
     * Run pending migrations. An optional version runs only files up to that timestamp.
     *
     * @param string|null $version
     * @param bool $pretend
     * @return void
     */
    public function run(?string $version = null, bool $pretend = false): void
    {
        $this->boot();

        $pending = $this->pending($version);

        if ($pending === []) {
            $this->line('Nothing to migrate.', 'green');

            return;
        }

        $batch = $this->repository()->getNextBatchNumber();

        foreach ($pending as $name => $path) {
            $this->runUp($name, $path, $batch, $pretend);
        }
    }

    /**
     * Roll back the last batch, the last N migrations, or one batch number.
     *
     * $steps wins when it is set, matching Laravel: --step and --batch are alternatives.
     *
     * @param int|null $steps
     * @param int|null $batch
     * @param bool $pretend
     * @return void
     */
    public function rollback(?int $steps = null, ?int $batch = null, bool $pretend = false): void
    {
        $this->boot();

        if ($steps !== null && $steps > 0) {
            $migrations = $this->repository()->getMigrations($steps);
        } elseif ($batch !== null && $batch > 0) {
            $migrations = $this->repository()->getMigrationsByBatch($batch);
        } else {
            $migrations = $this->repository()->getLast();
        }

        $this->rollbackMigrations($migrations, true, $pretend);
    }

    /**
     * Roll back every migration that has been run.
     *
     * @return void
     */
    public function reset(): void
    {
        $this->boot();

        $migrations = array_reverse($this->repository()->getRan());
        $rows = [];

        foreach ($migrations as $name) {
            $rows[] = (object) ['migration' => $name];
        }

        $this->rollbackMigrations($rows);
    }

    /**
     * Roll every migration back, then run them again as one batch.
     *
     * @return void
     */
    public function fresh(): void
    {
        $this->boot();
        $this->rollbackMigrations($this->allRanRows(), false);
        $this->run();
    }

    /**
     * Roll every migration back with output, then run them again.
     *
     * @return void
     */
    public function refresh(): void
    {
        $this->reset();
        $this->run();
    }

    /**
     * @return array{table_exists: bool, ran: int, migrations: array<int, array{migration: string, batch: int|null, ran: bool}>}
     */
    public function status(): array
    {
        $this->boot();

        $batches = $this->repository()->getMigrationBatches();
        $migrations = [];

        foreach ($this->migrationFiles() as $name => $path) {
            $ran = array_key_exists($name, $batches);
            $migrations[] = [
                'migration' => $name,
                'batch' => $ran ? $batches[$name] : null,
                'ran' => $ran,
            ];
        }

        usort($migrations, function (array $left, array $right): int {
            $leftBatch = $left['batch'] === null ? PHP_INT_MAX : $left['batch'];
            $rightBatch = $right['batch'] === null ? PHP_INT_MAX : $right['batch'];

            if ($leftBatch === $rightBatch) {
                return strcmp($left['migration'], $right['migration']);
            }

            return $leftBatch < $rightBatch ? -1 : 1;
        });

        return [
            'table_exists' => true,
            'ran' => count($batches),
            'migrations' => $migrations,
        ];
    }

    /**
     * @return bool
     */
    public function hasRunAnyMigrations(): bool
    {
        $this->boot();

        return $this->repository()->getRan() !== [];
    }

    /**
     * @param callable(string $text, string $color): void $handler
     * @return $this
     */
    public function setOutput(callable $handler): self
    {
        $this->outputHandler = $handler;

        return $this;
    }

    /**
     * @param string|null $version
     * @return array<string, string>
     */
    protected function pending(?string $version): array
    {
        $ran = $this->repository()->getRan();
        $pending = [];

        foreach ($this->migrationFiles() as $name => $path) {
            if (in_array($name, $ran, true)) {
                continue;
            }

            if ($version !== null && strcmp($this->migrationNumber($name), $version) > 0) {
                continue;
            }

            $pending[$name] = $path;
        }

        return $pending;
    }

    /**
     * @param string $name
     * @param string $path
     * @param int $batch
     * @param bool $pretend
     * @return void
     */
    protected function runUp(string $name, string $path, int $batch, bool $pretend = false): void
    {
        if ($pretend) {
            $this->line(str_pad('Pretending:', 14) . $this->colorize($name), 'yellow');
            $this->writeQueries($this->pretendMigration($path, 'up'));

            return;
        }

        $this->line(str_pad('Migrating:', 11) . $this->colorize($name), 'yellow');

        $started = microtime(true);
        $this->runMigration($path, 'up');
        $this->repository()->log($name, $batch);
        $runTime = number_format(microtime(true) - $started, 2);

        $this->line(str_pad('Migrated:', 11) . $this->colorize($name . ' (' . $runTime . 's)'), 'green');
    }

    /**
     * @param array<int, object> $migrations
     * @param bool $output
     * @param bool $pretend
     * @return void
     */
    protected function rollbackMigrations(array $migrations, bool $output = true, bool $pretend = false): void
    {
        if ($migrations === []) {
            if ($output) {
                $this->line('Nothing to rollback.', 'green');
            }

            return;
        }

        $files = $this->migrationFiles();

        foreach ($migrations as $migration) {
            $name = $migration->migration;

            if (!isset($files[$name])) {
                throw new RuntimeException('Migration not found: ' . $name);
            }

            if ($pretend) {
                if ($output) {
                    $this->line(str_pad('Pretending:', 14) . $this->colorize($name), 'yellow');
                    $this->writeQueries($this->pretendMigration($files[$name], 'down'));
                }

                continue;
            }

            if ($output) {
                $this->line(str_pad('Rolling back:', 14) . $this->colorize($name), 'yellow');
            }

            $started = microtime(true);
            $this->runMigration($files[$name], 'down');
            $this->repository()->delete($migration);

            if ($output) {
                $runTime = number_format(microtime(true) - $started, 2);
                $this->line(str_pad('Rolled back:', 14) . $this->colorize($name . ' (' . $runTime . 's)'), 'green');
            }
        }
    }

    /**
     * @param string $path
     * @param string $method
     * @return void
     */
    protected function runMigration(string $path, string $method): void
    {
        $class = $this->migrationClass($path);

        if (!class_exists($class, false)) {
            require_once $path;
        }

        if (!class_exists($class, false)) {
            throw new RuntimeException('Migration class [' . $class . '] was not found in ' . $path . '.');
        }

        $instance = new $class();
        $instance->{$method}();
    }

    /**
     * Run a migration method while write queries are recorded and not executed.
     *
     * @param string $path
     * @param string $method
     * @return array<int, string>
     */
    protected function pretendMigration(string $path, string $method): array
    {
        $class = $this->migrationClass($path);

        if (!class_exists($class, false)) {
            require_once $path;
        }

        if (!class_exists($class, false)) {
            throw new RuntimeException('Migration class [' . $class . '] was not found in ' . $path . '.');
        }

        $instance = new $class();
        $ci = get_instance();
        $realDb = $ci->db;
        $realDb->reset_query();
        $driver = $this->pretendDriver($realDb);
        $forge = isset($ci->dbforge) ? $ci->dbforge : null;
        $forgeProperty = null;
        $forgeDb = null;

        $ci->db = $driver;

        if (is_object($forge)) {
            $forgeProperty = $this->forgeDatabaseProperty($forge);
            $forgeDb = $forgeProperty->getValue($forge);
            $forgeProperty->setValue($forge, $driver);
        }

        try {
            $instance->{$method}();
        } finally {
            $ci->db = $realDb;

            if ($forgeProperty !== null) {
                $forgeProperty->setValue($forge, $forgeDb);
            }
        }

        return $driver->pretendQueries;
    }

    /**
     * @param array<int, string> $queries
     * @return void
     */
    protected function writeQueries(array $queries): void
    {
        foreach ($queries as $sql) {
            $this->line('    ' . $sql);
        }
    }

    /**
     * @param object $db
     * @return object
     */
    protected function pretendDriver($db)
    {
        $parent = get_class($db);

        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $parent)) {
            throw new RuntimeException('Cannot pretend with database driver [' . $parent . '].');
        }

        $class = 'ElegantPretend' . $parent;

        if (!class_exists($class, false)) {
            $code = 'class ' . $class . ' extends ' . $parent . ' {'
                . 'public $pretendQueries = array();'
                . 'public function query($sql, $binds = FALSE, $return_object = NULL) {'
                . '$statement = $sql;'
                . 'if ($binds !== FALSE) { $statement = $this->compile_binds($sql, $binds); }'
                . 'if ($this->pretendIsRead($statement)) { return parent::query($sql, $binds, $return_object); }'
                . '$this->pretendQueries[] = $statement;'
                . 'return TRUE;'
                . '}'
                . 'protected function pretendIsRead($sql) {'
                . 'return (bool) preg_match(\'/^\\s*(SELECT|SHOW|DESCRIBE|DESC|EXPLAIN|PRAGMA)\\b/i\', $sql);'
                . '}'
                . '}';

            try {
                eval($code);
            } catch (\Throwable $exception) {
                throw new RuntimeException('Pretend is not available on this PHP build.', 0, $exception);
            }
        }

        $pretend = (new \ReflectionClass($class))->newInstanceWithoutConstructor();
        $reflection = new \ReflectionClass($db);

        do {
            foreach ($reflection->getProperties() as $property) {
                if ($property->isStatic()) {
                    continue;
                }

                $property->setAccessible(true);
                $property->setValue($pretend, $property->getValue($db));
            }

            $reflection = $reflection->getParentClass();
        } while ($reflection instanceof \ReflectionClass);

        $pretend->pretendQueries = [];

        return $pretend;
    }

    /**
     * @param object $forge
     * @return \ReflectionProperty
     */
    protected function forgeDatabaseProperty($forge): \ReflectionProperty
    {
        $reflection = new \ReflectionClass($forge);

        while ($reflection instanceof \ReflectionClass) {
            if ($reflection->hasProperty('db')) {
                $property = $reflection->getProperty('db');
                $property->setAccessible(true);

                return $property;
            }

            $reflection = $reflection->getParentClass();
        }

        throw new RuntimeException('The database forge has no database connection to pretend against.');
    }

    /**
     * @return array<int, object>
     */
    protected function allRanRows(): array
    {
        $rows = [];

        foreach (array_reverse($this->repository()->getRan()) as $name) {
            $rows[] = (object) ['migration' => $name];
        }

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    protected function migrationFiles(): array
    {
        $this->boot();

        $files = [];
        $path = rtrim(config_item('migration_path'), '/\\') . DIRECTORY_SEPARATOR;

        foreach (glob($path . '*_*.php') as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);

            if (!preg_match('/^\d{14}_\w+$/', $name)) {
                continue;
            }

            $files[$name] = $file;
        }

        ksort($files);

        return $files;
    }

    /**
     * @param string $path
     * @return string
     */
    protected function migrationClass(string $path): string
    {
        $name = pathinfo($path, PATHINFO_FILENAME);
        $parts = explode('_', $name);
        array_shift($parts);

        return 'Migration_' . ucfirst(strtolower(implode('_', $parts)));
    }

    /**
     * @param string $name
     * @return string
     */
    protected function migrationNumber(string $name): string
    {
        return substr($name, 0, 14);
    }

    /**
     * @return MigrationRepository
     */
    protected function repository(): MigrationRepository
    {
        return $this->repository;
    }

    /**
     * @return void
     */
    protected function boot(): void
    {
        if ($this->repository === null) {
            $this->repository = new MigrationRepository();
            $this->repository->prepare();
        }

        if (!$this->libraryLoaded) {
            app('load')->dbforge();

            if (!class_exists('CI_Migration', false)) {
                require_once BASEPATH . 'libraries/Migration.php';
            }

            $this->libraryLoaded = true;
        }
    }

    /**
     * @param string $text
     * @param string $color
     * @return void
     */
    protected function line(string $text, string $color = 'white'): void
    {
        if ($this->outputHandler !== null) {
            ($this->outputHandler)($text, $color);

            return;
        }

        OutputStyle::write($text, $color);
    }

    /**
     * @param string $text
     * @return string
     */
    protected function colorize(string $text): string
    {
        return OutputStyle::wrap(OutputStyle::color($text, 'light_gray'), 120, 3);
    }
}
