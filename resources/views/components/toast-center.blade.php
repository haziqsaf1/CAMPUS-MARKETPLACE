<div
    x-data="toastCenter"
    x-on:toast.window="add($event.detail)"
    class="pointer-events-none fixed inset-0 z-50 flex flex-col items-end gap-3 p-4 sm:p-6"
    aria-live="polite"
    aria-atomic="false"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-cloak
            x-transition
            class="pointer-events-auto flex w-full max-w-sm items-start justify-between gap-4 rounded-lg border border-zinc-200 bg-white p-4 text-zinc-900 shadow-lg dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
            role="status"
        >
            <p class="text-sm" x-text="toast.message"></p>
            <button
                type="button"
                class="text-zinc-500 hover:text-zinc-900 dark:hover:text-white"
                x-on:click="remove(toast.id)"
                aria-label="Dismiss notification"
            >
                &times;
            </button>
        </div>
    </template>
</div>
