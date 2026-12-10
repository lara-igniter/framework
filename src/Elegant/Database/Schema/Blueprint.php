<?php

namespace Elegant\Database\Schema;

use Closure;
use Elegant\Support\Arr;
use Elegant\Support\Traits\Macroable;
use RuntimeException;

class Blueprint
{
    use Macroable;

    /**
     * The table the blueprint describes.
     *
     * @var string
     */
    protected $table = '';

    /**
     * The columns that should be added to the table.
     *
     * @var ColumnDefinition[]
     */
    protected $columns = [];

    /**
     * Whether this blueprint creates a table.
     *
     * @var bool
     */
    protected $creating = false;

    /**
     * Column that following columns should be placed after.
     *
     * @var string|null
     */
    protected $after;

    /**
     * Index, unique, primary, and drop commands.
     *
     * @var array<int, array<string, mixed>>
     */
    protected $commands = [];

    /**
     * MySQL storage engine used when creating the table.
     *
     * @var string|null
     */
    public $engine;

    /**
     * Character set used when creating the table.
     *
     * @var string|null
     */
    public $charset;

    /**
     * Collation used when creating the table.
     *
     * @var string|null
     */
    public $collation;

    /**
     * Table comment used when creating the table.
     *
     * @var string|null
     */
    public $comment;

    public function __construct($table)
    {
        $this->table = $table;
    }

    /**
     * Indicate that the blueprint creates a new table.
     *
     * @return $this
     */
    public function create()
    {
        $this->creating = true;

        return $this;
    }

    /**
     * Specify the storage engine that should be used for the table.
     *
     * @param string $engine
     * @return void
     */
    public function engine($engine)
    {
        $this->engine = $engine;
    }

    /**
     * Specify that the InnoDB storage engine should be used for the table.
     *
     * @return void
     */
    public function innoDb()
    {
        $this->engine('InnoDB');
    }

    /**
     * Specify the character set that should be used for the table.
     *
     * @param string $charset
     * @return void
     */
    public function charset($charset)
    {
        $this->charset = $charset;
    }

    /**
     * Specify the collation that should be used for the table.
     *
     * @param string $collation
     * @return void
     */
    public function collation($collation)
    {
        $this->collation = $collation;
    }

    /**
     * Add a comment to the table.
     *
     * @param string $comment
     * @return $this
     */
    public function comment($comment)
    {
        $this->comment = $comment;

        return $this;
    }

    /**
     * Execute the blueprint against the database.
     *
     * @return void
     */
    public function build(): void
    {
        $this->pullFluentIndexes();

        app('load')->dbforge();

        if ($this->creating) {
            $this->buildCreate();

            return;
        }

        $this->buildAlter();
    }

    public function createTable()
    {
        $this->create();
        $this->build();
    }

    public function dropTable($exists = false)
    {
        app('load')->dbforge();

        app('dbforge')->drop_table($this->getTable(), $exists);
    }

    /**
     * Create a new auto-incrementing big integer (8-byte) column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function id(string $column = 'id')
    {
        return $this->bigIncrements($column);
    }

    /**
     * Create a new auto-incrementing integer (4-byte) column on the table
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function increments(string $column)
    {
        $this->primary($column);

        return $this->unsignedInteger($column, true);
    }

    /**
     * Create a new auto-incrementing integer (4-byte) column on the table
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function integerIncrements(string $column)
    {
        $this->primary($column);

        return $this->unsignedInteger($column, true);
    }

    /**
     * Create a new auto-incrementing tiny integer (1-byte) column on the table
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function tinyIncrements(string $column)
    {
        $this->primary($column);

        return $this->unsignedTinyInteger($column, true);
    }

    /**
     * Create a new auto-incrementing small integer (2-byte) column on the table
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function smallIncrements(string $column)
    {
        $this->primary($column);

        return $this->unsignedSmallInteger($column, true);
    }

    /**
     * Create a new auto-incrementing medium integer (3-byte) column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function mediumIncrements(string $column)
    {
        $this->primary($column);

        return $this->unsignedMediumInteger($column, true);
    }

    /**
     * Create a new auto-incrementing big integer (8-byte) column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function bigIncrements(string $column)
    {
        $this->primary($column);

        return $this->unsignedBigInteger($column, true);
    }

    /**
     * Create a new char column on the table.
     *
     * @param string $column
     * @param int|null $length
     * @return ColumnDefinition
     */
    public function char(string $column, int $length = null)
    {
        $length = $length ?: Schema::$defaultStringLength;

        return $this->addColumn('CHAR', $column, [
            'constraint' => $length
        ]);
    }


    /**
     * Create a new string column on the table.
     *
     * @param string $column
     * @param int|null $length
     * @return ColumnDefinition
     */
    public function string(string $column, int $length = null)
    {
        $length = $length ?: Schema::$defaultStringLength;

        return $this->addColumn('VARCHAR', $column, [
            'constraint' => $length
        ]);
    }

