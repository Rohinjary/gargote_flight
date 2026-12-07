<?php
declare(strict_types=1);

class Garde
{
    public static function verifier(): bool
    {
        return Auth::id() !== null;
    }
}
