<?php

namespace App\Http\Controllers;

use App\Actions\StoreReviewAction;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Offer;
use Illuminate\Http\RedirectResponse;

/** Slim orchestrator: validate (FormRequest) -> authorize (Policy) -> act (Action) -> respond. */
class StoreReviewController extends Controller
{
    public function __invoke(StoreReviewRequest $request, Offer $offer, StoreReviewAction $action): RedirectResponse
    {
        $action->execute($request->user(), $offer, $request->validated());

        return back()->with('status', 'Thanks! Your review has been submitted.');
    }
}
