<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Client = 'client';

    /**
     * Determine if the role has administrative privileges.
     */
    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }
}
