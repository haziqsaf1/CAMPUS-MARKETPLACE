<?php

namespace App\Enums;

/**
 * Lifecycle of an offer ("order") on a listing.
 *
 *   pending ──► accepted ──► completed
 *      │            │
 *      └────────────┴──────► cancelled
 *
 * completed and cancelled are terminal.
 */
enum OfferStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Accepts either an enum case or the raw string stored in offers.status,
     * so the code works whether or not the Offer model casts the column.
     */
    public static function resolve(self|string $value): self
    {
        return $value instanceof self ? $value : self::from($value);
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Accepted, self::Cancelled],
            self::Accepted => [self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /** An offer that still needs attention from buyer or seller. */
    public function isActive(): bool
    {
        return $this === self::Pending || $this === self::Accepted;
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Flux badge colour. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Accepted => 'sky',
            self::Completed => 'green',
            self::Cancelled => 'red',
        };
    }

    /** Text for the button that moves an offer *to* this status. */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Pending => 'Reopen',
            self::Accepted => 'Accept offer',
            self::Completed => 'Mark as completed',
            self::Cancelled => 'Cancel order',
        };
    }

    public function confirmMessage(): string
    {
        return match ($this) {
            self::Pending => 'Reopen this order?',
            self::Accepted => 'Accept this offer? The listing will be reserved for this buyer.',
            self::Completed => 'Mark as completed? The listing will be marked sold and other pending offers cancelled.',
            self::Cancelled => 'Cancel this order? This cannot be undone.',
        };
    }
}
