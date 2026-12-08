<?php

namespace App\Livewire\Concerns;

use App\Actions\StoreListingImagesAction;
use App\Enums\ListingCondition;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;

/**
 * Photo handling and dropdown data shared by Listings/Create and Listings/Edit.
 * The using component must also `use Livewire\WithFileUploads`.
 */
trait ManagesListingForm
{
    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $photos = [];

    /** @return Collection<int, Category> */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->orderBy('name')->get(['id', 'name']);
    }

    /** @return array<int, ListingCondition> */
    #[Computed]
    public function conditions(): array
    {
        return ListingCondition::cases();
    }

    /** Drop one queued (not yet saved) photo. */
    public function removePhoto(int $index): void
    {
        unset($this->photos[$index]);

        $this->photos = array_values($this->photos);
    }

    /** Edit overrides this to subtract photos the listing already has. */
    protected function remainingPhotoSlots(): int
    {
        return StoreListingImagesAction::MAX_PER_LISTING;
    }

    /** Create overrides this: a new listing needs at least one photo. */
    protected function photosAreRequired(): bool
    {
        return false;
    }

    /** @return array<string, array<int, string>> */
    protected function photoRules(): array
    {
        $listRules = ['array', 'max:'.$this->remainingPhotoSlots()];

        if ($this->photosAreRequired()) {
            array_unshift($listRules, 'required');
        }

        return [
            'photos' => $listRules,
            // image + explicit mimes rejects SVG (a classic stored-XSS vector) and renamed non-images.
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    protected function photoMessages(): array
    {
        return [
            'photos.required' => 'Please add at least one photo.',
            'photos.max' => 'You can add up to :max more photo(s) to this listing.',
            'photos.*.image' => 'Each file must be an image.',
            'photos.*.mimes' => 'Photos must be JPG, PNG or WebP.',
            'photos.*.max' => 'Each photo must be 2 MB or smaller.',
        ];
    }
}
