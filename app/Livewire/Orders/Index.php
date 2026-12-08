<?php

namespace App\Livewire\Orders;

use App\Models\Offer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('My Orders')]
#[Layout('components.layouts.app')]
class Index extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    #[Url(except: 'buying')]
    public string $tab = 'buying';

    #[Url(except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Offer::class);
    }

    public function switchTab(string $tab): void
    {
        $this->tab = in_array($tab, ['buying', 'selling'], true) ? $tab : 'buying';
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<Offer>
     */
    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        $userId = (int) auth()->id();

        $query = Offer::query()
            ->with(['listing.category', 'listing.user', 'listing.itemImages', 'buyer']);

        if ($this->tab === 'selling') {
            $query->whereHas('listing', fn (Builder $q) => $q->where('user_id', $userId));
        } else {
            $query->where('buyer_id', $userId);
        }

        if ($this->status !== '' && in_array($this->status, ['pending', 'accepted', 'completed', 'cancelled'], true)) {
            $query->where('status', $this->status);
        }

        return $query->latest()->paginate(10);
    }

    public function render()
    {
        return view('livewire.orders.index');
    }
}
