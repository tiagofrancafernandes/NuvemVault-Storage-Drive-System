<?php

namespace App\Enums;

enum SharePermission: string
{
    case Viewer = 'viewer';
    case Commenter = 'commenter';
    case Editor = 'editor';
    case Owner = 'owner';

    public function rank(): int
    {
        return match ($this) {
            self::Viewer => 1,
            self::Commenter => 2,
            self::Editor => 3,
            self::Owner => 4,
        };
    }

    public function allows(self $required): bool
    {
        return $this->rank() >= $required->rank();
    }

    public static function max(?self $a, ?self $b): ?self
    {
        if (! $a) {
            return $b;
        }

        if (! $b) {
            return $a;
        }

        return $a->rank() >= $b->rank() ? $a : $b;
    }
}
