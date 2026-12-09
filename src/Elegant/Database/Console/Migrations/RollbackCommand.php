<?php

namespace Elegant\Database\Console\Migrations;

use Elegant\Console\Prohibitable;

class RollbackCommand extends MigrateCommand
{
    use Prohibitable;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected string $signature = 'migrate:rollback
                                    {--step= : The number of migrations to be reverted}
                                    {--batch= : The batch of migrations (identified by their batch number) to be reverted}
                                    {--pretend : Dump the SQL queries that would be run}
                                    {--force : Force the operation to run when in production}';

    /**
     * The default name (used for routing).
     *
     * @var string|null
     */
    protected static ?string $defaultName = 'migrate:rollback';

    /**
     * The console command description.
     *
     * @var string
     */
    protected string $description = 'Rollback the last migration batch';

    /**
     * Execute the console command.
     *
     * Without --step or --batch the whole last batch is rolled back.
     * --step reverts that many migrations, newest first.
     * --batch reverts every migration stored with that batch number.
     * When both are passed, --step is used.
     * --pretend prints the SQL and leaves the database unchanged.
     *
     * @return int
     */
    public function handle(): int
    {
        if ($this->isProhibited() || !$this->confirmToProceed()) {
            return 1;
        }

        $step = $this->optionalInt($this->option('step'));
        $batch = $this->optionalInt($this->option('batch'));

        if ($batch !== null && $batch < 1) {
            throw new \RuntimeException('The --batch option must be a positive batch number.');
        }

        $this->migrator()->rollback($step, $batch, (bool) $this->option('pretend'));

        return 0;
    }

    /**
     * @param mixed $value
     * @return int|null
     */
    protected function optionalInt($value): ?int
    {
        if ($value === null || $value === false || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
