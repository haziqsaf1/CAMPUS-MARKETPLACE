<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_STUDENT = 'student';

    /**
     * SECURITY: `role`, `is_suspended`, `suspended_at` and `suspension_reason`
     * are intentionally NOT mass assignable. A crafted registration request
     * must never be able to set role=admin. Only trusted code (factories,
     * seeders, SuspendUserAction) writes them, using forceFill()/attributes.
     */
    protected $fillable = [
        'name',
        'email',
        'phone_no',
        'password',
    ];

    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_suspended' => 'boolean',
            'suspended_at' => 'datetime',
        ];
    }

    // ---- Relationships -------------------------------------------------

    /** Listings this user is selling. */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /** Offers this user made as a buyer. */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class, 'buyer_id');
    }

    /** Offers other students made on this user's listings. */
    public function receivedOffers(): HasManyThrough
    {
        return $this->hasManyThrough(Offer::class, Listing::class, 'user_id', 'listing_id');
    }

    /** Reviews this user wrote as a buyer. */
    public function writtenReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    /** Reviews this user received as a seller. */
    public function receivedReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'seller_id');
    }

    // ---- Helpers -------------------------------------------------------

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSuspended(): bool
    {
        return (bool) $this->is_suspended;
    }

    /** Used by the Livewire starter kit layouts (avatar initials). */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }
}
