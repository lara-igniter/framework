<?php

namespace Elegant\Database\Migrations;

use RuntimeException;

/**
 * Laravel-style migration log: one row per migration, grouped by batch.
 */
class MigrationRepository
{
    /**
     * @var string|null
     */
    protected $table;

    /**
     * Create the batch log when missing, and refuse the old single-version table.
     *
     * @return void
     */
    public function prepare(): void
    {
        $db = app('db');

        if (!$db->table_exists($this->table())) {
            $this->createRepository();

            return;
        }

        $fields = $db->list_fields($this->table());

        if (in_array('version', $fields, true) && !in_array('migration', $fields, true)) {
            throw new RuntimeException(
                'The migrations table still stores a single version. Convert it to the id/migration/batch table before running migrate.'
            );
        }
    }

    /**
     * @return array<int, string>
     */
    public function getRan(): array
    {
        $names = [];

        foreach ($this->rows('batch', 'ASC') as $row) {
            $names[] = $row->migration;
        }

        return $names;
    }

    /**
     * Migrations from the latest batch, newest file first.
     *
     * @return array<int, object>
     */
    public function getLast(): array
    {
        $batch = $this->getLastBatchNumber();

        if ($batch < 1) {
            return [];
        }

        $db = app('db');
        $db->reset_query();
        $db->where('batch', $batch);
        $db->order_by('migration', 'DESC');

        return $db->get($this->table())->result();
    }

    /**
     * Every migration from one batch, newest file first.
     *
     * @param int $batch
     * @return array<int, object>
     */
    public function getMigrationsByBatch(int $batch): array
    {
        if ($batch < 1) {
            return [];
        }

        $db = app('db');
        $db->reset_query();
        $db->where('batch', $batch);
        $db->order_by('migration', 'DESC');

        return $db->get($this->table())->result();
    }

    /**
     * The last migrations, newest batch and file first.
     *
     * @param int $steps
     * @return array<int, object>
     */
    public function getMigrations(int $steps): array
    {
        if ($steps < 1) {
            return [];
        }

        $db = app('db');
        $db->reset_query();
        $db->order_by('batch', 'DESC');
        $db->order_by('migration', 'DESC');
        $db->limit($steps);

        return $db->get($this->table())->result();
    }

    /**
     * @return array<string, int>
     */
    public function getMigrationBatches(): array
    {
        $batches = [];

        foreach ($this->rows('batch', 'ASC') as $row) {
            $batches[$row->migration] = (int) $row->batch;
        }

        return $batches;
    }

    /**
     * @param string $file
     * @param int $batch
     * @return void
     */
    public function log(string $file, int $batch): void
    {
        $db = app('db');
        $db->reset_query();

        $saved = $db->insert($this->table(), [
            'migration' => $file,
            'batch' => $batch,
        ]);

        if ($saved === false) {
            throw new RuntimeException('Failed to record migration [' . $file . '].');
        }
    }

    /**
     * @param object $migration
     * @return void
     */
    public function delete($migration): void
    {
        $db = app('db');
        $db->reset_query();
        $db->delete($this->table(), ['migration' => $migration->migration]);
    }

    /**
     * @return int
     */
    public function getNextBatchNumber(): int
    {
        return $this->getLastBatchNumber() + 1;
    }

    /**
     * @return int
     */
    public function getLastBatchNumber(): int
    {
        $db = app('db');
        $db->reset_query();
        $db->select_max('batch', 'batch');
        $row = $db->get($this->table())->row();

        return (int) ($row->batch ?? 0);
    }

    /**
     * @return bool
     */
    public function repositoryExists(): bool
    {
        return app('db')->table_exists($this->table());
    }

    /**
     * @return string
     */
    public function table(): string
    {
        if ($this->table !== null) {
            return $this->table;
        }

        app('load')->config('migration');
        $name = config_item('migration_table');

        return $this->table = is_string($name) && $name !== '' ? $name : 'migrations';
    }

    /**
     * @return void
     */
    protected function createRepository(): void
    {
        app('load')->dbforge();
        $forge = app('dbforge');
        $forge->fields = [];
        $forge->keys = [];
        $forge->primary_keys = [];
        $forge->foreign_keys = [];

        $forge->increments('id');
        $forge->string('migration');
        $forge->integer('batch');
        $forge->create_table($this->table(), true);
    }

    /**
     * @param string $column
     * @param string $direction
     * @return array<int, object>
     */
    protected function rows(string $column, string $direction): array
    {
        $db = app('db');
        $db->reset_query();
        $db->order_by($column, $direction);
        $db->order_by('migration', 'ASC');

        return $db->get($this->table())->result();
    }
}
