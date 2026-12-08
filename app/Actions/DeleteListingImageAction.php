<?php

namespace App\Actions;

use App\Models\ItemImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteListingImageAction
{
    public function execute(ItemImage $image): void
    {
        $path = $image->image_path;

        DB::transaction(fn () => $image->delete());

        // Remove the file only once the row is really gone.
        Storage::disk('public')->delete($path);
    }
}
