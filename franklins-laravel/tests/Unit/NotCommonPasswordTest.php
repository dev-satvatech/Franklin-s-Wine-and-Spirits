<?php

namespace Tests\Unit;

use App\Rules\NotCommonPassword;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class NotCommonPasswordTest extends TestCase
{
    private function passes(string $password): bool
    {
        return Validator::make(['password' => $password], ['password' => [new NotCommonPassword]])->passes();
    }

    public function test_common_passwords_fail_in_any_case(): void
    {
        $this->assertFalse($this->passes('password'));
        $this->assertFalse($this->passes('PASSWORD'));
        $this->assertFalse($this->passes('12345678'));
    }

    public function test_uncommon_passwords_pass(): void
    {
        $this->assertTrue($this->passes('Lebanon-Road-3961'));
    }

    public function test_the_list_file_is_there_and_large(): void
    {
        $this->assertGreaterThanOrEqual(10000, count(file(resource_path('data/common-passwords.txt'))));
    }
}
