<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Refuses passwords found in a local list of common passwords (resources/data/common-passwords.txt).
 * Runs entirely on this server, so no password (or part of one) is ever sent anywhere, unlike
 * Password::uncompromised(), which calls an outside API. Comparison ignores upper/lower case.
 */
class NotCommonPassword implements ValidationRule
{
    /** @var array<string, true>|null Loaded once per request. */
    private static ?array $list = null;

    public function __construct(private ?string $path = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && isset($this->list()[mb_strtolower($value)])) {
            $fail('This password is too common and easy to guess. Choose a different one.');
        }
    }

    /** @return array<string, true> */
    private function list(): array
    {
        if ($this->path !== null) {
            return $this->load($this->path);
        }

        return self::$list ??= $this->load(resource_path('data/common-passwords.txt'));
    }

    /** @return array<string, true> */
    private function load(string $path): array
    {
        $lines = is_readable($path) ? file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];

        return array_fill_keys(array_map('mb_strtolower', $lines), true);
    }
}
