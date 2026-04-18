<?php

namespace App\Services\Export\Concerns;

trait SanitizesAccountingCsvCells
{
    protected static function sanitizeCsvCell(string $value): string
    {
        if ($value === '') {
            return $value;
        }

        $dangerous = ['=', '+', '-', '@', "\t", "\r", "\n"];
        if (in_array($value[0], $dangerous, true)) {
            return "'".$value;
        }

        return $value;
    }
}
