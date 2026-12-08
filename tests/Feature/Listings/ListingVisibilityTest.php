<?php

use App\Models\Listing;
use App\Models\User;

it('shows only available listings from non-suspended sellers', function () {
    $available = Listing::factory()->available()->create();
    Listing::factory()->reserved()->create();
    Listing::factory()->sold()->create();

    $suspendedSeller = User::factory()->create();
    Listing::factory()->for($suspendedSeller, 'user')->available()->create();
    $suspendedSeller->forceFill(['is_suspended' => true])->save();

    expect(Listing::visible()->pluck('id')->all())
        ->toEqualCanonicalizing([$available->id]);
});
