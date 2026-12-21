<?php

namespace App\Enums;

/** Who is changing website product content, which decides what they may overwrite (CLAUDE.md §9). */
enum ContentSource: string
{
    /** A person on the store team. Their edits win and are locked against later automatic updates. */
    case Staff = 'staff';

    /** Third-party catalogue data. It may only fill empty, unlocked descriptive fields. */
    case Enrichment = 'enrichment';
}
