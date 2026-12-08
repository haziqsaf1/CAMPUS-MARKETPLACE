<?php

namespace App\Actions;

use App\Models\Category;
use DomainException;

/** Delete a category, but never one that still has listings. */
class DeleteCategoryAction
{
    public function execute(Category $category): void
    {
        if ($category->listings()->exists()) {
            throw new DomainException('This category still has listings. Move or delete them first.');
        }

        $category->delete();
    }
}
