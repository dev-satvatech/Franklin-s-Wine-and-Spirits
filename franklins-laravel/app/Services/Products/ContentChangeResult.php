<?php

namespace App\Services\Products;

/** What ProductContentService changed, and what it left alone and why. */
final readonly class ContentChangeResult
{
    /**
     * @param  list<string>  $updated  fields whose value changed
     * @param  array<string, string>  $skipped  field => reason it was not changed
     */
    public function __construct(
        public array $updated,
        public array $skipped,
    ) {}
}
