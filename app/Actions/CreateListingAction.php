<?php

namespace App\Actions;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateListingAction
{
    /**
     * Create a new marketplace listing owned by the given seller.
     *
     * @param  array{title: string, description: string, price: float|int|string, condition: string, category_id: int|string, status?: string}  $data
     */
    public function execute(User $user, array $data): Listing
    {
        return DB::transaction(function () use ($user, $data): Listing {
            return Listing::query()->create([
                'user_id' => $user->id,
                'category_id' => (int) $data['category_id'],
                'title' => trim(strip_tags((string) $data['title'])),
                'description' => trim(strip_tags((string) $data['description'])),
                'price' => $data['price'],
                'condition' => (string) $data['condition'],
                'status' => (string) ($data['status'] ?? 'available'),
            ]);
        });
    }

    /**
     * Alias for execute() to support callers using handle().
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, array $data): Listing
    {
        return $this->execute($user, $data);
    }
}
