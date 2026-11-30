<?php

namespace App\Exports\Concerns;

trait SanitizesSpreadsheetCells
{
    /**
     * Neutralize spreadsheet formula injection on string cells starting with =, +, -, @, tab, or CR.
     */
    protected function sanitizeRow(array $row): array
    {
        return array_map(function ($value) {
            if (is_string($value) && $value !== '' && preg_match('/^[\t\r\n]*[=+\-@]/', $value)) {
                return "'" . $value;
            }
            return $value;
        }, $row);
    }
}
