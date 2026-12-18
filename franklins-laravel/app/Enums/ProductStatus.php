<?php

namespace App\Enums;

/** Publication status of a product family or product item (PIM-owned). */
enum ProductStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Hidden = 'hidden';
}
