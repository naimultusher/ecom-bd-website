<?php

namespace App\Models;

use App\Enums\PageFooterGroup;
use App\Models\Traits\HasSeoMeta;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasSeoMeta;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'template',
        'footer_group',
        'extra_data',
        'is_system',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'footer_group' => PageFooterGroup::class,
            'extra_data' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }
}
