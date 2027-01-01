<?php

namespace App\Services\DoorDash;

/** The signed token DoorDash asks for with every request (a JSON Web Token, HS256). It works for five minutes and is never saved. */
final class DoorDashToken
{
    private const SECONDS = 300;

    /** @param  array{developer_id: string, key_id: string, signing_secret: string}  $credentials */
    public static function make(array $credentials): string
    {
        $now = now()->getTimestamp();
        $parts = [
            ['alg' => 'HS256', 'typ' => 'JWT', 'dd-ver' => 'DD-JWT-V1'],
            ['aud' => 'doordash', 'iss' => $credentials['developer_id'], 'kid' => $credentials['key_id'], 'exp' => $now + self::SECONDS, 'iat' => $now],
        ];
        $signed = implode('.', array_map(fn (array $part) => self::encode(json_encode($part, JSON_THROW_ON_ERROR)), $parts));

        return $signed.'.'.self::encode(hash_hmac('sha256', $signed, self::decode($credentials['signing_secret']), true));
    }

    /** '' when it is not base64url. */
    public static function decode(string $secret): string
    {
        return (string) base64_decode(strtr(rtrim($secret, '='), '-_', '+/'), true);
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