    /**
     * Create a new tiny text column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function tinyText(string $column)
    {
        return $this->addColumn('TINYTEXT', $column);
    }

    /**
     * Create a new text column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function text(string $column)
    {
        return $this->addColumn('TEXT', $column);
    }

    /**
     * Create a new medium text column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function mediumText(string $column)
    {
        return $this->addColumn('MEDIUMTEXT', $column);
    }

    /**
     * Create a new long text column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function longText(string $column)
    {
        return $this->addColumn('LONGTEXT', $column);
    }

    /**
     * Create a new integer (4-byte) column on the table.
     *
     * @param string $column
     * @param bool $autoIncrement
     * @param bool $unsigned
     * @return ColumnDefinition
     */
    public function integer(string $column, bool $autoIncrement = false, bool $unsigned = false)
    {
        return $this->addColumn('INT', $column, [
            'auto_increment' => $autoIncrement,
            'unsigned' => $unsigned
        ]);
    }

    /**
     * Create a new tiny integer (1-byte) column on the table.
     *
     * @param string $column
     * @param bool $autoIncrement
     * @param bool $unsigned
     * @return ColumnDefinition
     */
    public function tinyInteger(string $column, bool $autoIncrement = false, bool $unsigned = false)
    {
        return $this->addColumn('TINYINT', $column, [
            'auto_increment' => $autoIncrement,
            'unsigned' => $unsigned
        ]);
    }

    /**
     * Create a new small integer (2-byte) column on the table.
     *
     * @param string $column
     * @param bool $autoIncrement
     * @param bool $unsigned
     * @return ColumnDefinition
     */
    public function smallInteger(string $column, bool $autoIncrement = false, bool $unsigned = false)
    {
        return $this->addColumn('SMALLINT', $column, [
            'auto_increment' => $autoIncrement,
            'unsigned' => $unsigned
        ]);
    }

    /**
     * Create a new medium integer (3-byte) column on the table.
     *
     * @param string $column
     * @param bool $autoIncrement
     * @param bool $unsigned
     * @return ColumnDefinition
     */
    public function mediumInteger(string $column, bool $autoIncrement = false, bool $unsigned = false)
    {
        return $this->addColumn('MEDIUMINT', $column, [
            'auto_increment' => $autoIncrement,
            'unsigned' => $unsigned
        ]);
    }

    /**
     * Create a new big integer (8-byte) column on the table.
     *
     * @param string $column
     * @param bool $autoIncrement
     * @param bool $unsigned
     * @return ColumnDefinition
     */
    public function bigInteger(string $column, bool $autoIncrement = false, bool $unsigned = false)
    {
        return $this->addColumn('BIGINT', $column, [
            'auto_increment' => $autoIncrement,
            'unsigned' => $unsigned
        ]);
    }

    /**
     * Create a new unsigned integer (4-byte) column on the table.
     *
     * @param string $column
     * @param bool $autoIncrement
     * @return ColumnDefinition
     */
    public function unsignedInteger(string $column, bool $autoIncrement = false)
    {
        return $this->integer($column, $autoIncrement, true);
    }

    /**
     * Create a new unsigned tiny integer (1-byte) column on the table.
     *
     * @param string $column
     * @param bool $autoIncrement
     * @return ColumnDefinition
     */
    public function unsignedTinyInteger(string $column, bool $autoIncrement = false)
    {
        return $this->tinyInteger($column, $autoIncrement, true);
    }

    /**
     * Create a new unsigned small integer (2-byte) column on the table.
     *
     * @param string $column
     * @param bool $autoIncrement
     * @return ColumnDefinition
     */
    public function unsignedSmallInteger(string $column, bool $autoIncrement = false)
    {
        return $this->smallInteger($column, $autoIncrement, true);
    }

    /**
     * Create a new unsigned medium integer (3-byte) column on the table.
     *
     * @param string $column
     * @param bool $autoIncrement
     * @return ColumnDefinition
     */
    public function unsignedMediumInteger(string $column, bool $autoIncrement = false)
    {
        return $this->mediumInteger($column, $autoIncrement, true);
    }

    /**
     * Create a new unsigned big integer (8-byte) column on the table.
     *
     * @param string $column
     * @param bool $autoIncrement
     * @return ColumnDefinition
     */
    public function unsignedBigInteger(string $column, bool $autoIncrement = false)
    {
        return $this->bigInteger($column, $autoIncrement, true);
    }


    /**
     * Create a new unsigned big integer foreign ID column.
     *
     * @param string $column
     * @return ForeignIdColumnDefinition
     */
    public function foreignId($column)
    {
        return $this->addForeignIdColumn('BIGINT', $column, [
            'unsigned' => true,
        ]);
    }

    /**
     * Create a foreign ID column for the given model.
     *
     * @param object|string $model
     * @param string|null $column
     * @return ForeignIdColumnDefinition
     */
    public function foreignIdFor($model, $column = null)
    {
        if (is_string($model)) {
            $model = new $model;
        }

        $name = $column ?: $model->getForeignKey();

        if (method_exists($model, 'getKeyType') && $model->getKeyType() !== 'int') {
            return $this->foreignUuid($name);
        }

        return $this->foreignId($name);
    }

    /**
     * Create a new float column on the table.
     *
     * @param string $column
     * @param int $total
     * @param int $places
     * @param bool $unsigned
     * @return ColumnDefinition
     */
    public function float(string $column, int $total = 8, int $places = 2, bool $unsigned = false)
    {
        return $this->addColumn('FLOAT', $column, [
            'constraint' => $total . ',' . $places,
            'unsigned' => $unsigned
        ]);
    }

