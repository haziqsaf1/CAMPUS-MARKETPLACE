<?php

namespace App\Enums;

/**
 * Values stored in listings.status. Offers move a listing between these:
 * accepted offer => reserved, completed offer => sold, cancelled accepted offer => available.
 */
enum ListingStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Sold = 'sold';

    public static function resolve(self|string|null $value): ?self
    {
        return $value instanceof self ? $value : self::tryFrom((string) $value);
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
