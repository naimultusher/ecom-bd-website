<?php

namespace App\Models;

use App\Models\Traits\HasSeoMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasSeoMeta;

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'icon',
        'image',
        'banner_image',
        'description',
        'seo_content',
        'faq_items',
        'is_featured',
        'show_in_nav',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'faq_items' => 'array',
            'is_featured' => 'boolean',
            'show_in_nav' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function assignedProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'category_product');
    }
}
