<?php

namespace Elegant\Database\Schema;

use Elegant\Support\Arr;

class ForeignKeyDefinition
{
    /**
     * @var array<string, mixed>
     */
    protected $command;

    /**
     * @param array<string, mixed> $command
     */
    public function __construct(array &$command)
    {
        $this->command = &$command;
    }

    /**
     * @param string|array $columns
     * @return $this
     */
    public function references($columns)
    {
        $this->command['references'] = Arr::wrap($columns);

        return $this;
    }

    /**
     * @param string $table
     * @return $this
     */
    public function on($table)
    {
        $this->command['on'] = (string) $table;

        return $this;
    }

    /**
     * @param string $action
     * @return $this
     */
    public function onDelete($action)
    {
        $this->command['onDelete'] = $action;

        return $this;
    }

    /**
     * @param string $action
     * @return $this
     */
    public function onUpdate($action)
    {
        $this->command['onUpdate'] = $action;

        return $this;
    }

    /**
     * @return $this
     */
    public function cascadeOnUpdate()
    {
        return $this->onUpdate('cascade');
    }

    /**
     * @return $this
     */
    public function cascadeOnDelete()
    {
        return $this->onDelete('cascade');
    }

    /**
     * @return $this
     */
    public function restrictOnDelete()
    {
        return $this->onDelete('restrict');
    }

    /**
     * @return $this
     */
    public function nullOnDelete()
    {
        return $this->onDelete('set null');
    }
}
