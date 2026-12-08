<x-layouts.app :title="__('Student Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
        <!-- Welcome Banner -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <flux:heading size="xl">Welcome back, {{ auth()->user()->name }}</flux:heading>
                <flux:subheading>
                    {{ auth()->user()->email }} &bull; Matric No: {{ auth()->user()->matric_no ?? 'N/A' }} &bull; Campus Marketplace Buyer & Seller Portal
                </flux:subheading>
            </div>
            <div class="flex gap-2">
                <flux:button variant="primary" icon="plus" :href="route('listings.create')" wire:navigate>
                    Post New Listing
                </flux:button>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="grid gap-4 md:grid-cols-3">
            <flux:card>
                <flux:subheading>Active Listings</flux:subheading>
                <flux:heading size="xl" class="mt-2">{{ $activeListings }}</flux:heading>
            </flux:card>

            <flux:card>
                <flux:subheading>Pending Orders</flux:subheading>
                <flux:heading size="xl" class="mt-2">0</flux:heading>
            </flux:card>

            <flux:card>
                <flux:subheading>Completed Sales</flux:subheading>
                <flux:heading size="xl" class="mt-2">RM 0.00</flux:heading>
            </flux:card>
        </div>

        @if (session()->has('status'))
            <flux:callout variant="success">{{ session('status') }}</flux:callout>
        @endif

        <section class="flex flex-col gap-4">
            <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div>
                    <flux:heading size="lg">My items</flux:heading>
                    <flux:subheading>View and manage the items you have listed.</flux:subheading>
                </div>
            </header>

            @if ($listings->isEmpty())
                <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                    <flux:heading size="lg">No items listed yet</flux:heading>
                    <flux:subheading class="mt-2">Your listings will appear here after you post them.</flux:subheading>
                </div>
            @else
                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($listings as $listing)
                        <article wire:key="dashboard-listing-{{ $listing->id }}" class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                            <a href="{{ route('listings.show', $listing) }}" wire:navigate class="group block">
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
                                    <p class="text-sm text-zinc-600 dark:text-zinc-400">
                                        {{ $listing->category->name }} · {{ \App\Enums\ListingCondition::tryFrom($listing->condition)?->label() ?? ucfirst(str_replace('_', ' ', $listing->condition)) }}
                                    </p>
                                    <flux:badge>{{ ucfirst((string) $listing->status) }}</flux:badge>
                                </div>
                            </a>

                            <div class="flex flex-wrap gap-2 border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                                <flux:button size="sm" variant="outline" :href="route('listings.edit', $listing)" wire:navigate>
                                    Edit item
                                </flux:button>
                                <form
                                    method="POST"
                                    action="{{ route('listings.destroy', $listing) }}"
                                    onsubmit="return confirm('Delete this listing? This cannot be undone.');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <flux:button type="submit" size="sm" variant="danger">Delete</flux:button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{ $listings->links() }}
            @endif
        </section>
    </div>
</x-layouts.app>