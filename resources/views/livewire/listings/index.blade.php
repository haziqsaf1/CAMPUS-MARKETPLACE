<div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6">
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <flux:heading size="xl">Campus Marketplace</flux:heading>
            <flux:subheading>Find useful items from your campus community.</flux:subheading>
        </div>
        @auth
            <flux:button variant="primary" icon="plus" :href="route('listings.create')" wire:navigate>Post a Listing</flux:button>
        @endauth
    </header>

    <section class="grid gap-3 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900 sm:grid-cols-2 lg:grid-cols-4">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search listings" />

        <select wire:model.live="category" aria-label="Filter by category" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
            <option value="">All categories</option>
            @foreach ($this->categories as $categoryOption)
                <option value="{{ $categoryOption->id }}">{{ $categoryOption->name }}</option>
            @endforeach
        </select>

        <select wire:model.live="condition" aria-label="Filter by condition" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
            <option value="">Any condition</option>
            @foreach (\App\Enums\ListingCondition::cases() as $conditionOption)
                <option value="{{ $conditionOption->value }}">{{ $conditionOption->label() }}</option>
            @endforeach
        </select>

        <select wire:model.live="sort" aria-label="Sort listings" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
            <option value="latest">Newest first</option>
            <option value="price_asc">Price: low to high</option>
            <option value="price_desc">Price: high to low</option>
        </select>

        @if ($search || $category || $condition || $sort !== 'latest')
            <div class="sm:col-span-2 lg:col-span-4">
                <flux:button variant="ghost" size="sm" wire:click="clearFilters">Clear filters</flux:button>
            </div>
        @endif
    </section>

    @if (session()->has('status'))
        <flux:callout variant="success">{{ session('status') }}</flux:callout>
    @endif

    @if ($this->listings->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
            <flux:heading size="lg">No listings found</flux:heading>
            <flux:subheading class="mt-2">Try changing your search or filters.</flux:subheading>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->listings as $listing)
                <a href="{{ route('listings.show', $listing) }}" wire:navigate wire:key="listing-{{ $listing->id }}" class="group overflow-hidden rounded-xl border border-zinc-200 bg-white transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-500">
                    @if ($listing->itemImages->first())
                        <img src="{{ $listing->itemImages->first()->url() }}" alt="{{ $listing->title }}" class="aspect-[4/3] w-full object-cover">
                    @else
                        <div class="flex aspect-[4/3] items-center justify-center bg-zinc-100 text-sm text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">No photo</div>
                    @endif

                    <div class="flex flex-col gap-2 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="font-semibold text-zinc-900 group-hover:underline dark:text-white">{{ $listing->title }}</h2>
                            <span class="shrink-0 font-semibold text-zinc-900 dark:text-white">RM {{ number_format((float) $listing->price, 2) }}</span>
                        </div>
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $listing->category->name }} · {{ \App\Enums\ListingCondition::tryFrom($listing->condition)?->label() ?? ucfirst(str_replace('_', ' ', $listing->condition)) }}</p>
                        <p class="line-clamp-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $listing->description }}</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Listed by {{ $listing->user->name }}</p>
                    </div>
                </a>
            @endforeach
        </div>

        <div>{{ $this->listings->links() }}</div>
    @endif
</div>
