<div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6">
    <header class="flex flex-col gap-2">
        <a href="{{ route('dashboard') }}" wire:navigate class="text-sm text-zinc-600 hover:underline dark:text-zinc-400">
            Back to dashboard
        </a>
        <div>
            <flux:heading size="xl">Edit listing</flux:heading>
            <flux:subheading>Update your item details and photos.</flux:subheading>
        </div>
    </header>

    <form wire:submit="save" class="flex flex-col gap-6">
        <section class="flex flex-col gap-5 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:field>
                <flux:label>Item title</flux:label>
                <flux:input wire:model="form.title" maxlength="150" placeholder="e.g. Scientific calculator" />
                <flux:error name="form.title" />
            </flux:field>

            <flux:field>
                <flux:label>Description</flux:label>
                <flux:textarea wire:model="form.description" rows="5" maxlength="5000" placeholder="Describe the item's condition and any useful details." />
                <flux:error name="form.description" />
            </flux:field>

            <div class="grid gap-5 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Price (RM)</flux:label>
                    <flux:input type="number" wire:model="form.price" min="0" max="999999.99" step="0.01" placeholder="0.00" />
                    <flux:error name="form.price" />
                </flux:field>

                <flux:field>
                    <flux:label>Condition</flux:label>
                    <select wire:model="form.condition" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                        <option value="">Choose condition</option>
                        @foreach ($this->conditions as $condition)
                            <option value="{{ $condition->value }}">{{ $condition->label() }}</option>
                        @endforeach
                    </select>
                    <flux:error name="form.condition" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Category</flux:label>
                <select wire:model="form.category_id" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                    <option value="">Choose category</option>
                    @foreach ($this->categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                <flux:error name="form.category_id" />
            </flux:field>
        </section>

        <section class="flex flex-col gap-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div>
                <flux:heading size="lg">Photos</flux:heading>
                <flux:subheading>JPG, PNG, or WebP; up to 5 photos total, 2 MB each.</flux:subheading>
            </div>

            @if ($this->images->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($this->images as $image)
                        <div wire:key="existing-listing-image-{{ $image->id }}" class="relative">
                            <img src="{{ $image->url() }}" alt="{{ $listing->title }}" class="aspect-square w-full rounded-lg object-cover">
                            <flux:button
                                type="button"
                                size="sm"
                                variant="danger"
                                class="absolute right-2 top-2"
                                wire:click="removeImage({{ $image->id }})"
                                wire:confirm="Remove this photo from the listing?"
                            >
                                Remove
                            </flux:button>
                        </div>
                    @endforeach
                </div>
            @endif

            <input
                type="file"
                wire:model="photos"
                accept="image/jpeg,image/png,image/webp"
                multiple
                class="block w-full text-sm text-zinc-600 file:mr-4 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-4 file:py-2 file:font-medium file:text-zinc-900 hover:file:bg-zinc-200 dark:text-zinc-400 dark:file:bg-zinc-800 dark:file:text-white"
            />
            <flux:error name="photos" />
            <flux:error name="photos.*" />

            <div wire:loading wire:target="photos" class="text-sm text-zinc-500">Uploading photos...</div>

            @if ($photos)
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($photos as $index => $photo)
                        <div wire:key="new-listing-photo-{{ $index }}" class="relative">
                            @if ($photo->isPreviewable())
                                <img src="{{ $photo->temporaryUrl() }}" alt="Selected listing photo" class="aspect-square w-full rounded-lg object-cover">
                            @else
                                <div class="flex aspect-square items-center justify-center rounded-lg bg-zinc-100 p-3 text-center text-sm text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">Preview unavailable</div>
                            @endif
                            <flux:button type="button" size="sm" variant="danger" class="absolute right-2 top-2" wire:click="removePhoto({{ $index }})">
                                Remove
                            </flux:button>
                            <flux:error name="photos.{{ $index }}" />
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <flux:button variant="ghost" :href="route('dashboard')" wire:navigate>Cancel</flux:button>
            <flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="save,photos">
                Save changes
            </flux:button>
        </div>
    </form>
</div>