    /**
     * Create a new double column on the table.
     *
     * @param string $column
     * @param int|null $total
     * @param int|null $places
     * @param bool $unsigned
     * @return ColumnDefinition
     */
    public function double(string $column, int $total = null, int $places = null, bool $unsigned = false)
    {
        $parameters = ['unsigned' => $unsigned];

        if ($total !== null && $places !== null) {
            $parameters['constraint'] = $total . ',' . $places;
        }

        return $this->addColumn('DOUBLE', $column, $parameters);
    }

    /**
     * Create a new decimal column on the table.
     *
     * @param string $column
     * @param int $total
     * @param int $places
     * @param bool $unsigned
     * @return ColumnDefinition
     */
    public function decimal(string $column, int $total = 8, int $places = 2, bool $unsigned = false)
    {
        return $this->addColumn('DECIMAL', $column, [
            'constraint' => $total . ',' . $places,
            'unsigned' => $unsigned
        ]);
    }

    /**
     * Create a new unsigned float column on the table.
     *
     * @param string $column
     * @param int $total
     * @param int $places
     * @return ColumnDefinition
     */
    public function unsignedFloat(string $column, int $total = 8, int $places = 2)
    {
        return $this->float($column, $total, $places, true);
    }

    /**
     * Create a new unsigned double column on the table.
     *
     * @param string $column
     * @param int|null $total
     * @param int|null $places
     * @return ColumnDefinition
     */
    public function unsignedDouble(string $column, int $total = null, int $places = null)
    {
        return $this->double($column, $total, $places, true);
    }

    /**
     * Create a new unsigned decimal column on the table.
     *
     * @param string $column
     * @param int $total
     * @param int $places
     * @return ColumnDefinition
     */
    public function unsignedDecimal(string $column, int $total = 8, int $places = 2)
    {
        return $this->decimal($column, $total, $places, true);
    }

    /**
     * Create a new boolean column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function boolean(string $column)
    {
        return $this->addColumn('TINYINT', $column, [
            'constraint' => 1,
        ]);
    }

    /**
     * Create a new enum column on the table.
     *
     * @param string $column
     * @param array|\Elegant\Support\Collection $allowed
     * @return ColumnDefinition
     */
    public function enum($column, $allowed)
    {
        return $this->addColumn('ENUM(' . $this->quoteAllowed(collect($allowed)->values()->all()) . ')', $column);
    }

    /**
     * Create a new set column on the table.
     *
     * @param string $column
     * @param array|\Elegant\Support\Collection $allowed
     * @return ColumnDefinition
     */
    public function set($column, $allowed)
    {
        return $this->addColumn('SET(' . $this->quoteAllowed(collect($allowed)->values()->all()) . ')', $column);
    }

    /**
     * Create a new json column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function json($column)
    {
        return $this->addColumn('JSON', $column);
    }

    /**
     * Create a new jsonb column on the table.
     *
     * MySQL stores this as JSON.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function jsonb($column)
    {
        return $this->json($column);
    }

    /**
     * Create a new date column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function date(string $column)
    {
        return $this->addColumn('DATE', $column);
    }

    /**
     * Create a new date-time column on the table.
     */
    public function dateTime($column, $precision = 0)
    {
        $type = $precision ? 'DATETIME(' . $precision . ')' : 'DATETIME';

        return $this->addColumn($type, $column);
    }

    /**
     * Create a new date-time column (with time zone) on the table.
     *
     * MySQL stores this as DATETIME.
     *
     * @param string $column
     * @param int $precision
     * @return ColumnDefinition
     */
    public function dateTimeTz($column, $precision = 0)
    {
        return $this->dateTime($column, $precision);
    }

    /**
     * Create a new time column on the table.
     *
     * @param string $column
     * @param int $precision
     * @return ColumnDefinition
     */
    public function time($column, $precision = 0)
    {
        $type = $precision ? 'TIME(' . $precision . ')' : 'TIME';

        return $this->addColumn($type, $column);
    }

    /**
     * Create a new time column (with time zone) on the table.
     *
     * MySQL stores this as TIME.
     *
     * @param string $column
     * @param int $precision
     * @return ColumnDefinition
     */
    public function timeTz($column, $precision = 0)
    {
        return $this->time($column, $precision);
    }

    /**
     * Create a new timestamp column on the table.
     *
     * @param string $column
     * @param int $precision
     * @return ColumnDefinition
     */
    public function timestamp(string $column, $precision = 0)
    {
        $type = $precision ? 'TIMESTAMP(' . $precision . ')' : 'TIMESTAMP';

        return $this->addColumn($type, $column);
    }

    /**
     * Create a new timestamp (with time zone) column on the table.
     *
     * MySQL stores this as TIMESTAMP.
     *
     * @param string $column
     * @param int $precision
     * @return ColumnDefinition
     */
    public function timestampTz($column, $precision = 0)
    {
        return $this->timestamp($column, $precision);
    }

    /**
     * Add nullable creation and update timestamps to the table.
     *
     * @return void
     */
    public function timestamps($precision = 0)
    {
        $this->timestamp('created_at', $precision)->nullable();

        $this->timestamp('updated_at', $precision)->nullable();
    }

    /**
     * Alias for timestamps().
     *
     * @param int $precision
     * @return void
     */
    public function nullableTimestamps($precision = 0)
    {
        $this->timestamps($precision);
    }

