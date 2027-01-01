<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SeoMeta extends Model
{
    protected $fillable = [
        'seoable_type',
        'seoable_id',
        'meta_title',
        'meta_description',
        'focus_keywords',
        'canonical_url',
        'is_indexable',
        'image_alt',
        'og_title',
        'og_description',
        'og_image',
        'schema_type',
        'custom_schema_jsonld',
    ];

    protected function casts(): array
    {
        return [
            'is_indexable' => 'boolean',
            'custom_schema_jsonld' => 'array',
        ];
    }

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }
}
