<?php

namespace App\Http\Requests\Backend\Access;

use App\Models\Permission;
use App\Services\Access\PermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The module and the key are only chosen for a new permission: together they are its name in the code. */
class SavePermissionRequest extends FormRequest
{
    private const PART = 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/';

    protected function prepareForValidation(): void
    {
        if (! $this->isMethod('POST')) {
            return;
        }
        $label = $this->string('label')->toString();
        $key = $this->string('key')->toString() ?: Str::limit(Str::slug($label), 100, '');
        $module = self::module($this->string('module')->toString());
        $this->merge(['module' => $module, 'key' => $key, 'name' => "{$module}.{$key}"]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
        ] + ($this->isMethod('POST') ? [
            'module' => ['required', 'string', 'max:50', self::PART],
            'key' => ['required', 'string', 'max:100', self::PART],
            'name' => [Rule::unique(Permission::class, 'name')],
        ] : []);
    }

    /** What is saved: the key is part of the name. @return array{name?: string, module?: string, label: string, description: ?string} */
    public function fields(): array
    {
        return $this->safe()->except('key') + ['description' => null];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'module.regex' => 'Use letters and numbers for the module.',
            'key.required' => 'Enter a key, such as redeem.',
            'key.regex' => 'Use lowercase letters, numbers and single hyphens, such as gift-wrap.',
            'name.unique' => 'This module already has a permission with this key.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['label' => 'name'];
    }

    /** "Orders" is the module orders, "Gift cards" is a new one: gift-cards. */
    private static function module(string $words): string
    {
        foreach (PermissionCatalog::MODULES as $module => [$label]) {
            if (mb_strtolower($label) === mb_strtolower(trim($words))) {
                return $module;
            }
        }

        return Str::slug($words);
    }
}