    /**
     * Add nullable creation and update timestampTz columns to the table.
     *
     * @param int $precision
     * @return void
     */
    public function timestampsTz($precision = 0)
    {
        $this->timestampTz('created_at', $precision)->nullable();

        $this->timestampTz('updated_at', $precision)->nullable();
    }

    /**
     * Add a nullable "deleted at" timestamp for the table.
     *
     * @param string $column
     * @param int $precision
     * @return ColumnDefinition
     */
    public function softDeletes($column = 'deleted_at', $precision = 0)
    {
        return $this->timestamp($column, $precision)->nullable();
    }

    /**
     * Add a nullable "deleted at" timestampTz for the table.
     *
     * @param string $column
     * @param int $precision
     * @return ColumnDefinition
     */
    public function softDeletesTz($column = 'deleted_at', $precision = 0)
    {
        return $this->timestampTz($column, $precision)->nullable();
    }

    /**
     * Create a new year column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function year($column)
    {
        return $this->addColumn('YEAR', $column);
    }

    /**
     * Create a new binary column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function binary($column)
    {
        return $this->addColumn('BLOB', $column);
    }

    /**
     * Create a new uuid column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function uuid($column)
    {
        return $this->char($column, 36);
    }

    /**
     * Create a new UUID foreign key column.
     *
     * @param string $column
     * @return ForeignIdColumnDefinition
     */
    public function foreignUuid($column)
    {
        return $this->addForeignIdColumn('CHAR', $column, [
            'constraint' => 36,
        ]);
    }

    /**
     * Create a new IP address column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function ipAddress($column)
    {
        return $this->string($column, 45);
    }

    /**
     * Create a new MAC address column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function macAddress($column)
    {
        return $this->string($column, 17);
    }

    /**
     * Create a new geometry column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function geometry($column)
    {
        return $this->addColumn('GEOMETRY', $column);
    }

    /**
     * Create a new point column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function point($column)
    {
        return $this->addColumn('POINT', $column);
    }

    /**
     * Create a new linestring column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function lineString($column)
    {
        return $this->addColumn('LINESTRING', $column);
    }

    /**
     * Create a new polygon column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function polygon($column)
    {
        return $this->addColumn('POLYGON', $column);
    }

    /**
     * Create a new geometry collection column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function geometryCollection($column)
    {
        return $this->addColumn('GEOMETRYCOLLECTION', $column);
    }

    /**
     * Create a new multipoint column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function multiPoint($column)
    {
        return $this->addColumn('MULTIPOINT', $column);
    }

    /**
     * Create a new multilinestring column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function multiLineString($column)
    {
        return $this->addColumn('MULTILINESTRING', $column);
    }

    /**
     * Create a new multipolygon column on the table.
     *
     * @param string $column
     * @return ColumnDefinition
     */
    public function multiPolygon($column)
    {
        return $this->addColumn('MULTIPOLYGON', $column);
    }

    /**
     * Add the columns for a polymorphic relation.
     *
     * @param string $name
     * @param string|null $indexName
     * @return void
     */
    public function morphs($name, $indexName = null)
    {
        $this->numericMorphs($name, $indexName);
    }

    /**
     * Add nullable columns for a polymorphic relation.
     *
     * @param string $name
     * @param string|null $indexName
     * @return void
     */
    public function nullableMorphs($name, $indexName = null)
    {
        $this->nullableNumericMorphs($name, $indexName);
    }

    /**
     * Add numeric polymorphic columns.
     *
     * @param string $name
     * @param string|null $indexName
     * @return void
     */
    public function numericMorphs($name, $indexName = null)
    {
        $this->string($name . '_type');
        $this->unsignedBigInteger($name . '_id');
        $this->index([$name . '_type', $name . '_id'], $indexName);
    }

    /**
     * Add nullable numeric polymorphic columns.
     *
     * @param string $name
     * @param string|null $indexName
     * @return void
     */
    public function nullableNumericMorphs($name, $indexName = null)
    {
        $this->string($name . '_type')->nullable();
        $this->unsignedBigInteger($name . '_id')->nullable();
        $this->index([$name . '_type', $name . '_id'], $indexName);
    }

    /**
     * Add UUID polymorphic columns.
     *
     * @param string $name
     * @param string|null $indexName
     * @return void
     */
    public function uuidMorphs($name, $indexName = null)
    {
        $this->string($name . '_type');
        $this->uuid($name . '_id');
        $this->index([$name . '_type', $name . '_id'], $indexName);
    }

    /**
     * Add nullable UUID polymorphic columns.
     *
     * @param string $name
     * @param string|null $indexName
     * @return void
     */
    public function nullableUuidMorphs($name, $indexName = null)
    {
        $this->string($name . '_type')->nullable();
        $this->uuid($name . '_id')->nullable();
        $this->index([$name . '_type', $name . '_id'], $indexName);
    }

    /**
     * Add a nullable remember_token column.
     *
     * @return ColumnDefinition
     */
    public function rememberToken()
    {
        return $this->string('remember_token', 100)->nullable();
    }

    /**
     * @param $type
     * @param $name
     * @param array $parameters
     * @return ColumnDefinition
     */
    public function addColumn($type, $name, array $parameters = [])
    {
        return $this->addColumnDefinition(new ColumnDefinition(
            array_merge(compact('type', 'name'), $parameters)
        ));
    }

