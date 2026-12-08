<?php

namespace App\Http\Requests;

class StoreOfferRequest
{
    /** @return array<string, array<int, string>> */
    public static function offerRules(): array
    {
        return [
            'offered_price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public static function offerMessages(): array
    {
        return [
            'offered_price.required' => 'Please enter your offer.',
            'offered_price.decimal' => 'The offer can have at most 2 decimal places.',
            'offered_price.min' => 'The offer must be greater than zero.',
            'note.max' => 'The note may not be greater than 1000 characters.',
        ];
    }
}
