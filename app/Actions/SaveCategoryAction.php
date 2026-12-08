<?php

namespace App\Actions;

use App\Models\Category;
use Illuminate\Support\Str;

/** Create or update a category (sanitised, unique slug). */
class SaveCategoryAction
{
    /**
     * @param  array{name: string, description?: string|null}  $data  already validated
     */
    public function execute(array $data, ?Category $category = null): Category
    {
        $name = trim(strip_tags($data['name']));
        $description = isset($data['description']) ? trim(strip_tags($data['description'])) : null;

        $category ??= new Category();

        $category->fill([
            'name' => $name,
            'slug' => $this->uniqueSlug($name, $category),
            'description' => $description === '' ? null : $description,
        ])->save();

        return $category;
    }

    private function uniqueSlug(string $name, Category $current): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;

        while (
            Category::where('slug', $slug)
                ->when($current->exists, fn ($q) => $q->whereKeyNot($current->getKey()))
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
