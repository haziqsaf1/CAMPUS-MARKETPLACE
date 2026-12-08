/**
 * Alpine.js client components (Tuan Mohamed Syafiq).
 *
 * Livewire 3 bundles Alpine, so we only register components on `alpine:init`.
 * Import this file once from resources/js/app.js:
 *
 *     import './alpine/components';
 *
 * SECURITY: every template that uses these components renders user-controlled
 * text with x-text (which escapes), never x-html.
 */
document.addEventListener('alpine:init', () => {
    /**
     * Image preview for upload inputs.
     * <div x-data="imagePreview({ max: 5, maxSizeMb: 2 })"> ... </div>
     * Client-side checks are UX only; the server (Form Request) is the authority.
     */
    Alpine.data('imagePreview', ({ max = 5, maxSizeMb = 2 } = {}) => ({
        previews: [], // [{ name, url }]
        error: '',

        pick(event) {
            this.error = '';
            const files = Array.from(event.target.files ?? []);

            if (files.length > max) {
                this.error = `You can upload at most ${max} images.`;
                return this.reset(event.target);
            }

            const invalid = files.find(
                (f) => !f.type.startsWith('image/') || f.size > maxSizeMb * 1024 * 1024,
            );
            if (invalid) {
                this.error = `"${invalid.name}" must be an image under ${maxSizeMb} MB.`;
                return this.reset(event.target);
            }

            this.revokeAll();
            this.previews = files.map((f) => ({ name: f.name, url: URL.createObjectURL(f) }));
        },

        remove(index) {
            const input = this.$refs.input;
            const dt = new DataTransfer();
            Array.from(input.files).forEach((file, i) => i !== index && dt.items.add(file));

            URL.revokeObjectURL(this.previews[index].url);
            this.previews.splice(index, 1);

            // Keep the real <input> in sync and tell Livewire (wire:model) about it.
            input.files = dt.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        },

        reset(input) {
            input.value = '';
            this.revokeAll();
            this.previews = [];
        },

        revokeAll() {
            this.previews.forEach((p) => URL.revokeObjectURL(p.url));
        },

        destroy() {
            this.revokeAll();
        },
    }));

    /**
     * Toast centre. Livewire components fire:
     *     $this->dispatch('toast', type: 'success', message: 'Saved');
     * Plain JS can fire:  window.dispatchEvent(new CustomEvent('toast', { detail: {...} }))
     */
    Alpine.data('toastCenter', () => ({
        toasts: [],
        counter: 0,

        add({ type = 'success', message = '', timeout = 4000 } = {}) {
            if (!message) return;
            const id = ++this.counter;
            this.toasts.push({ id, type, message });
            setTimeout(() => this.remove(id), timeout);
        },

        remove(id) {
            this.toasts = this.toasts.filter((t) => t.id !== id);
        },
    }));

    /** Dynamic tab switcher: x-data="tabs('users')" */
    Alpine.data('tabs', (initial = '') => ({
        active: initial,
        select(name) {
            this.active = name;
        },
        is(name) {
            return this.active === name;
        },
    }));

    /**
     * Confirmation modal for destructive actions. Open it with:
     *     $dispatch('confirm-action', { title, message, action: 'suspend', id: 5, confirmLabel, needsReason })
     * On confirm it calls the Livewire method: $wire.$call(action, id[, reason]).
     */
    Alpine.data('confirmModal', () => ({
        open: false,
        busy: false,
        title: '',
        message: '',
        action: '',
        id: null,
        confirmLabel: 'Confirm',
        needsReason: false,
        reason: '',

        show(detail = {}) {
            this.title = detail.title ?? 'Are you sure?';
            this.message = detail.message ?? '';
            this.action = detail.action ?? '';
            this.id = detail.id ?? null;
            this.confirmLabel = detail.confirmLabel ?? 'Confirm';
            this.needsReason = Boolean(detail.needsReason);
            this.reason = '';
            this.open = true;
            this.$nextTick(() => this.$refs.cancel?.focus());
        },

        close() {
            this.open = false;
            this.busy = false;
        },

        async confirm() {
            if (!this.action || this.busy) return;
            this.busy = true;
            const args = this.needsReason ? [this.id, this.reason] : [this.id];
            try {
                await this.$wire.$call(this.action, ...args);
            } finally {
                this.close();
            }
        },
    }));
});
