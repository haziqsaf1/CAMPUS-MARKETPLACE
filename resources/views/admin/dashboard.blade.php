<x-layouts.app :title="__('Admin Moderation Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl">
        <!-- Admin Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <flux:heading size="xl">Admin Moderation Panel</flux:heading>
                <flux:subheading>
                    Logged in as {{ auth()->user()->name }} (Administrator)
                </flux:subheading>
            </div>
            <flux:badge color="red" icon="shield-check">Admin Access</flux:badge>
        </div>

        <!-- Platform Overview Stats -->
        <div class="grid gap-4 md:grid-cols-3">
            <flux:card>
                <flux:subheading>Registered Students</flux:subheading>
                <flux:heading size="xl" class="mt-2">{{ \App\Models\User::where('role', 'student')->count() }}</flux:heading>
            </flux:card>

            <flux:card>
                <flux:subheading>Flagged Listings</flux:subheading>
                <flux:heading size="xl" class="mt-2">0</flux:heading>
            </flux:card>

            <flux:card>
                <flux:subheading>Pending Reports</flux:subheading>
                <flux:heading size="xl" class="mt-2">0</flux:heading>
            </flux:card>
        </div>

        <!-- Moderation Queue -->
        <flux:card class="flex-1">
            <flux:heading size="lg">Moderation & Verification Queue</flux:heading>
            <flux:subheading class="mb-4">Review reported items and verify campus student accounts.</flux:subheading>
            <div class="rounded-lg border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                <p class="text-sm text-zinc-500">All campus listings and user reports are currently clear.</p>
            </div>
        </flux:card>
    </div>
</x-layouts.app>