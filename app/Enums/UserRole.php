<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Participant = 'participant';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Participant => 'Peserta',
        };
    }

    /**
     * Halaman awal setelah login untuk peran ini.
     */
    public function homePath(): string
    {
        return match ($this) {
            self::Admin => '/dashboard',
            self::Participant => '/form',
        };
    }
}
