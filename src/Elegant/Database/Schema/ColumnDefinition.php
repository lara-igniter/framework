<?php

namespace Elegant\Database\Schema;

use Elegant\Support\Fluent;

/**
 * @method $this after(string $column) Place the column "after" another column (MySQL)
 * @method $this always(bool $value = true) Used as a modifier for generatedAs() (PostgreSQL)
 * @method $this autoIncrement() Set INTEGER columns as auto-increment (primary key)
 * @method $this change() Change the column
 * @method $this charset(string $charset) Specify a character set for the column (MySQL)
 * @method $this collation(string $collation) Specify a collation for the column (MySQL/PostgreSQL/SQL Server)
 * @method $this comment(string $comment) Add a comment to the column (MySQL/PostgreSQL)
 * @method $this default(mixed $value) Specify a "default" value for the column
 * @method $this first() Place the column "first" in the table (MySQL)
 * @method $this from(int $startingValue) Set the starting value of an auto-incrementing field (MySQL / PostgreSQL)
 * @method $this generatedAs(string|Expression $expression = null) Create a SQL compliant identity column (PostgreSQL)
 * @method $this index(string $indexName = null) Add an index
 * @method $this invisible() Specify that the column should be invisible to "SELECT *" (MySQL)
 * @method $this nullable(bool $value = true) Allow NULL values to be inserted into the column
 * @method $this persisted() Mark the computed generated column as persistent (SQL Server)
 * @method $this primary() Add a primary index
 * @method $this fulltext(string $indexName = null) Add a fulltext index
 * @method $this spatialIndex(string $indexName = null) Add a spatial index
 * @method $this startingValue(int $startingValue) Set the starting value of an auto-incrementing field (MySQL/PostgreSQL)
 * @method $this storedAs(string $expression) Create a stored generated column (MySQL/PostgreSQL/SQLite)
 * @method $this type(string $type) Specify a type for the column
 * @method $this unique(string $indexName = null) Add a unique index
 * @method $this unsigned() Set the INTEGER column as UNSIGNED (MySQL)
 * @method $this useCurrent() Set the TIMESTAMP column to use CURRENT_TIMESTAMP as default value
 * @method $this useCurrentOnUpdate() Set the TIMESTAMP column to use CURRENT_TIMESTAMP when updating (MySQL)
 * @method $this virtualAs(string $expression) Create a virtual generated column (MySQL/PostgreSQL/SQLite)
 */
class ColumnDefinition extends Fluent
{
    /**
     * Attributes CI dbforge accepts for this column.
     *
     * Fluent modifiers (`default`, `nullable`, `after`, `comment`, …) are
     * translated here so the same definition works for CREATE TABLE and
     * ALTER TABLE … ADD COLUMN.
     *
     * @param string $driver CI dbdriver (`mysqli`, `sqlite3`, …)
     * @return array<string, mixed>
     */
    public function toForge(string $driver): array
    {
        $attributes = $this->getAttributes();

        $field = [
            'type' => $attributes['type'],
            'null' => ! empty($attributes['nullable']),
        ];

        if (isset($attributes['constraint']) && $attributes['constraint'] !== '') {
            $field['constraint'] = $attributes['constraint'];
        }

        if (! empty($attributes['unsigned'])) {
            $field['unsigned'] = true;
        }

        if (! empty($attributes['auto_increment']) || ! empty($attributes['autoIncrement'])) {
            $field['auto_increment'] = true;
        }

        if (array_key_exists('default', $attributes) && $attributes['default'] !== null) {
            $field['default'] = $attributes['default'];
        }

        if (! empty($attributes['useCurrentOnUpdate'])) {
            $field['default'] = $driver === 'sqlite3'
                ? 'CURRENT_TIMESTAMP'
                : 'CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP';
            $field['not_escape_string'] = true;
        } elseif (! empty($attributes['useCurrent'])) {
            $field['default'] = 'CURRENT_TIMESTAMP';
            $field['not_escape_string'] = true;
        }

        if (isset($attributes['comment']) && $attributes['comment'] !== '') {
            $field['comment'] = $attributes['comment'];
        }

        if (isset($attributes['after']) && $attributes['after'] !== '') {
            $field['after'] = $attributes['after'];
        } elseif (! empty($attributes['first'])) {
            $field['first'] = true;
        }

        if (isset($attributes['unique']) && $attributes['unique'] === true) {
            $field['unique'] = true;
        }

        foreach (['charset', 'collation', 'storedAs', 'virtualAs'] as $attribute) {
            if (isset($attributes[$attribute]) && $attributes[$attribute] !== '') {
                $field[$attribute] = $attributes[$attribute];
            }
        }

        if (! empty($attributes['invisible'])) {
            $field['invisible'] = true;
        }

        return $field;
    }
}
