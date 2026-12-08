<?php

namespace App\Actions;

use App\Models\Listing;
use Illuminate\Support\Facades\DB;

class UpdateListingAction
{
    /**
     * Update an existing listing's editable fields without altering ownership or status.
     *
     * @param  array{title?: string, description?: string, price?: float|int|string, condition?: string, category_id?: int|string}  $data
     */
    public function execute(Listing $listing, array $data): Listing
    {
        return DB::transaction(function () use ($listing, $data): Listing {
            $payload = [];

            if (array_key_exists('category_id', $data)) {
                $payload['category_id'] = (int) $data['category_id'];
            }

            if (array_key_exists('title', $data)) {
                $payload['title'] = trim(strip_tags((string) $data['title']));
            }

            if (array_key_exists('description', $data)) {
                $payload['description'] = trim(strip_tags((string) $data['description']));
            }

            if (array_key_exists('price', $data)) {
                $payload['price'] = $data['price'];
            }

            if (array_key_exists('condition', $data)) {
                $payload['condition'] = (string) $data['condition'];
            }

            $listing->update($payload);

            return $listing->refresh();
        });
    }

    /**
     * Alias for execute() to support callers using handle().
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Listing $listing, array $data): Listing
    {
        return $this->execute($listing, $data);
    }
}
