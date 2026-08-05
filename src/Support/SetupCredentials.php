<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Hardcoded credentials for the /setup UI (as requested for this deployment).
 */
final class SetupCredentials
{
    public const PASSWORD = '12345678';

    public static function verify(string $password): bool
    {
        return hash_equals(self::PASSWORD, $password);
    }
}
