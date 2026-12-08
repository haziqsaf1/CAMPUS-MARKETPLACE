@php($offer = $order)

<div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6">
    <header class="flex flex-col gap-2">
        <a href="{{ route('orders.index') }}" wire:navigate class="text-sm text-zinc-600 hover:underline dark:text-zinc-400">
            Back to orders
        </a>
        <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">Order details</h1>
    </header>

    @if ($notice)
        <flux:callout variant="success">{{ $notice }}</flux:callout>
    @endif

    <section class="flex flex-col gap-5 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $order->listing->title }}</h2>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $order->listing->description }}</p>
            </div>
            <flux:badge>{{ ucfirst($order->status) }}</flux:badge>
        </div>

        <dl class="grid gap-3 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-zinc-500 dark:text-zinc-400">Offer amount</dt>
                <dd class="font-medium text-zinc-900 dark:text-white">RM {{ number_format((float) $order->offered_price, 2) }}</dd>
            </div>
            <div>
                <dt class="text-zinc-500 dark:text-zinc-400">Buyer</dt>
                <dd class="font-medium text-zinc-900 dark:text-white">{{ $order->buyer->name }}</dd>
            </div>
        </dl>

        @if ($order->note)
            <div>
                <h3 class="text-sm font-medium text-zinc-900 dark:text-white">Buyer note</h3>
                <p class="mt-1 whitespace-pre-line text-sm text-zinc-600 dark:text-zinc-400">{{ $order->note }}</p>
            </div>
        @endif

        @if ($order->status === \App\Enums\OfferStatus::Accepted->value && ! auth()->user()->isAdmin())
            @php($contact = $this->isBuyer ? $order->listing->seller : $order->buyer)
            @if ($contact->phone_no)
                <div>
                    <h3 class="text-sm font-medium text-zinc-900 dark:text-white">Contact number</h3>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $contact->phone_no }}</p>
                </div>
            @endif
        @endif

        @if ($this->availableActions)
            <div class="flex flex-wrap gap-3">
                @foreach ($this->availableActions as $status)
                    <flux:button
                        type="button"
                        :variant="$status === \App\Enums\OfferStatus::Accepted ? 'primary' : 'outline'"
                        wire:click="changeStatus('{{ $status->value }}')"
                        wire:confirm="{{ $status->confirmMessage() }}"
                    >
                        {{ $status->actionLabel() }}
                    </flux:button>
                @endforeach
            </div>
        @endif
    </section>

    @can('review', $offer)
        <section class="flex flex-col gap-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div>
                <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Leave a review</h2>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Share your experience with the seller.</p>
            </div>

            <form method="POST" action="{{ route('offers.review', $offer) }}" class="flex flex-col gap-4">
                @csrf

                <div class="flex flex-col gap-2">
                    <label for="rating" class="text-sm font-medium text-zinc-900 dark:text-white">Rating</label>
                    <select id="rating" name="rating" required class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                        @foreach (range(5, 1) as $rating)
                            <option value="{{ $rating }}" @selected(old('rating', 5) == $rating)>
                                {{ $rating }} {{ $rating === 1 ? 'star' : 'stars' }}
                            </option>
                        @endforeach
                    </select>
                    @error('rating')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-2">
                    <label for="comment" class="text-sm font-medium text-zinc-900 dark:text-white">Comment (optional)</label>
                    <textarea id="comment" name="comment" rows="4" maxlength="1000" class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">{{ old('comment') }}</textarea>
                    @error('comment')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <flux:button type="submit" variant="primary">Submit review</flux:button>
                </div>
            </form>
        </section>
    @endcan
</div>
