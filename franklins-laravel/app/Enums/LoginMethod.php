<?php

namespace App\Enums;

/** How someone signed in. */
enum LoginMethod: string
{
    case Password = 'password';
    case Remembered = 'remembered';
    case SignUp = 'sign_up';

    public function label(): string
    {
        return match ($this) {
            self::Password => 'Email and password',
            self::Remembered => 'Kept signed in',
            self::SignUp => 'New account',
        };
    }
}
