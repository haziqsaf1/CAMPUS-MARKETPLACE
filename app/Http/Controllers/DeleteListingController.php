<?php

namespace App\Http\Controllers;

use App\Actions\DeleteListingAction;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DeleteListingController extends Controller
{
    public function __invoke(Listing $listing, DeleteListingAction $action): RedirectResponse
    {
        Gate::authorize('delete', $listing);

        $action->execute($listing);

        return to_route('dashboard')->with('status', 'Listing deleted.');
    }
}
