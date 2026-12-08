<?php

use App\Actions\CreateListingAction;
use App\Actions\UpdateListingAction;
use App\Livewire\Forms\ListingForm;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->seller = User::factory()->create(['role' => 'student']);
    $this->category = Category::factory()->create(['name' => 'Textbooks', 'slug' => 'textbooks']);
});

it('creates a listing owned by the seller with sanitized fields', function () {
    $action = new CreateListingAction;

    $listing = $action->execute($this->seller, [
        'category_id' => $this->category->id,
        'title' => '  <b>SPG 0553</b> Workbook<script>alert(1)</script>  ',
        'description' => '<p>Clean notes</p><script>evil()</script>',
        'price' => 35.50,
        'condition' => 'good',
    ]);

    expect($listing)->toBeInstanceOf(Listing::class)
        ->and((int) $listing->user_id)->toBe($this->seller->id)
        ->and((int) $listing->category_id)->toBe($this->category->id)
        ->and($listing->title)->toBe('SPG 0553 Workbookalert(1)')
        ->and($listing->description)->toBe('Clean notesevil()')
        ->and((float) $listing->price)->toBe(35.50)
        ->and($listing->condition)->toBe('good')
        ->and($listing->status)->toBe('available');
});

it('updates editable listing fields without modifying ownership or status', function () {
    $otherUser = User::factory()->create();
    $newCategory = Category::factory()->create(['name' => 'Electronics', 'slug' => 'electronics']);

    $listing = Listing::factory()
        ->for($this->seller, 'user')
        ->for($this->category, 'category')
        ->create([
            'title' => 'Original Title',
            'description' => 'Original Description',
            'price' => 20.00,
            'condition' => 'fair',
            'status' => 'reserved',
        ]);

    $action = new UpdateListingAction;

    $updated = $action->execute($listing, [
        'category_id' => $newCategory->id,
        'title' => '<i>Updated</i> Calculator',
        'description' => 'Updated description without HTML',
        'price' => 45.00,
        'condition' => 'like_new',
        'user_id' => $otherUser->id,
        'status' => 'available',
    ]);

    expect((int) $updated->user_id)->toBe($this->seller->id)
        ->and((int) $updated->category_id)->toBe($newCategory->id)
        ->and($updated->title)->toBe('Updated Calculator')
        ->and((float) $updated->price)->toBe(45.00)
        ->and($updated->condition)->toBe('like_new')
        ->and($updated->status)->toBe('reserved');
});

it('validates listing fields via ListingForm rules', function () {
    $component = new class extends Component {};
    $form = new ListingForm($component, 'form');

    $valid = Validator::make([
        'title' => 'Arduino Starter Kit',
        'description' => 'Complete with breadboard and sensors.',
        'price' => '55.00',
        'condition' => 'like_new',
        'category_id' => $this->category->id,
    ], collect($form->componentRules())->mapWithKeys(
        fn (array $rules, string $field) => [str_replace('form.', '', $field) => $rules]
    )->all());

    expect($valid->passes())->toBeTrue();

    $invalid = Validator::make([
        'title' => '',
        'description' => '',
        'price' => '-10.999',
        'condition' => 'broken',
        'category_id' => 999999,
    ], collect($form->componentRules())->mapWithKeys(
        fn (array $rules, string $field) => [str_replace('form.', '', $field) => $rules]
    )->all());

    expect($invalid->fails())->toBeTrue()
        ->and($invalid->errors()->keys())->toContain('title', 'description', 'price', 'condition', 'category_id');
});

