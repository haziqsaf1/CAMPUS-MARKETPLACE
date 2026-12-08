<?php

namespace App\Livewire\Listings;

use App\Actions\DeleteListingImageAction;
use App\Actions\StoreListingImagesAction;
use App\Actions\UpdateListingAction;
use App\Livewire\Concerns\ManagesListingForm;
use App\Livewire\Forms\ListingForm;
use App\Models\ItemImage;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Edit listing')]
#[Layout('components.layouts.app')]
class Edit extends Component
{
    use AuthorizesRequests;
    use ManagesListingForm;
    use WithFileUploads;

    public Listing $listing;

    public ListingForm $form;

    public function mount(Listing $listing): void
    {
        $this->authorize('update', $listing);

        $this->listing = $listing;
        $this->form->fillFrom($listing);
    }

    /** @return Collection<int, ItemImage> */
    #[Computed]
    public function images(): Collection
    {
        return $this->listing->itemImages()->get();
    }

    public function save(UpdateListingAction $updateListing, StoreListingImagesAction $storeImages): void
    {
        $this->authorize('update', $this->listing);

        $this->form->sanitize();
        $this->form->validate();
        $this->validate($this->photoRules(), $this->photoMessages());

        DB::transaction(function () use ($updateListing, $storeImages): void {
            $updateListing->execute($this->listing, $this->form->payload());

            $storeImages->execute($this->listing, $this->photos);
        });

        session()->flash('status', 'Listing updated.');

        $this->redirectRoute('listings.show', ['listing' => $this->listing], navigate: true);
    }

    public function removeImage(int $imageId, DeleteListingImageAction $deleteImage): void
    {
        $this->authorize('update', $this->listing);

        // Looked up through THIS listing's relation, so a tampered id from another listing is a 404, not a delete.
        $image = $this->listing->itemImages()->find($imageId);
        abort_if($image === null, 404);

        $deleteImage->execute($image);

        unset($this->images); // drop the cached computed value so the grid re-renders
    }

    protected function remainingPhotoSlots(): int
    {
        return max(0, StoreListingImagesAction::MAX_PER_LISTING - $this->listing->itemImages()->count());
    }
}
