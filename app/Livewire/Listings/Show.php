<?php

namespace App\Livewire\Listings;

use App\Enums\ListingStatus;
use App\Actions\SubmitOfferAction;
use App\Http\Requests\StoreOfferRequest;
use App\Models\Listing;
use App\Models\Offer;
use DomainException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Show extends Component
{
    use AuthorizesRequests;

    public Listing $listing;

    public string $offered_price = '';

    public ?string $note = null;

    public function mount(Listing $listing): void
    {
        $this->authorize('view', $listing);

        $this->listing = $listing->load(['category', 'user', 'itemImages']);
        $this->offered_price = number_format((float) $listing->price, 2, '.', '');
    }

    #[Computed]
    public function isOwner(): bool
    {
        return auth()->check() && (int) auth()->id() === (int) $this->listing->user_id;
    }

    #[Computed]
    public function canMakeOffer(): bool
    {
        if (! auth()->check() || $this->isOwner) {
            return false;
        }

        $status = $this->listing->status instanceof \BackedEnum
            ? $this->listing->status->value
            : (string) $this->listing->status;

        return ListingStatus::resolve($status) === ListingStatus::Available;
    }

    public function submitOffer(SubmitOfferAction $submitOffer): void
    {
        $this->authorize('create', [Offer::class, $this->listing]);

        if ($this->note !== null) {
            $cleaned = trim(strip_tags($this->note));
            $this->note = $cleaned === '' ? null : $cleaned;
        }

        $data = $this->validate(
            StoreOfferRequest::offerRules(),
            StoreOfferRequest::offerMessages()
        );

        try {
            $offer = $submitOffer->execute(auth()->user(), $this->listing, $data);
        } catch (DomainException $e) {
            $this->addError('offered_price', $e->getMessage());

            return;
        }

        session()->flash('status', 'Your offer has been sent to the seller.');

        $this->redirectRoute('orders.show', ['order' => $offer], navigate: true);
    }

    public function render()
    {
        return view('livewire.listings.show')
            ->title($this->listing->title);
    }
}
