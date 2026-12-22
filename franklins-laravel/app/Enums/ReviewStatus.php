<?php

namespace App\Enums;

/** Whether shoppers see a review. Reviews are published at once; staff can hide one. */
enum ReviewStatus: string
{
    case Published = 'published';
    case Hidden = 'hidden';
}
