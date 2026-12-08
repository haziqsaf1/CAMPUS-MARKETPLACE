<?php

namespace App\Livewire\Listings;

use App\Enums\ListingStatus;
use App\Enums\ListingCondition;
use App\Models\Category;
use App\Models\Listing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Campus Marketplace')]
#[Layout('components.layouts.app')]
class Index extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $condition = '';

    #[Url(except: 'latest')]
    public string $sort = 'latest';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedCondition(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'category', 'condition', 'sort']);
        $this->resetPage();
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->orderBy('name')->get();
    }

    /**
     * @return LengthAwarePaginator<Listing>
     */
    #[Computed]
    public function listings(): LengthAwarePaginator
    {
        $keyword = trim(strip_tags($this->search));

        $query = Listing::query()
            ->with(['category', 'user', 'itemImages'])
            ->where('status', ListingStatus::Available->value);

        if (Schema::hasColumn('users', 'is_suspended')) {
            $query->whereHas('user', fn (Builder $q) => $q->where('is_suspended', false));
        }

        if ($keyword !== '') {
            $query->where(function (Builder $q) use ($keyword): void {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        if ($this->category !== '') {
            if (is_numeric($this->category)) {
                $query->where('category_id', (int) $this->category);
            } else {
                $query->whereHas('category', fn (Builder $q) => $q->where('slug', $this->category));
            }
        }

        if ($this->condition !== '' && ListingCondition::tryFrom($this->condition) !== null) {
            $query->where('condition', $this->condition);
        }

        match ($this->sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            default => $query->latest(),
        };

        return $query->paginate(9);
    }

    public function render()
    {
        return view('livewire.listings.index');
    }
}