    /**
     * @param ColumnDefinition $definition
     * @return ColumnDefinition
     */
    protected function addColumnDefinition(ColumnDefinition $definition)
    {
        $this->columns[$definition->name] = $definition;

        if ($this->after) {
            $definition->after($this->after);

            $this->after = $definition->name;
        }

        return $definition;
    }

    /**
     * Place every column added inside the callback after the given column.
     *
     * @param string $column
     * @param Closure $callback
     * @return void
     */
    public function after($column, Closure $callback)
    {
        $this->after = $column;

        $callback($this);

        $this->after = null;
    }

    /**
     * Remove a column from the blueprint before it is built.
     *
     * @param string $name
     * @return $this
     */
    public function removeColumn($name)
    {
        unset($this->columns[$name]);

        return $this;
    }

    /**
     * Specify the primary key(s) for the table.
     *
     * @param string|array $columns
     * @param string|null $name
     * @return $this
     */
    public function primary($columns, $name = null)
    {
        return $this->indexCommand('primary', $columns, $name);
    }

    /**
     * Specify an index for the table.
     *
     * @param string|array $columns
     * @param string|null $name
     * @return $this
     */
    public function index($columns, $name = null)
    {
        return $this->indexCommand('index', $columns, $name);
    }

    /**
     * Specify a unique index for the table.
     *
     * @param string|array $columns
     * @param string|null $name
     * @return $this
     */
    public function unique($columns, $name = null)
    {
        return $this->indexCommand('unique', $columns, $name);
    }

    /**
     * Specify a fulltext index for the table.
     *
     * @param string|array $columns
     * @param string|null $name
     * @return $this
     */
    public function fulltext($columns, $name = null)
    {
        return $this->indexCommand('fulltext', $columns, $name);
    }

    /**
     * Specify a spatial index for the table.
     *
     * @param string|array $columns
     * @param string|null $name
     * @return $this
     */
    public function spatialIndex($columns, $name = null)
    {
        return $this->indexCommand('spatialIndex', $columns, $name);
    }

    /**
     * Add a foreign key constraint.
     *
     * @param string|array $columns
     * @param string|null $name
     * @return ForeignKeyDefinition
     */
    public function foreign($columns, $name = null)
    {
        $this->commands[] = [
            'name' => 'foreign',
            'columns' => Arr::wrap($columns),
            'index' => $name,
            'references' => [],
            'on' => null,
            'onDelete' => null,
            'onUpdate' => null,
        ];

        $index = count($this->commands) - 1;

        return new ForeignKeyDefinition($this->commands[$index]);
    }

    /**
     * Drop one or more columns from the table.
     *
     * @param string|array $columns
     * @return $this
     */
    public function dropColumn($columns)
    {
        $columns = is_array($columns) ? $columns : func_get_args();

        $this->commands[] = [
            'name' => 'dropColumn',
            'columns' => array_values($columns),
        ];

        return $this;
    }

    /**
     * @return void
     */
    public function dropTimestamps()
    {
        $this->dropColumn('created_at', 'updated_at');
    }

    /**
     * @return void
     */
    public function dropTimestampsTz()
    {
        $this->dropTimestamps();
    }

    /**
     * @param string $column
     * @return void
     */
    public function dropSoftDeletes($column = 'deleted_at')
    {
        $this->dropColumn($column);
    }

    /**
     * @param string $column
     * @return void
     */
    public function dropSoftDeletesTz($column = 'deleted_at')
    {
        $this->dropSoftDeletes($column);
    }

    /**
     * @return void
     */
    public function dropRememberToken()
    {
        $this->dropColumn('remember_token');
    }

    /**
     * @param string $name
     * @param string|null $indexName
     * @return void
     */
    public function dropMorphs($name, $indexName = null)
    {
        $this->dropIndex($indexName ?: $this->indexName('index', [$name . '_type', $name . '_id'], null));

        $this->dropColumn($name . '_type', $name . '_id');
    }

    /**
     * @param string|array|null $index
     * @return $this
     */
    public function dropPrimary($index = null)
    {
        $this->commands[] = [
            'name' => 'dropPrimary',
            'index' => $index,
        ];

        return $this;
    }

    /**
     * @param string|array $index
     * @return $this
     */
    public function dropUnique($index)
    {
        return $this->dropIndex($this->indexIdentifier($index, 'unique'));
    }

    /**
     * @param string|array $index
     * @return $this
     */
    public function dropIndex($index)
    {
        $this->commands[] = [
            'name' => 'dropIndex',
            'index' => $this->indexIdentifier($index, 'index'),
        ];

        return $this;
    }

    /**
     * Drop a foreign key by constraint name, or by the columns it covers.
     *
     * An array of columns is resolved to the real constraint name when the
     * blueprint runs, including MySQL names such as table_ibfk_N.
     *
     * @param string|array $index
     * @return $this
     */
    public function dropForeign($index)
    {
        $this->commands[] = [
            'name' => 'dropForeign',
            'index' => is_array($index) ? null : (string) $index,
            'columns' => is_array($index) ? array_values($index) : [],
        ];

        return $this;
    }

    /**
     * @param string $column
     * @return $this
     */
    public function dropConstrainedForeignId($column)
    {
        $this->dropForeign([$column]);

        return $this->dropColumn($column);
    }

