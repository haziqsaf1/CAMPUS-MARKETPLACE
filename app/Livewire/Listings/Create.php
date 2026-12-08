<?php

namespace App\Livewire\Listings;

use App\Actions\CreateListingAction;
use App\Actions\StoreListingImagesAction;
use App\Enums\ListingStatus;
use App\Livewire\Concerns\ManagesListingForm;
use App\Livewire\Forms\ListingForm;
use App\Models\Listing;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Slim orchestrator: authorize -> sanitize + validate -> run actions -> redirect.
 * Business logic lives in CreateListingAction (Hairi) and StoreListingImagesAction.
 */
#[Title('Sell a product')]
#[Layout('components.layouts.app')]
class Create extends Component
{
    use AuthorizesRequests;
    use ManagesListingForm;
    use WithFileUploads;

    public ListingForm $form;

    public function mount(): void
    {
        $this->authorize('create', Listing::class);
    }

    public function save(CreateListingAction $createListing, StoreListingImagesAction $storeImages): void
    {
        $this->authorize('create', Listing::class);

        $this->form->sanitize();
        $this->validate(
            $this->form->componentRules() + $this->photoRules(),
            $this->form->componentMessages() + $this->photoMessages(),
        );

        // One transaction: if the photos are rejected, the listing is rolled back too.
        $listing = DB::transaction(function () use ($createListing, $storeImages): Listing {
            $listing = $createListing->execute(
                auth()->user(),
                $this->form->payload() + ['status' => ListingStatus::Available->value],
            );

            $storeImages->execute($listing, $this->photos);

            return $listing;
        });

        session()->flash('status', 'Your listing is live.');

        $this->redirectRoute('listings.show', ['listing' => $listing], navigate: true);
    }

    protected function photosAreRequired(): bool
    {
        return true;
    }
}
