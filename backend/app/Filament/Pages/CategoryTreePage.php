<?php

namespace App\Filament\Pages;

use App\Models\Category;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CategoryTreePage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-bars-3-bottom-left';
    protected static ?string $navigationGroup = 'Catalog & Inventory';
    protected static ?string $navigationLabel = 'Category Tree (Drag & Drop)';
    protected static ?string $title = 'Drag & Drop Category & Sub-Category Builder';
    protected static ?int $navigationSort = 2;
    protected static string $view = 'filament.pages.category-tree-page';

    public string $newName = '';
    public ?int $newParentId = null;

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_products'));
    }

    public function getParentsProperty(): Collection
    {
        return Category::with(['children' => fn ($q) => $q->withCount('products')->orderBy('sort_order')->with(['children' => fn ($sub) => $sub->withCount('products')->orderBy('sort_order')])])
            ->withCount('products')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get();
    }

    public function getAllCategoriesProperty(): Collection
    {
        return Category::orderBy('name')->get(['id', 'name', 'parent_id']);
    }

    protected function isDescendant(int $potentialParentId, int $categoryId): bool
    {
        $cursor = Category::find($potentialParentId);
        $guard = 0;
        while ($cursor && $guard < 20) {
            if ($cursor->id === $categoryId) {
                return true;
            }
            $cursor = $cursor->parent_id ? Category::find($cursor->parent_id) : null;
            $guard++;
        }

        return false;
    }

    public function makeChildOf(int $categoryId, ?int $newParentId): void
    {
        $category = Category::find($categoryId);
        if (! $category) {
            return;
        }

        if ($newParentId === $categoryId) {
            return;
        }

        if ($newParentId !== null && $this->isDescendant($newParentId, $categoryId)) {
            Notification::make()
                ->title('Cannot move a parent category inside its own sub-category!')
                ->danger()
                ->send();
            return;
        }

        $maxOrder = (int) Category::where('parent_id', $newParentId)->max('sort_order');
        $category->update([
            'parent_id' => $newParentId,
            'sort_order' => $maxOrder + 1,
        ]);

        $targetName = $newParentId ? (Category::find($newParentId)?->name ?? 'Parent') : 'Top-Level Parent';
        Notification::make()
            ->title("Moved '{$category->name}' under {$targetName}!")
            ->success()
            ->send();
    }

    public function createQuickCategory(): void
    {
        $name = trim($this->newName);
        if ($name === '') {
            Notification::make()->title('Please enter a category name.')->danger()->send();
            return;
        }

        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$i}";
            $i++;
        }

        $maxOrder = (int) Category::where('parent_id', $this->newParentId)->max('sort_order');

        Category::create([
            'name' => $name,
            'slug' => $slug,
            'parent_id' => $this->newParentId,
            'is_active' => true,
            'show_in_nav' => $this->newParentId === null,
            'is_featured' => false,
            'sort_order' => $maxOrder + 1,
        ]);

        $label = $this->newParentId ? 'Sub-category' : 'Parent category';
        $this->newName = '';
        $this->newParentId = null;

        Notification::make()->title("{$label} '{$name}' created!")->success()->send();
    }

    public function toggleHeaderNav(int $categoryId): void
    {
        $cat = Category::find($categoryId);
        if ($cat) {
            $cat->update(['show_in_nav' => ! $cat->show_in_nav]);
            Notification::make()
                ->title("'{$cat->name}' " . ($cat->show_in_nav ? 'added to' : 'removed from') . ' Header Bar.')
                ->info()
                ->send();
        }
    }
}
