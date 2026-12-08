<?php

namespace App\Livewire\Admin;

use App\Actions\DeleteCategoryAction;
use App\Actions\SaveCategoryAction;
use App\Livewire\Forms\CategoryForm;
use App\Models\Category;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Manage Categories')]
class Categories extends Component
{
    use AuthorizesRequests;

    public CategoryForm $form;

    public function mount(): void
    {
        $this->authorize('manageCategories', User::class);
    }

    public function edit(int $categoryId): void
    {
        $this->authorize('manageCategories', User::class);

        $this->form->setCategory(Category::findOrFail($categoryId));
    }

    public function cancel(): void
    {
        $this->form->reset();
        $this->form->resetValidation();
    }

    public function save(SaveCategoryAction $action): void
    {
        $this->authorize('manageCategories', User::class);

        $data = $this->form->validate();
        $isEdit = $this->form->category !== null;

        $action->execute($data, $this->form->category);

        $this->form->reset();
        $this->dispatch('toast', type: 'success', message: $isEdit ? 'Category updated.' : 'Category created.');
    }

    public function deleteCategory(DeleteCategoryAction $action, int $categoryId): void
    {
        $this->authorize('manageCategories', User::class);

        try {
            $action->execute(Category::findOrFail($categoryId));
        } catch (DomainException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'Category deleted.');
    }

    public function render()
    {
        return view('livewire.admin.categories', [
            'categories' => Category::withCount('listings')->orderBy('name')->get(),
        ]);
    }
}
