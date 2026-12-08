<?php

namespace App\Actions;

use App\Models\ItemImage;
use App\Models\Listing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Saves uploaded photos to the public disk and records them as item_images rows. */
class StoreListingImagesAction
{
    public const MAX_PER_LISTING = 5;

    /**
     * @param  iterable<UploadedFile>  $files  Already validated as image/jpg|png|webp, max 2 MB.
     * @return Collection<int, ItemImage>
     *
     * @throws ValidationException when the listing would exceed the photo limit.
     */
    public function execute(Listing $listing, iterable $files): Collection
    {
        $files = collect($files)->values();

        if ($files->isEmpty()) {
            return collect();
        }

        if ($listing->itemImages()->count() + $files->count() > self::MAX_PER_LISTING) {
            throw ValidationException::withMessages([
                'photos' => 'A listing can have at most '.self::MAX_PER_LISTING.' photos.',
            ]);
        }

        $stored = [];

        try {
            foreach ($files as $file) {
                // store() generates a random file name, so the client-supplied name is never trusted.
                $stored[] = $file->store("listings/{$listing->getKey()}", 'public');
            }

            return DB::transaction(
                fn () => collect($stored)->map(
                    fn (string $path) => $listing->itemImages()->create(['image_path' => $path])
                )
            );
        } catch (Throwable $e) {
            Storage::disk('public')->delete($stored); // do not leave orphan files behind

            throw $e;
        }
    }
}
