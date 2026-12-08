<?php

namespace App\Livewire\Forms;

use App\Enums\ListingCondition;
use App\Models\Listing;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Livewire form object shared by Listings/Create and Listings/Edit.
 * The status column is deliberately absent: it is driven by offers, never typed in by the seller.
 */
class ListingForm extends Form
{
    public string $title = '';

    public string $description = '';

    public string $price = '';

    public string $condition = '';

    public string $category_id = '';

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'condition' => ['required', Rule::enum(ListingCondition::class)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public function componentRules(): array
    {
        $rules = [];

        foreach ($this->rules() as $field => $fieldRules) {
            $rules['form.'.$field] = $fieldRules;
        }

        return $rules;
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'price.decimal' => 'The price can have at most 2 decimal places.',
            'category_id.required' => 'Please choose a category.',
            'category_id.exists' => 'That category does not exist.',
            'condition.required' => 'Please choose the item condition.',
        ];
    }

    /** @return array<string, string> */
    public function componentMessages(): array
    {
        $messages = [];

        foreach ($this->messages() as $field => $message) {
            $messages['form.'.$field] = $message;
        }

        return $messages;
    }

    /** Strip markup and stray whitespace; call before validate(). Blade escaping is the second layer. */
    public function sanitize(): void
    {
        $this->title = trim(strip_tags($this->title));
        $this->description = trim(strip_tags($this->description));
        $this->price = trim($this->price);
    }

    public function fillFrom(Listing $listing): void
    {
        $condition = $listing->condition;

        $this->title = $listing->title;
        $this->description = $listing->description;
        $this->price = number_format((float) $listing->price, 2, '.', '');
        $this->condition = $condition instanceof ListingCondition ? $condition->value : (string) $condition;
        $this->category_id = (string) $listing->category_id;
    }

    /** @return array{title: string, description: string, price: string, condition: string, category_id: int} */
    public function payload(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'price' => $this->price,
            'condition' => $this->condition,
            'category_id' => (int) $this->category_id,
        ];
    }
}
