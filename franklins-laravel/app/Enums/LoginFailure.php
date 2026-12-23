<?php

namespace App\Enums;

/** Why a sign-in failed. Shown to admins only: the sign-in pages never say whether an email has an account. */
enum LoginFailure: string
{
    case WrongPassword = 'wrong_password';
    case UnknownEmail = 'unknown_email';
    case NotStaff = 'not_staff';
    case Blocked = 'blocked';
    case Paused = 'paused';

    public function label(): string
    {
        return match ($this) {
            self::WrongPassword => 'Wrong password',
            self::UnknownEmail => 'No account with this email',
            self::NotStaff => 'Not a staff account',
            self::Blocked => 'Account is blocked',
            self::Paused => 'Paused after too many tries',
        };
    }
}
