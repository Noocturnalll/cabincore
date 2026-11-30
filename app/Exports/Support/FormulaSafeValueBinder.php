<?php

namespace App\Exports\Support;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/**
 * Neutralizes spreadsheet formula injection (CSV / Excel DDE & hyperlink payloads)
 * across all PhpSpreadsheet / Maatwebsite Excel exports.
 */
class FormulaSafeValueBinder extends DefaultValueBinder
{
    /**
     * Characters that trigger formula evaluation in Excel / LibreOffice / Google Sheets.
     *
     * @var array<int, string>
     */
    private const FORMULA_TRIGGERS = ['=', '+', '-', '@', "\t", "\r"];

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value) && $value !== '') {
            $sanitized = self::sanitizeString($value);
            if ($sanitized !== $value) {
                $cell->setValueExplicit($sanitized, DataType::TYPE_STRING);

                return true;
            }
        }

        return parent::bindValue($cell, $value);
    }

    public static function sanitizeString(string $value): string
    {
        if ($value === '') {
            return $value;
        }

        $firstChar = $value[0];
        if (! in_array($firstChar, self::FORMULA_TRIGGERS, true)) {
            return $value;
        }

        // Preserve legitimate signed numbers such as "-15" or "+2.5"
        if (($firstChar === '-' || $firstChar === '+') && is_numeric($value)) {
            return $value;
        }

        return "'".$value;
    }
}
