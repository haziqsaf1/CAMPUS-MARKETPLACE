<?php

namespace App\Livewire\Admin;

use App\Actions\DeleteListingAction;
use App\Actions\SuspendUserAction;
use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Slim orchestrator: authorize (Policy) -> run Action -> dispatch toast. */
#[Title('Admin Dashboard')]
#[Layout('components.layouts.app')]
class Dashboard extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewDashboard', User::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage('usersPage');
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'users' => User::where('role', User::ROLE_STUDENT)->count(),
            'suspended' => User::where('is_suspended', true)->count(),
            'listings' => Listing::where('status', ListingStatus::Available->value)->count(),
            'offers' => Offer::count(),
            'completed' => Offer::where('status', Offer::STATUS_COMPLETED)->count(),
        ];
    }

    public function suspend(SuspendUserAction $action, int $userId, ?string $reason = null): void
    {
        $target = User::findOrFail($userId);
        $this->authorize('suspend', $target);

        try {
            $action->execute(Auth::user(), $target, $reason);
        } catch (DomainException $e) {
            $this->toast('error', $e->getMessage());

            return;
        }

        unset($this->stats);
        $this->toast('success', "{$target->name} has been suspended.");
    }

    public function restore(SuspendUserAction $action, int $userId): void
    {
        $target = User::findOrFail($userId);
        $this->authorize('suspend', $target);

        try {
            $action->restore(Auth::user(), $target);
        } catch (DomainException $e) {
            $this->toast('error', $e->getMessage());

            return;
        }

        unset($this->stats);
        $this->toast('success', "{$target->name} has been restored.");
    }

    public function deleteListing(DeleteListingAction $action, int $listingId): void
    {
        $listing = Listing::findOrFail($listingId);
        $this->authorize('delete', $listing);

        $action->execute($listing);

        unset($this->stats);
        $this->toast('success', 'Listing deleted.');
    }

    public function render()
    {
        $term = '%'.addcslashes($this->search, '%_\\').'%';

        return view('livewire.admin.dashboard', [
            'users' => User::query()
                ->where('role', User::ROLE_STUDENT)
                ->when($this->search !== '', fn ($q) => $q->where(
                    fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term),
                ))
                ->orderBy('name')
                ->paginate(10, pageName: 'usersPage'),
            'listings' => Listing::query()
                ->with(['seller:id,name', 'category:id,name'])
                ->latest()
                ->paginate(10, pageName: 'listingsPage'),
        ]);
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: $message);
    }
}
