<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6">
    <a href="{{ route('listings.index') }}" wire:navigate class="text-sm text-zinc-600 hover:underline dark:text-zinc-400">
        Back to marketplace
    </a>

    @if (session()->has('status'))
        <flux:callout variant="success">{{ session('status') }}</flux:callout>
    @endif

    <div class="grid gap-8 lg:grid-cols-2">
        <section class="flex flex-col gap-3">
            @if ($listing->itemImages->isNotEmpty())
                <img src="{{ $listing->itemImages->first()->url() }}" alt="{{ $listing->title }}" class="aspect-square w-full rounded-xl object-cover">
                @if ($listing->itemImages->count() > 1)
                    <div class="grid grid-cols-4 gap-3">
                        @foreach ($listing->itemImages->skip(1) as $image)
                            <img src="{{ $image->url() }}" alt="{{ $listing->title }}" class="aspect-square w-full rounded-lg object-cover">
                        @endforeach
                    </div>
                @endif
            @else
                <div class="flex aspect-square items-center justify-center rounded-xl bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">No photo</div>
            @endif
        </section>

        <section class="flex flex-col gap-5">
            <div class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <flux:badge>{{ $listing->category->name }}</flux:badge>
                    <flux:badge>{{ \App\Enums\ListingCondition::tryFrom($listing->condition)?->label() ?? ucfirst(str_replace('_', ' ', $listing->condition)) }}</flux:badge>
                </div>
                <flux:heading size="xl">{{ $listing->title }}</flux:heading>
                <p class="text-2xl font-semibold text-zinc-900 dark:text-white">RM {{ number_format((float) $listing->price, 2) }}</p>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">Listed by {{ $listing->user->name }}</p>
            </div>

            @auth
                <section class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg">Contact seller</flux:heading>
                    @if ($listing->user->phone_no)
                        <a href="tel:{{ $listing->user->phone_no }}" class="mt-2 inline-block text-sm font-medium text-zinc-700 hover:underline dark:text-zinc-300">
                            {{ $listing->user->phone_no }}
                        </a>
                    @else
                        <flux:subheading class="mt-2">The seller has not added a phone number.</flux:subheading>
                    @endif
                </section>
            @endauth

            <div class="whitespace-pre-line text-sm leading-6 text-zinc-700 dark:text-zinc-300">{{ $listing->description }}</div>

            @if ($this->isOwner)
                <flux:callout>Your listing is live in the marketplace.</flux:callout>
            @elseif ($this->canMakeOffer)
                <form wire:submit="submitOffer" class="flex flex-col gap-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg">Make an offer</flux:heading>
                    <flux:field>
                        <flux:label>Your offer (RM)</flux:label>
                        <flux:input type="number" wire:model="offered_price" min="0.01" step="0.01" />
                        <flux:error name="offered_price" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Note (optional)</flux:label>
                        <flux:textarea wire:model="note" rows="3" maxlength="1000" placeholder="Add a message for the seller." />
                        <flux:error name="note" />
                    </flux:field>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submitOffer">Send offer</flux:button>
                </form>
            @else
                <flux:callout>This listing is not currently accepting offers.</flux:callout>
            @endif
        </section>
    </div>
</div>
