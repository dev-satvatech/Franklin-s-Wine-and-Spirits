<?php

namespace App\Services\Admin;

use App\Models\Role;

/** The users list's query string (?q=&role=&status=), cleaned up. An unknown role or status shows everyone. */
final class UserFilters
{
    public const STATUSES = ['' => 'All statuses', 'active' => 'Active', 'blocked' => 'Blocked'];

    /** @param  array<string, string>  $roles  name => label, for the list to choose from */
    private function __construct(
        public readonly string $search,
        public readonly string $role,
        public readonly string $status,
        public readonly array $roles,
    ) {}

    /** @param  array<string, mixed>  $query */
    public static function fromQuery(array $query): self
    {
        $text = fn (string $key) => is_string($query[$key] ?? null) ? trim($query[$key]) : '';
        $roles = ['' => 'All roles'] + Role::query()->where('name', '!=', Role::CUSTOMER)->orderBy('id')->pluck('label', 'name')->all();

        return new self(
            search: mb_substr($text('q'), 0, 100),
            role: array_key_exists($text('role'), $roles) ? $text('role') : '',
            status: array_key_exists($text('status'), self::STATUSES) ? $text('status') : '',
            roles: $roles,
        );
    }

    /** @return array<string, string> */
    public function query(): array
    {
        return array_filter(['q' => $this->search, 'role' => $this->role, 'status' => $this->status], fn (string $value) => $value !== '');
    }
}
