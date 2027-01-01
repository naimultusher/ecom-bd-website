<?php

namespace App\Models\Traits;

use App\Models\SeoMeta;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait HasSeoMeta
{
    public function seoMeta(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    public function getEffectiveMetaTitleAttribute(): string
    {
        return $this->seoMeta?->meta_title
            ?? ($this->name ?? $this->title ?? config('app.name'));
    }

    public function getEffectiveMetaDescriptionAttribute(): string
    {
        $desc = $this->seoMeta?->meta_description
            ?? $this->short_description
            ?? $this->excerpt
            ?? $this->description
            ?? '';

        return str(strip_tags((string) $desc))->limit(160)->toString();
    }
}
