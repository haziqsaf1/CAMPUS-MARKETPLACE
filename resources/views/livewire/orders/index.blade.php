<div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 sm:p-6">
    <header>
        <flux:heading size="xl">My Orders</flux:heading>
        <flux:subheading>Track your purchases and manage offers on your listings.</flux:subheading>
    </header>

    <section class="flex flex-col gap-4 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-wrap gap-2">
            <flux:button :variant="$tab === 'buying' ? 'primary' : 'ghost'" wire:click="switchTab('buying')">Purchases</flux:button>
            <flux:button :variant="$tab === 'selling' ? 'primary' : 'ghost'" wire:click="switchTab('selling')">Offers on my listings</flux:button>
        </div>

        <select wire:model.live="status" aria-label="Filter orders by status" class="w-full max-w-xs rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
            <option value="">All statuses</option>
            <option value="pending">Pending</option>
            <option value="accepted">Accepted</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
        </select>
    </section>

    @if ($this->orders->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
            <flux:heading size="lg">No orders yet</flux:heading>
            <flux:subheading class="mt-2">
                {{ $tab === 'buying' ? 'Offers you make will appear here.' : 'Offers from other students will appear here.' }}
            </flux:subheading>
            @if ($tab === 'buying')
                <flux:button class="mt-4" variant="primary" :href="route('listings.index')" wire:navigate>Browse Marketplace</flux:button>
            @endif
        </div>
    @else
        <div class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            @foreach ($this->orders as $order)
                <a href="{{ route('orders.show', $order) }}" wire:navigate wire:key="order-{{ $order->id }}" class="flex flex-col gap-3 border-b border-zinc-200 p-4 last:border-b-0 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-col gap-1">
                        <span class="font-medium text-zinc-900 dark:text-white">{{ $order->listing->title }}</span>
                        <span class="text-sm text-zinc-600 dark:text-zinc-400">
                            {{ $tab === 'buying' ? 'Seller: '.$order->listing->user->name : 'Buyer: '.$order->buyer->name }}
                        </span>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $order->created_at->format('M j, Y') }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 sm:justify-end">
                        <span class="font-semibold text-zinc-900 dark:text-white">RM {{ number_format((float) $order->offered_price, 2) }}</span>
                        <flux:badge>{{ ucfirst($order->status) }}</flux:badge>
                    </div>
                </a>
            @endforeach
        </div>

        <div>{{ $this->orders->links() }}</div>
    @endif
</div>
