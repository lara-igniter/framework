<?php

namespace Elegant\Database\Schema;

use Closure;
use InvalidArgumentException;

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
     * Determine whether a table exists.
     *
     * @param string $table
     * @return bool
     */
    public static function hasTable($table)
    {
        return app('db')->table_exists($table);
    }

    /**
     * Get the table names on the connection.
     *
     * @return array
     */
    public static function getTableListing()
    {
        $tables = app('db')->list_tables();

        return is_array($tables) ? array_values($tables) : [];
    }

    /**
     * Rename a table.
     *
     * @param string $from
     * @param string $to
     * @return void
     */
    public static function rename($from, $to)
    {
        app('load')->dbforge();

        app('dbforge')->rename_table($from, $to);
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
        return in_array(strtolower($column), static::lowerColumnNames($table), true);
    }

    /**
     * Determine whether a table has all of the given columns.
     *
     * @param string $table
     * @param array $columns
     * @return bool
     */
    public static function hasColumns($table, array $columns)
    {
        $existing = static::lowerColumnNames($table);

        foreach ($columns as $column) {
            if (! in_array(strtolower($column), $existing, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Modify a table when it has a column.
     *
     * @param string $table
     * @param string $column
     * @param Closure $callback
     * @return void
     */
    public static function whenTableHasColumn($table, $column, Closure $callback)
    {
        if (static::hasColumn($table, $column)) {
            static::table($table, $callback);
        }
    }

    /**
     * Modify a table when it does not have a column.
     *
     * @param string $table
     * @param string $column
     * @param Closure $callback
     * @return void
     */
    public static function whenTableDoesntHaveColumn($table, $column, Closure $callback)
    {
        if (! static::hasColumn($table, $column)) {
            static::table($table, $callback);
        }
    }

    /**
     * Get the column names for a table.
     *
     * @param string $table
     * @return array
     */
    public static function getColumnListing($table)
    {
        return collect(static::getColumns($table))->pluck('name')->values()->all();
    }

    /**
     * Get the columns for a table.
     *
     * @param string $table
     * @return array
     */
    public static function getColumns($table)
    {
        $db = app('db');
        $name = $db->dbprefix . $table;

        if ($db->dbdriver === 'sqlite3') {
            return static::sqliteColumns($name);
        }

        $rows = $db->query(
            'SELECT COLUMN_NAME, COLUMN_TYPE, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_COMMENT, COLLATION_NAME'
            . ' FROM INFORMATION_SCHEMA.COLUMNS'
            . ' WHERE TABLE_SCHEMA = DATABASE()'
            . ' AND TABLE_NAME = ' . $db->escape($name)
            . ' ORDER BY ORDINAL_POSITION'
        )->result();

        return collect($rows)->map(function ($row) {
            $extra = (string) static::rowValue($row, 'EXTRA');

            return [
                'name' => (string) static::rowValue($row, 'COLUMN_NAME'),
                'type_name' => (string) static::rowValue($row, 'DATA_TYPE'),
                'type' => (string) static::rowValue($row, 'COLUMN_TYPE'),
                'collation' => static::rowValue($row, 'COLLATION_NAME'),
                'nullable' => strtoupper((string) static::rowValue($row, 'IS_NULLABLE')) === 'YES',
                'default' => static::rowValue($row, 'COLUMN_DEFAULT'),
                'auto_increment' => stripos($extra, 'auto_increment') !== false,
                'comment' => static::rowValue($row, 'COLUMN_COMMENT'),
            ];
        })->all();
    }

    /**
     * Get the data type for a column.
     *
     * @param string $table
     * @param string $column
     * @param bool $fullDefinition
     * @return string
     */
    public static function getColumnType($table, $column, $fullDefinition = false)
    {
        foreach (static::getColumns($table) as $value) {
            if (strtolower($value['name']) === strtolower($column)) {
                return $fullDefinition ? $value['type'] : $value['type_name'];
            }
        }

        throw new InvalidArgumentException("There is no column with name '{$column}' on table '{$table}'.");
    }

    /**
     * Get the indexes for a table.
     *
     * @param string $table
     * @return array
     */
    public static function getIndexes($table)
    {
        $db = app('db');
        $name = $db->dbprefix . $table;

        if ($db->dbdriver === 'sqlite3') {
            return static::sqliteIndexes($name);
        }

        $rows = $db->query('SHOW INDEX FROM ' . $db->escape_identifiers($name))->result();
        $grouped = [];

        foreach ($rows as $row) {
            $index = (string) static::rowValue($row, 'Key_name');

            if (! isset($grouped[$index])) {
                $grouped[$index] = [
                    'name' => $index,
                    'columns' => [],
                    'type' => strtolower((string) static::rowValue($row, 'Index_type')),
                    'unique' => (int) static::rowValue($row, 'Non_unique') === 0,
                    'primary' => $index === 'PRIMARY',
                ];
            }

            $grouped[$index]['columns'][(int) static::rowValue($row, 'Seq_in_index')] = (string) static::rowValue($row, 'Column_name');
        }

        return collect($grouped)->map(function ($index) {
            ksort($index['columns']);
            $index['columns'] = array_values($index['columns']);

            return $index;
        })->values()->all();
    }

    /**
     * Get the index names for a table.
     *
     * @param string $table
     * @return array
     */
    public static function getIndexListing($table)
    {
        return collect(static::getIndexes($table))->pluck('name')->values()->all();
    }

    /**
     * Determine whether a table has an index.
     *
     * The index may be a constraint name or the list of columns it covers.
     * The type is primary, unique, or the index type such as btree.
     *
     * @param string $table
     * @param string|array $index
     * @param string|null $type
     * @return bool
     */
    public static function hasIndex($table, $index, $type = null)
    {
        $type = $type === null ? null : strtolower($type);
        $names = is_array($index) ? [] : static::indexNames($table, $index);

        foreach (static::getIndexes($table) as $value) {
            $typeMatches = $type === null
                || ($type === 'primary' && $value['primary'])
                || ($type === 'unique' && $value['unique'])
                || $type === $value['type'];

            $nameMatches = ! is_array($index) && in_array($value['name'], $names, true);
            $columnMatches = is_array($index) && $value['columns'] === array_values($index);

            if (($nameMatches || $columnMatches) && $typeMatches) {
                return true;
            }
        }

        return false;
    }

    /**
     * Modify a table when it has an index.
     *
     * @param string $table
     * @param string|array $index
     * @param Closure $callback
     * @param string|null $type
     * @return void
     */
    public static function whenTableHasIndex($table, $index, Closure $callback, $type = null)
    {
        if (static::hasIndex($table, $index, $type)) {
            static::table($table, $callback);
        }
    }

    /**
     * Modify a table when it does not have an index.
     *
     * @param string $table
     * @param string|array $index
     * @param Closure $callback
     * @param string|null $type
     * @return void
     */
    public static function whenTableDoesntHaveIndex($table, $index, Closure $callback, $type = null)
    {
        if (! static::hasIndex($table, $index, $type)) {
            static::table($table, $callback);
        }
    }

    /**
     * Get the foreign keys for a table.
     *
     * @param string $table
     * @return array
     */
    public static function getForeignKeys($table)
    {
        $db = app('db');
        $name = $db->dbprefix . $table;

        if ($db->dbdriver === 'sqlite3') {
            return static::sqliteForeignKeys($name);
        }

        $rows = $db->query(
            'SELECT kcu.CONSTRAINT_NAME, kcu.COLUMN_NAME, kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME, kcu.ORDINAL_POSITION, rc.UPDATE_RULE, rc.DELETE_RULE'
            . ' FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE kcu'
            . ' INNER JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS rc'
            . ' ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA'
            . ' AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME'
            . ' AND rc.TABLE_NAME = kcu.TABLE_NAME'
            . ' WHERE kcu.TABLE_SCHEMA = DATABASE()'
            . ' AND kcu.TABLE_NAME = ' . $db->escape($name)
            . ' AND kcu.REFERENCED_TABLE_NAME IS NOT NULL'
            . ' ORDER BY kcu.CONSTRAINT_NAME, kcu.ORDINAL_POSITION'
        )->result();

        $grouped = [];

        foreach ($rows as $row) {
            $constraint = (string) static::rowValue($row, 'CONSTRAINT_NAME');

            if (! isset($grouped[$constraint])) {
                $grouped[$constraint] = [
                    'name' => $constraint,
                    'columns' => [],
                    'foreign_table' => (string) static::rowValue($row, 'REFERENCED_TABLE_NAME'),
                    'foreign_columns' => [],
                    'on_update' => static::rowValue($row, 'UPDATE_RULE'),
                    'on_delete' => static::rowValue($row, 'DELETE_RULE'),
                ];
            }

            $position = (int) static::rowValue($row, 'ORDINAL_POSITION');
            $grouped[$constraint]['columns'][$position] = (string) static::rowValue($row, 'COLUMN_NAME');
            $grouped[$constraint]['foreign_columns'][$position] = (string) static::rowValue($row, 'REFERENCED_COLUMN_NAME');
        }

        return collect($grouped)->map(function ($foreign) {
            ksort($foreign['columns']);
            ksort($foreign['foreign_columns']);
            $foreign['columns'] = array_values($foreign['columns']);
            $foreign['foreign_columns'] = array_values($foreign['foreign_columns']);

            return $foreign;
        })->values()->all();
    }

    /**
     * Determine whether a table has a foreign key.
     *
     * @param string $table
     * @param string|array $foreignKey
     * @return bool
     */
    public static function hasForeignKey($table, $foreignKey)
    {
        foreach (static::getForeignKeys($table) as $value) {
            if ($value['name'] === $foreignKey || $value['columns'] === $foreignKey) {
                return true;
            }
        }

        return false;
    }

    /**
     * Enable foreign key constraints.
     *
     * @return bool
     */
    public static function enableForeignKeyConstraints()
    {
        return static::foreignKeyConstraints(true);
    }

    /**
     * Disable foreign key constraints.
     *
     * @return bool
     */
    public static function disableForeignKeyConstraints()
    {
        return static::foreignKeyConstraints(false);
    }

    /**
     * Run a callback with foreign key constraints disabled.
     *
     * @param Closure $callback
     * @return mixed
     */
    public static function withoutForeignKeyConstraints(Closure $callback)
    {
        static::disableForeignKeyConstraints();

        try {
            return $callback();
        } finally {
            static::enableForeignKeyConstraints();
        }
    }

    /**
     * @param string $table
     * @return array
     */
    protected static function lowerColumnNames($table)
    {
        return collect(static::getColumnListing($table))->map(function ($column) {
            return strtolower($column);
        })->all();
    }

    /**
     * @param string $table
     * @param string $index
     * @return array
     */
    protected static function indexNames($table, $index)
    {
        $names = [$index];

        if (app('db')->dbdriver === 'sqlite3' && strpos($index, $table . '_') !== 0) {
            $names[] = $table . '_' . $index;
        }

        return $names;
    }

    /**
     * @param bool $enabled
     * @return bool
     */
    protected static function foreignKeyConstraints($enabled)
    {
        $db = app('db');

        if ($db->dbdriver === 'sqlite3') {
            $db->query('PRAGMA foreign_keys = ' . ($enabled ? 'ON' : 'OFF'));

            return true;
        }

        $db->query('SET FOREIGN_KEY_CHECKS=' . ($enabled ? '1' : '0'));

        return true;
    }

    /**
     * @param string $table
     * @return array
     */
    protected static function sqliteColumns($table)
    {
        $rows = app('db')->query('PRAGMA table_info(' . app('db')->escape($table) . ')')->result();

        return collect($rows)->map(function ($row) {
            $type = (string) static::rowValue($row, 'type');

            return [
                'name' => (string) static::rowValue($row, 'name'),
                'type_name' => strtolower(strtok($type, '(') ?: $type),
                'type' => $type,
                'collation' => null,
                'nullable' => (int) static::rowValue($row, 'notnull') === 0,
                'default' => static::rowValue($row, 'dflt_value'),
                'auto_increment' => false,
                'comment' => null,
            ];
        })->all();
    }

    /**
     * @param string $table
     * @return array
     */
    protected static function sqliteIndexes($table)
    {
        $db = app('db');
        $rows = $db->query('PRAGMA index_list(' . $db->escape($table) . ')')->result();
        $indexes = [];

        foreach ($rows as $row) {
            $name = (string) static::rowValue($row, 'name');
            $columns = [];
            $info = $db->query('PRAGMA index_info(' . $db->escape($name) . ')')->result();

            foreach ($info as $column) {
                $columns[(int) static::rowValue($column, 'seqno')] = (string) static::rowValue($column, 'name');
            }

            ksort($columns);

            $indexes[] = [
                'name' => $name,
                'columns' => array_values($columns),
                'type' => 'btree',
                'unique' => (int) static::rowValue($row, 'unique') === 1,
                'primary' => (string) static::rowValue($row, 'origin') === 'pk',
            ];
        }

        return $indexes;
    }

    /**
     * @param string $table
     * @return array
     */
    protected static function sqliteForeignKeys($table)
    {
        $db = app('db');
        $rows = $db->query('PRAGMA foreign_key_list(' . $db->escape($table) . ')')->result();
        $grouped = [];

        foreach ($rows as $row) {
            $id = (string) static::rowValue($row, 'id');

            if (! isset($grouped[$id])) {
                $grouped[$id] = [
                    'name' => null,
                    'columns' => [],
                    'foreign_table' => (string) static::rowValue($row, 'table'),
                    'foreign_columns' => [],
                    'on_update' => static::rowValue($row, 'on_update'),
                    'on_delete' => static::rowValue($row, 'on_delete'),
                ];
            }

            $position = (int) static::rowValue($row, 'seq');
            $grouped[$id]['columns'][$position] = (string) static::rowValue($row, 'from');
            $grouped[$id]['foreign_columns'][$position] = (string) static::rowValue($row, 'to');
        }

        return collect($grouped)->map(function ($foreign) {
            ksort($foreign['columns']);
            ksort($foreign['foreign_columns']);
            $foreign['columns'] = array_values($foreign['columns']);
            $foreign['foreign_columns'] = array_values($foreign['foreign_columns']);

            return $foreign;
        })->values()->all();
    }

    /**
     * @param object $row
     * @param string $name
     * @return mixed
     */
    protected static function rowValue($row, $name)
    {
        if (isset($row->{$name})) {
            return $row->{$name};
        }

        $lower = strtolower($name);

        return isset($row->{$lower}) ? $row->{$lower} : null;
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
