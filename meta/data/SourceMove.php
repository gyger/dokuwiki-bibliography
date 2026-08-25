<?php

namespace dokuwiki\plugin\bibliography\meta\data;

enum SourceMove: int
{
    case Up = -1;
    case Down = 1;

    public static function tryFromName(string $name): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->name === $name) {
                return $case;
            }
        }

        return null;
    }
}
