<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/**
 * Value binder for Excel exports with user-entered text (ticket subjects,
 * reviews, names, addresses, ...). Text that a spreadsheet would read as a
 * formula (starting with = + - @, a tab or a carriage return) is written as a
 * plain string cell, so it is shown as typed and never calculated when an
 * admin opens the file. Numbers (also negative ones) and dates keep their type.
 */
class FormulaSafeValueBinder extends DefaultValueBinder
{
    private const FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    public function bindValue(Cell $cell, $value)
    {
        if (self::isFormulaLike($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public static function isFormulaLike(mixed $value): bool
    {
        if (!is_string($value) || $value === '' || is_numeric($value)) {
            return false;
        }

        return in_array($value[0], self::FORMULA_PREFIXES, true);
    }
}