    /**
     * @param string $from
     * @param string $to
     * @return $this
     */
    public function renameColumn($from, $to)
    {
        $this->commands[] = [
            'name' => 'renameColumn',
            'from' => $from,
            'to' => $to,
        ];

        return $this;
    }

    /**
     * @param string $to
     * @return $this
     */
    public function rename($to)
    {
        $this->commands[] = [
            'name' => 'rename',
            'to' => $to,
        ];

        return $this;
    }

    /**
     * @param string $type
     * @param string|array $columns
     * @param string|null $name
     * @return $this
     */
    protected function indexCommand(string $type, $columns, $name = null)
    {
        $this->commands[] = [
            'name' => $type,
            'columns' => Arr::wrap($columns),
            'index' => $name,
        ];

        return $this;
    }

    /**
     * Get the columns on the blueprint.
     *
     * @return ColumnDefinition[]
     */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /**
     * Get the table the blueprint describes.
     *
     * @return string
     */
    public function getTable(): string
    {
        return $this->table;
    }

    /**
     * Turn column modifiers such as `->index()` into blueprint commands.
     *
     * @return void
     */
    protected function pullFluentIndexes(): void
    {
        foreach ($this->columns as $column) {
            if ($column->primary === true) {
                $this->primary($column->name);
                $column->primary = false;
            }

            if ($column->index === true) {
                $this->index($column->name);
                $column->index = false;
            } elseif (is_string($column->index) && $column->index !== '') {
                $this->index($column->name, $column->index);
                $column->index = false;
            }

            if (is_string($column->unique) && $column->unique !== '') {
                $this->unique($column->name, $column->unique);
                $column->unique = false;
            }

            $this->pullNamedIndex($column, 'fulltext');
            $this->pullNamedIndex($column, 'spatialIndex');
        }
    }

    /**
     * @param ColumnDefinition $column
     * @param string $type
     * @return void
     */
    protected function pullNamedIndex(ColumnDefinition $column, string $type): void
    {
        $value = $column->{$type};

        if ($value === true) {
            $this->{$type}($column->name);
            $column->{$type} = false;
        } elseif (is_string($value) && $value !== '') {
            $this->{$type}($column->name, $value);
            $column->{$type} = false;
        }
    }

    /**
     * @return void
     */
    protected function buildCreate(): void
    {
        $forge = app('dbforge');

        foreach ($this->columns as $column) {
            $forge->add_field([
                $column->name => $column->toForge($this->driver()),
            ]);
        }

        foreach ($this->commands as $command) {
            if ($command['name'] === 'primary') {
                $forge->add_key($command['columns'], true);
            } elseif ($command['name'] === 'index' && ! $this->columnUniqueConflicts($command) && ! $this->hasExplicitIndexName($command)) {
                $columns = $command['columns'];
                $forge->add_key(count($columns) === 1 ? $columns[0] : $columns, false);
            }
        }

        $attributes = $this->tableAttributes();

        if ($forge->create_table($this->table, true, $attributes) === false) {
            throw new RuntimeException('Unable to create table [' . $this->table . '].');
        }

        foreach ($this->commands as $command) {
            if ($command['name'] === 'index' && $this->hasExplicitIndexName($command) && ! $this->columnUniqueConflicts($command)) {
                $this->createIndex($command);
            } elseif ($command['name'] === 'index' && $this->columnUniqueConflicts($command)) {
                $this->addPlainIndex($command['columns'][0]);
            } elseif (in_array($command['name'], ['unique', 'fulltext', 'spatialIndex'], true)) {
                $this->createIndex($command);
            } elseif ($command['name'] === 'foreign') {
                $this->addForeign($command);
            }
        }
    }

    /**
     * @return void
     */
    protected function buildAlter(): void
    {
        $forge = app('dbforge');
        $add = [];
        $change = [];

        foreach ($this->columns as $column) {
            $definition = $column->toForge($this->driver());

            if ($column->change) {
                $change[$column->name] = $definition;
            } else {
                $add[$column->name] = $definition;
            }
        }

        if ($add !== [] && $forge->add_column($this->table, $add) === false) {
            throw new RuntimeException('Unable to add columns on [' . $this->table . '].');
        }

        if ($change !== [] && $forge->modify_column($this->table, $change) === false) {
            throw new RuntimeException('Unable to change columns on [' . $this->table . '].');
        }

        $drop = [];

        foreach ($this->commands as $command) {
            if ($command['name'] === 'dropColumn') {
                $drop = array_merge($drop, $command['columns']);

                continue;
            }

            if ($command['name'] === 'primary') {
                $this->addPrimary($command);

                continue;
            }

            if (in_array($command['name'], ['index', 'unique', 'fulltext', 'spatialIndex'], true)) {
                $this->createIndex($command);

                continue;
            }

            if ($command['name'] === 'foreign') {
                $this->addForeign($command);

                continue;
            }

            if ($command['name'] === 'dropIndex') {
                $this->dropIndexByName($command['index']);

                continue;
            }

            if ($command['name'] === 'dropPrimary') {
                $this->dropPrimaryKey();

                continue;
            }

            if ($command['name'] === 'dropForeign') {
                $this->dropForeignKey(
                    isset($command['index']) ? $command['index'] : null,
                    isset($command['columns']) ? $command['columns'] : []
                );

                continue;
            }

            if ($command['name'] === 'renameColumn') {
                Schema::renameColumn($this->table, $command['from'], $command['to']);

                continue;
            }

            if ($command['name'] === 'rename') {
                app('dbforge')->rename_table($this->table, $command['to']);
            }
        }

        if ($drop !== [] && $forge->dropColumn($this->table, $drop) === false) {
            throw new RuntimeException('Unable to drop columns on [' . $this->table . '].');
        }

        $this->applyTableComment();
    }

