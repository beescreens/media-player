<?php

namespace App\Enums;

/**
 * The services users can sign in with. Each account comes from exactly one of them.
 */
enum AuthProvider: string
{
    case EduId = 'eduid';
    case GitHub = 'github';

    /**
     * Get the name of the service as shown to people.
     */
    public function label(): string
    {
        return match ($this) {
            self::EduId => 'Switch edu-ID',
            self::GitHub => 'GitHub',
        };
    }
}
