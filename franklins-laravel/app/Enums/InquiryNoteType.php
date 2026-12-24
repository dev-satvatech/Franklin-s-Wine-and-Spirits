<?php

namespace App\Enums;

/** Who may read a note. Notes on event enquiries are always admin notes; there, staff can still email one to the customer. */
enum InquiryNoteType: string
{
    case Admin = 'admin';
    case Customer = 'customer';
}
