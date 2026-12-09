<?php

namespace Elegant\Database\Schema;

use Elegant\Support\Str;

class ForeignIdColumnDefinition extends ColumnDefinition
{
    /**
     * @var Blueprint
     */
    protected $blueprint;

    /**
     * @param Blueprint $blueprint
     * @param array<string, mixed> $attributes
     */
    public function __construct(Blueprint $blueprint, array $attributes = [])
    {
        parent::__construct($attributes);

        $this->blueprint = $blueprint;
    }

    /**
     * @param string|null $table
     * @param string $column
     * @return ForeignKeyDefinition
     */
    public function constrained($table = null, $column = 'id')
    {
        $table = $table ?? Str::plural(Str::beforeLast($this->name, '_' . $column));

        return $this->references($column)->on($table);
    }

    /**
     * @param string|array $column
     * @return ForeignKeyDefinition
     */
    public function references($column)
    {
        return $this->blueprint->foreign($this->name)->references($column);
    }
}
