<?php

namespace Elegant\Database\Schema;

use Closure;

class Schema
{
    /**
     * The default string length for migrations.
     *
     * @var int
     */
    public static $defaultStringLength = 255;

    public static $types = array(
        'integer' => 'INT',
        'int' => 'INT',
        'bigint' => 'BIGINT',
        'decimal' => 'DECIMAL',
        'string' => 'VARCHAR',
        'varchar' => 'VARCHAR',
        'char' => 'CHAR',
        'text' => 'TEXT',
        'longtext' => 'LONGTEXT',
        'date' => 'DATE',
        'datetime' => 'DATETIME',
        'boolean' => 'TINYINT',
        'tinyint' => 'TINYINT'
    );

    /**
     * Create a new table.
     *
     * @param string $table
     * @param Closure $callback
     * @return void
     */
    public static function create($table, Closure $callback)
    {
        $blueprint = new Blueprint($table);

        $blueprint->create();

        $callback($blueprint);

        $blueprint->build();
    }

    /**
     * Modify an existing table.
     *
     * Column methods are the same ones used by {@see create()}: a call such as
     * `$table->boolean('is_draft')->default(false)->after('notes')` adds the
     * column. Drop and index commands run in the same callback.
     *
     * @param string $table
     * @param Closure $callback
     * @return void
     */
    public static function table($table, Closure $callback)
    {
        $blueprint = new Blueprint($table);

        $callback($blueprint);

        $blueprint->build();
    }

    /**
     * Drop a table.
     *
     * @param string $table
     * @return void
     */
    public static function drop($table)
    {
        (new Blueprint($table))->dropTable(false);
    }

    /**
     * Drop a table if it exists.
     *
     * @param string $table
     * @return void
     */
    public static function dropIfExists($table)
    {
        (new Blueprint($table))->dropTable(true);
    }

    /**
     * @param string $table
     * @return void
     */
    public static function dropIfExist($table)
    {
        static::dropIfExists($table);
    }

    /**
     * Determine whether a table has a column.
     *
     * @param string $table
     * @param string $column
     * @return bool
     */
    public static function hasColumn($table, $column)
    {
        return app('db')->field_exists($column, $table);
    }

    /**
     * Drop columns from an existing table.
     *
     * @param string $table
     * @param string|array $columns
     * @return void
     */
    public static function dropColumns($table, $columns)
    {
        static::table($table, function (Blueprint $blueprint) use ($columns) {
            $blueprint->dropColumn($columns);
        });
    }

    static public function addColumn($table, $name, $type, $options = [], $after_column = '')
    {
        $column = [];

        if (isset(self::$types[strtolower($type)])) {
            $column = array('type' => self::$types[$type]);
        } elseif ($type == 'auto_increment_integer') {
            $column = array('type' => 'INT', 'unsigned' => TRUE, 'auto_increment' => TRUE);
        } elseif ($type == 'timestamps') {
            self::addColumn($table, 'created_at', 'datetime');
            self::addColumn($table, 'updated_at', 'datetime');

            return;
        }

        app('load')->dbforge();

        app('dbforge')->add_column($table, array($name => array_merge($column, $options)), $after_column);
    }

    public static function removeColumn($table, $name)
    {
        app('load')->dbforge();

        app('dbforge')->drop_column($table, $name);
    }

    static public function renameColumn($table, $name, $new_name)
    {
        app('load')->dbforge();

        $field_data = app('db')->field_data($table);
        $types = [];

        foreach ($field_data as $col) {
            $types[$col->name] = $col->type;
        }

        app('dbforge')->modify_column($table, [$name => ['name' => $new_name, 'type' => $types[$name]]]);
    }

    static public function modifyColumn($table, $name, $type, $options = array())
    {
        $column = ['type' => self::$types[strtolower($type)]];

        app('load')->dbforge();

        app('dbforge')->modify_column($table, [$name => array_merge($column, $options)]);
    }
}
