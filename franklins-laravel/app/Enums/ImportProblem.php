<?php

namespace App\Enums;

/** Why a row of a BottlePOS file was held back, or what staff should look at (sync_issue_kind). */
enum ImportProblem: string
{
    // Not imported, or saved without a product.
    case Unreadable = 'unreadable_row';
    case RepeatedCode = 'repeated_code';
    case CodeConflict = 'code_conflict';
    case SharedUpc = 'shared_upc';
    case UpcConflict = 'upc_conflict';
    case NoDepartment = 'no_department';
    case NotSaved = 'not_saved';

    // Imported.
    case NoUpc = 'no_upc';
    case InvalidUpc = 'invalid_upc';
    case UpcElsewhere = 'upc_elsewhere';
    case NoPrice = 'no_price';
    case NoSize = 'no_size';
    case UnknownSize = 'unknown_size';

    public function isFailure(): bool
    {
        return in_array($this, [self::Unreadable, self::RepeatedCode, self::CodeConflict, self::SharedUpc, self::UpcConflict, self::NoDepartment, self::NotSaved], true);
    }

    /** For "36 rows: …" in the import history. */
    public function label(): string
    {
        return match ($this) {
            self::Unreadable => 'A value is missing or can’t be read',
            self::RepeatedCode => 'Stock code is also on an earlier row',
            self::CodeConflict => 'Stock codes belong to different items',
            self::SharedUpc => 'UPC is shared with another product',
            self::UpcConflict => 'UPCs belong to different products',
            self::NoDepartment => 'No Category Name',
            self::NotSaved => 'Could not be saved',
            self::NoUpc => 'No valid UPC',
            self::InvalidUpc => 'A UPC is not valid',
            self::UpcElsewhere => 'A UPC belongs to another product',
            self::NoPrice => 'Price is $0.00',
            self::NoSize => 'No size',
            self::UnknownSize => 'Size not recognised',
        };
    }
}
