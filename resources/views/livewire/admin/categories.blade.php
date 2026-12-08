<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6">
    <header>
        <flux:heading size="xl">Manage Categories</flux:heading>
        <flux:subheading>Create, edit, and remove marketplace categories.</flux:subheading>
    </header>

    <section class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_2fr]">
        <flux:card>
            <form wire:submit="save" class="flex flex-col gap-4">
                <flux:field>
                    <flux:label>Name</flux:label>
                    <flux:input wire:model="form.name" maxlength="60" />
                    <flux:error name="form.name" />
                </flux:field>

                <flux:field>
                    <flux:label>Description</flux:label>
                    <flux:textarea wire:model="form.description" rows="3" />
                    <flux:error name="form.description" />
                </flux:field>

                <div class="flex gap-2">
                    <flux:button type="submit" variant="primary">Save</flux:button>
                    @if ($this->form->category)
                        <flux:button type="button" variant="ghost" wire:click="cancel">Cancel</flux:button>
                    @endif
                </div>
            </form>
        </flux:card>

        <flux:card>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">
                        <tr>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3 text-right">Listings</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse ($categories as $category)
                            <tr wire:key="category-{{ $category->id }}">
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ $category->name }}</div>
                                    @if ($category->description)
                                        <div class="text-zinc-500">{{ $category->description }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">{{ $category->listings_count }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <flux:button size="sm" variant="outline" wire:click="edit({{ $category->id }})">Edit</flux:button>
                                        <flux:button size="sm" variant="danger" wire:click="deleteCategory({{ $category->id }})" wire:confirm="Delete this category?">Delete</flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-zinc-500">No categories found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </flux:card>
    </section>
</div>
