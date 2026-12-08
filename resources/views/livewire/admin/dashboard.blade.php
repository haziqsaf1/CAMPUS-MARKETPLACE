<div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6">
    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div>
            <flux:heading size="xl">Admin dashboard</flux:heading>
            <flux:subheading>Signed in as {{ auth()->user()->email }} · Manage students, listings, and marketplace activity.</flux:subheading>
        </div>
        <flux:badge color="red" icon="shield-check">Administrator</flux:badge>
    </header>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <flux:card>
            <flux:subheading>Students</flux:subheading>
            <flux:heading size="xl" class="mt-2">{{ $this->stats['users'] }}</flux:heading>
        </flux:card>
        <flux:card>
            <flux:subheading>Suspended</flux:subheading>
            <flux:heading size="xl" class="mt-2">{{ $this->stats['suspended'] }}</flux:heading>
        </flux:card>
        <flux:card>
            <flux:subheading>Available listings</flux:subheading>
            <flux:heading size="xl" class="mt-2">{{ $this->stats['listings'] }}</flux:heading>
        </flux:card>
        <flux:card>
            <flux:subheading>Offers</flux:subheading>
            <flux:heading size="xl" class="mt-2">{{ $this->stats['offers'] }}</flux:heading>
        </flux:card>
        <flux:card>
            <flux:subheading>Completed orders</flux:subheading>
            <flux:heading size="xl" class="mt-2">{{ $this->stats['completed'] }}</flux:heading>
        </flux:card>
    </section>

    <section class="flex flex-col gap-4">
        <div>
            <flux:heading size="lg">Students</flux:heading>
            <flux:input class="mt-3 max-w-md" wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search by name or email" />
        </div>

        <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">
                    <tr>
                        <th class="px-4 py-3 font-medium">Student</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 text-right font-medium">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($users as $user)
                        <tr wire:key="admin-user-{{ $user->id }}">
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $user->name }}</div>
                                <div class="text-zinc-500 dark:text-zinc-400">{{ $user->email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <flux:badge :color="$user->isSuspended() ? 'red' : 'green'">
                                    {{ $user->isSuspended() ? 'Suspended' : 'Active' }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if (! $user->isAdmin() && $user->id !== auth()->id())
                                    @if ($user->isSuspended())
                                        <flux:button size="sm" variant="outline" wire:click="restore({{ $user->id }})" wire:confirm="Restore this student account?">Restore</flux:button>
                                    @else
                                        <flux:button size="sm" variant="danger" wire:click="suspend({{ $user->id }})" wire:confirm="Suspend this student account?">Suspend</flux:button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-zinc-500 dark:text-zinc-400">No students found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </section>

    <section class="flex flex-col gap-4">
        <flux:heading size="lg">Listings</flux:heading>
        <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">
                    <tr>
                        <th class="px-4 py-3 font-medium">Listing</th>
                        <th class="px-4 py-3 font-medium">Seller</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 text-right font-medium">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($listings as $listing)
                        <tr wire:key="admin-listing-{{ $listing->id }}">
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $listing->title }}</div>
                                <div class="text-zinc-500 dark:text-zinc-400">{{ $listing->category->name }} · RM {{ number_format((float) $listing->price, 2) }}</div>
                            </td>
                            <td class="px-4 py-3 text-zinc-700 dark:text-zinc-300">{{ $listing->seller->name }}</td>
                            <td class="px-4 py-3"><flux:badge>{{ ucfirst((string) $listing->status) }}</flux:badge></td>
                            <td class="px-4 py-3 text-right">
                                <flux:button size="sm" variant="danger" wire:click="deleteListing({{ $listing->id }})" wire:confirm="Delete this listing? This cannot be undone.">Delete</flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-zinc-500 dark:text-zinc-400">No listings found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $listings->links() }}
    </section>
</div>
