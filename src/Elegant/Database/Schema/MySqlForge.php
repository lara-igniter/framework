<?php

namespace Elegant\Database\Schema;

/**
 * MySQL forge used by the schema builder.
 *
 * CodeIgniter's mysqli forge owns _process_column() and that package is not
 * edited here. This subclass is what the loader instantiates, so charset,
 * collation, generated columns, and invisible are appended in our code.
 */
class MySqlForge extends \CI_DB_mysqli_forge
{
    /**
     * @param array<string, mixed> $field
     * @return string
     */
    protected function _process_column($field)
    {
        $extraClause = isset($field['after'])
            ? ' AFTER ' . $this->db->escape_identifiers($field['after']) : '';

        if ($extraClause === '' && isset($field['first']) && $field['first'] === true) {
            $extraClause = ' FIRST';
        }

        return $this->db->escape_identifiers($field['name'])
            . (empty($field['new_name']) ? '' : ' ' . $this->db->escape_identifiers($field['new_name']))
            . ' ' . $field['type'] . $field['length']
            . $this->columnModifiers($field)
            . $field['unsigned']
            . $field['null']
            . $field['default']
            . $field['auto_increment']
            . $field['unique']
            . (empty($field['comment']) ? '' : ' COMMENT ' . $field['comment'])
            . $extraClause;
    }
}
