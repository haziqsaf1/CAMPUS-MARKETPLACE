<?php

namespace App\Livewire\Orders;

use App\Actions\UpdateOrderStatusAction;
use App\Enums\OfferStatus;
use App\Models\Offer;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Order detail page with the pending -> accepted -> completed / cancelled workflow.
 * The route parameter is {order} (per the route plan) and binds to the Offer model.
 */
#[Title('Order details')]
#[Layout('components.layouts.app')]
class Show extends Component
{
    use AuthorizesRequests;

    public Offer $order;

    /** Inline confirmation shown after a successful change (also dispatched as a "notify" browser event). */
    public ?string $notice = null;

    public function mount(Offer $order): void
    {
        $this->authorize('view', $order);

        $this->order = $order;
    }

    public function changeStatus(string $status, UpdateOrderStatusAction $updateStatus): void
    {
        // The value comes from the browser, so treat it as untrusted input.
        $next = OfferStatus::tryFrom($status);

        if ($next === null) {
            throw ValidationException::withMessages(['status' => 'Unknown order status.']);
        }

        $this->authorize('changeStatus', [$this->order, $next]);

        $this->order = $updateStatus->execute($this->order, $next);
        unset($this->availableActions);

        $this->notice = "Order marked as {$next->label()}.";
        $this->dispatch('notify', message: $this->notice, variant: 'success');
    }

    #[Computed]
    public function isSeller(): bool
    {
        return (int) $this->order->listing->user_id === (int) auth()->id();
    }

    #[Computed]
    public function isBuyer(): bool
    {
        return (int) $this->order->buyer_id === (int) auth()->id();
    }

    /**
     * The status buttons this viewer may actually press right now: valid next steps for
     * the current status, filtered through OfferPolicy::changeStatus().
     *
     * @return list<OfferStatus>
     */
    #[Computed]
    public function availableActions(): array
    {
        return collect(OfferStatus::resolve($this->order->status)->allowedTransitions())
            ->filter(fn (OfferStatus $next) => Gate::allows('changeStatus', [$this->order, $next]))
            ->values()
            ->all();
    }
}
