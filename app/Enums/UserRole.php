<?php

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Faculty = 'faculty';
    case Coordinator = 'coordinator';
    case Admin = 'admin';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Faculty => 'Faculty',
            self::Coordinator => 'Coordinator',
            self::Admin => 'Admin',
            self::SuperAdmin => 'Super Admin',
        };
    }

    /** Roles that see the staff screens. */
    public static function staff(): array
    {
        return [self::Faculty, self::Coordinator, self::Admin, self::SuperAdmin];
    }
}
