<?php

namespace App\Actions;

use App\Models\Listing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Delete a listing together with its image files. */
class DeleteListingAction
{
    public function execute(Listing $listing): void
    {
        $paths = $listing->itemImages()->pluck('image_path')->all();

        DB::transaction(function () use ($listing) {
            $listing->delete();
        });

        // Only touch the disk after the DB commit succeeded.
        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }
    }
}
