<?php

use App\Livewire\Admin\Categories;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Livewire\Livewire;

it('lets an admin create a category with a generated slug', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    Livewire::actingAs($admin)
        ->test(Categories::class)
        ->set('form.name', 'Used Textbooks')
        ->set('form.description', 'Books for sale')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('toast', type: 'success');

    $this->assertDatabaseHas('categories', ['name' => 'Used Textbooks', 'slug' => 'used-textbooks']);
});

it('strips HTML tags from category input (XSS sanitisation)', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    Livewire::actingAs($admin)
        ->test(Categories::class)
        ->set('form.name', '<b>Gadgets</b>')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('categories', ['name' => 'Gadgets']);
    $this->assertDatabaseMissing('categories', ['name' => '<b>Gadgets</b>']);
});

it('validates category name rules', function (string $name, string $rule) {
    $admin = User::factory()->create(['role' => 'admin']);

    Livewire::actingAs($admin)
        ->test(Categories::class)
        ->set('form.name', $name)
        ->call('save')
        ->assertHasErrors(['form.name' => $rule]);
})->with([
    'empty' => ['', 'required'],
    'too short' => ['a', 'min'],
    'too long' => [str_repeat('x', 61), 'max'],
]);

it('rejects duplicate category names', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Category::factory()->create(['name' => 'Furniture', 'slug' => 'furniture']);

    Livewire::actingAs($admin)
        ->test(Categories::class)
        ->set('form.name', 'Furniture')
        ->call('save')
        ->assertHasErrors(['form.name' => 'unique']);
});

it('lets an admin edit a category without tripping the unique rule on itself', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Category::factory()->create(['name' => 'Furniture', 'slug' => 'furniture']);

    Livewire::actingAs($admin)
        ->test(Categories::class)
        ->call('edit', $category->id)
        ->assertSet('form.name', 'Furniture')
        ->set('form.description', 'Desks and chairs')
        ->call('save')
        ->assertHasNoErrors();

    expect($category->refresh()->description)->toBe('Desks and chairs');
});

it('deletes an empty category', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Category::factory()->create();

    Livewire::actingAs($admin)
        ->test(Categories::class)
        ->call('deleteCategory', $category->id)
        ->assertDispatched('toast', type: 'success');

    $this->assertModelMissing($category);
});

it('refuses to delete a category that still has listings', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Category::factory()->create();
    Listing::factory()->create(['category_id' => $category->id]);

    Livewire::actingAs($admin)
        ->test(Categories::class)
        ->call('deleteCategory', $category->id)
        ->assertDispatched('toast', type: 'error');

    $this->assertModelExists($category);
});

it('forbids students from managing categories', function () {
    $student = User::factory()->create(['role' => 'student']);

    Livewire::actingAs($student)
        ->test(Categories::class)
        ->assertForbidden();
});