    /**
     * An index command carries a name only when the caller passed one.
     *
     * Named indexes are created after the table, so MySQL keeps that name.
     * Unnamed indexes stay inside CREATE TABLE and are named from the columns.
     *
     * @param array<string, mixed> $command
     * @return bool
     */
    protected function hasExplicitIndexName(array $command): bool
    {
        return isset($command['index']) && is_string($command['index']) && $command['index'] !== '';
    }

    /**
     * A column UNIQUE already creates an index named after the column.
     * Another KEY with that name inside CREATE TABLE is a duplicate.
     *
     * @param array<string, mixed> $command
     * @return bool
     */
    protected function columnUniqueConflicts(array $command): bool
    {
        if (count($command['columns']) !== 1) {
            return false;
        }

        $column = $command['columns'][0];

        if (! isset($this->columns[$column]) || $this->columns[$column]->unique !== true) {
            return false;
        }

        $name = isset($command['index']) ? $command['index'] : null;

        return $name === null || $name === '' || $name === $column;
    }

    /**
     * Add an index without a name, matching the old forge ALTER TABLE ADD INDEX(`column`).
     *
     * MySQL then names it after the column, or column_2 when the UNIQUE index already took that name.
     *
     * @param string $column
     * @return void
     */
    protected function addPlainIndex(string $column): void
    {
        $db = app('db');
        $table = $db->dbprefix . $this->table;

        if ($db->dbdriver === 'sqlite3') {
            $db->query(
                'CREATE INDEX IF NOT EXISTS ' . $db->escape_identifiers($table . '_' . $column)
                . ' ON ' . $db->escape_identifiers($table)
                . ' (' . $db->escape_identifiers($column) . ')'
            );

            return;
        }

        $db->query(
            'ALTER TABLE ' . $db->escape_identifiers($table)
            . ' ADD INDEX(' . $db->escape_identifiers($column) . ')'
        );
    }

    /**
     * @param array<string, mixed> $command
     * @return void
     */
    protected function addPrimary(array $command): void
    {
        $db = app('db');

        if ($db->dbdriver === 'sqlite3') {
            throw new RuntimeException('SQLite cannot add a primary key to an existing table.');
        }

        $db->query(
            'ALTER TABLE ' . $db->escape_identifiers($db->dbprefix . $this->table)
            . ' ADD PRIMARY KEY (' . $this->quoteColumns($command['columns']) . ')'
        );
    }

    /**
     * @param array<string, mixed> $command
     * @return void
     */
    protected function createIndex(array $command): void
    {
        $db = app('db');

        if (in_array($command['name'], ['fulltext', 'spatialIndex'], true) && $db->dbdriver === 'sqlite3') {
            return;
        }

        $columns = $command['columns'];
        $type = $command['name'] === 'spatialIndex' ? 'spatialindex' : $command['name'];
        $name = $this->connectionIndexName(
            $this->indexName($type, $columns, isset($command['index']) ? $command['index'] : null)
        );
        $kind = '';

        if ($command['name'] === 'unique') {
            $kind = 'UNIQUE ';
        } elseif ($command['name'] === 'fulltext') {
            $kind = 'FULLTEXT ';
        } elseif ($command['name'] === 'spatialIndex') {
            $kind = 'SPATIAL ';
        }

        $sql = 'CREATE ' . $kind . 'INDEX '
            . $db->escape_identifiers($name)
            . ' ON ' . $db->escape_identifiers($db->dbprefix . $this->table)
            . ' (' . $this->quoteColumns($columns) . ')';

        $db->query($sql);
    }

    /**
     * @param string $type
     * @param array $columns
     * @param string|null $name
     * @return string
     */
    protected function indexName(string $type, array $columns, $name): string
    {
        if (is_string($name) && $name !== '') {
            return $name;
        }

        return $this->table . '_' . implode('_', $columns) . '_' . $type;
    }

    /**
     * SQLite index names are global, so a short name is prefixed with the table.
     *
     * @param string $name
     * @return string
     */
    protected function connectionIndexName(string $name): string
    {
        if (app('db')->dbdriver !== 'sqlite3') {
            return $name;
        }

        $prefix = $this->table . '_';

        if (strpos($name, $prefix) === 0) {
            return $name;
        }

        return $prefix . $name;
    }

    /**
     * @param array $columns
     * @return string
     */
    protected function quoteColumns(array $columns): string
    {
        $db = app('db');

        return implode(', ', array_map(function ($column) use ($db) {
            return $db->escape_identifiers($column);
        }, $columns));
    }

    /**
     * @return string
     */
    protected function driver(): string
    {
        return (string) app('db')->dbdriver;
    }

    /**
     * @param string $type
     * @param string $column
     * @param array<string, mixed> $parameters
     * @return ForeignIdColumnDefinition
     */
    protected function addForeignIdColumn($type, $column, array $parameters = [])
    {
        return $this->addColumnDefinition(new ForeignIdColumnDefinition($this, array_merge([
            'type' => $type,
            'name' => $column,
        ], $parameters)));
    }

    /**
     * @param array $allowed
     * @return string
     */
    protected function quoteAllowed(array $allowed): string
    {
        return collect($allowed)->map(function ($item) {
            return "'" . str_replace("'", "''", (string) $item) . "'";
        })->implode(',');
    }

    /**
     * Apply a table comment when changing an existing table.
     *
     * Creating a table already includes the comment in the CREATE statement.
     *
     * @return void
     */
    protected function applyTableComment(): void
    {
        if ($this->creating || ! is_string($this->comment) || $this->comment === '') {
            return;
        }

        $db = app('db');

        if ($db->dbdriver === 'sqlite3') {
            return;
        }

        $db->query(
            'ALTER TABLE ' . $db->escape_identifiers($db->dbprefix . $this->table)
            . ' COMMENT ' . $db->escape($this->comment)
        );
    }

    /**
     * @return array<string, string>
     */
    protected function tableAttributes(): array
    {
        $attributes = [];

        foreach (['engine', 'charset', 'collation', 'comment'] as $attribute) {
            if (is_string($this->{$attribute}) && $this->{$attribute} !== '') {
                $attributes[$attribute] = $this->{$attribute};
            }
        }

        return $attributes;
    }

    /**
     * @param string|array $index
     * @param string $type
     * @return string
     */
    protected function indexIdentifier($index, string $type): string
    {
        if (is_array($index)) {
            return $this->indexName($type, $index, null);
        }

        return (string) $index;
    }

    /**
     * @param array<string, mixed> $command
     * @return void
     */
    protected function addForeign(array $command): void
    {
        $db = app('db');

        if ($db->dbdriver === 'sqlite3' || $command['on'] === null || $command['on'] === '') {
            return;
        }

        $references = $command['references'] !== [] ? $command['references'] : ['id'];
        $sql = 'ALTER TABLE ' . $db->escape_identifiers($db->dbprefix . $this->table)
            . ' ADD FOREIGN KEY (' . $this->quoteColumns($command['columns']) . ')'
            . ' REFERENCES ' . $db->escape_identifiers($db->dbprefix . $command['on'])
            . ' (' . $this->quoteColumns($references) . ')';

        if (! empty($command['onDelete'])) {
            $sql .= ' ON DELETE ' . strtoupper($command['onDelete']);
        }

        if (! empty($command['onUpdate'])) {
            $sql .= ' ON UPDATE ' . strtoupper($command['onUpdate']);
        }

        $db->query($sql);
    }

    /**
     * @param string $name
     * @return void
     */
    protected function dropIndexByName($name): void
    {
        $db = app('db');

        if ($db->dbdriver === 'sqlite3') {
            $db->query('DROP INDEX IF EXISTS ' . $db->escape_identifiers($this->connectionIndexName($name)));

            return;
        }

        $db->query(
            'ALTER TABLE ' . $db->escape_identifiers($db->dbprefix . $this->table)
            . ' DROP INDEX ' . $db->escape_identifiers($name)
        );
    }

    /**
     * @return void
     */
    protected function dropPrimaryKey(): void
    {
        $db = app('db');

        if ($db->dbdriver === 'sqlite3') {
            throw new RuntimeException('SQLite cannot drop a primary key from an existing table.');
        }

        $db->query('ALTER TABLE ' . $db->escape_identifiers($db->dbprefix . $this->table) . ' DROP PRIMARY KEY');
    }

    /**
     * @param string|null $name
     * @param array $columns
     * @return void
     */
    protected function dropForeignKey($name, array $columns = []): void
    {
        $db = app('db');

        if ($db->dbdriver === 'sqlite3') {
            return;
        }

        if ($columns !== []) {
            $name = $this->foreignKeyName($columns);
        }

        if (! is_string($name) || $name === '') {
            return;
        }

        $db->query(
            'ALTER TABLE ' . $db->escape_identifiers($db->dbprefix . $this->table)
            . ' DROP FOREIGN KEY ' . $db->escape_identifiers($name)
        );
    }

    /**
     * Resolve the constraint that covers exactly these columns.
     *
     * @param array $columns
     * @return string|null
     */
    protected function foreignKeyName(array $columns): ?string
    {
        $db = app('db');
        $expected = collect($columns)->implode(',');
        $row = $db->query(
            'SELECT CONSTRAINT_NAME'
            . ' FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE'
            . ' WHERE TABLE_SCHEMA = DATABASE()'
            . ' AND TABLE_NAME = ' . $db->escape($db->dbprefix . $this->table)
            . ' AND REFERENCED_TABLE_NAME IS NOT NULL'
            . ' GROUP BY CONSTRAINT_NAME'
            . ' HAVING GROUP_CONCAT(COLUMN_NAME ORDER BY ORDINAL_POSITION) = ' . $db->escape($expected)
            . ' LIMIT 1'
        )->row();

        if ($row && isset($row->CONSTRAINT_NAME) && $row->CONSTRAINT_NAME !== '') {
            return (string) $row->CONSTRAINT_NAME;
        }

        return null;
    }
}
