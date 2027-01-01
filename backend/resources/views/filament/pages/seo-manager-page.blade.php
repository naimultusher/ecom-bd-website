<x-filament-panels::page>
    @php
        $siteUrl = rtrim($data['site_url'] ?? config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/');
        $apiBase = rtrim(url('/'), '/');
    @endphp

    {{-- Top Live Status Summary --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4 mb-5 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Live SEO File Status</p>
                <p class="text-sm text-gray-800 mt-1">
                    <strong>{{ $totalUrls }}</strong> URLs in sitemap
                    @if ($lastGeneratedAt)
                        <span class="text-gray-400 mx-1.5">•</span>
                        Last generated: <span class="font-medium">{{ \Illuminate\Support\Carbon::parse($lastGeneratedAt)->diffForHumans() }}</span>
                    @else
                        <span class="text-amber-600 font-medium ml-1">(Not generated yet — click Generate Sitemap Now)</span>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $siteUrl }}/sitemap.xml" target="_blank" rel="noreferrer"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:border-orange-500 hover:text-orange-600 transition">
                    Storefront sitemap.xml ↗
                </a>
                <a href="{{ $siteUrl }}/robots.txt" target="_blank" rel="noreferrer"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-bold text-gray-700 hover:border-orange-500 hover:text-orange-600 transition">
                    Storefront robots.txt ↗
                </a>
                <a href="{{ $apiBase }}/sitemap.xml" target="_blank" rel="noreferrer"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:border-orange-400 transition">
                    API sitemap.xml ↗
                </a>
                <a href="{{ $apiBase }}/robots.txt" target="_blank" rel="noreferrer"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:border-orange-400 transition">
                    API robots.txt ↗
                </a>
            </div>
        </div>

        @if (!empty($breakdown))
            <div class="flex flex-wrap gap-2 pt-2 border-t border-gray-100">
                @foreach ($breakdown as $section => $count)
                    @if ($count > 0)
                        <span class="inline-flex items-center gap-1 rounded-full bg-orange-50 border border-orange-200 px-3 py-1 text-xs font-semibold text-gray-800">
                            <span class="capitalize">{{ $section }}:</span>
                            <span class="text-orange-600 font-bold">{{ $count }}</span>
                        </span>
                    @endif
                @endforeach
            </div>
        @endif

        {{-- One-click Robots.txt presets --}}
        <div class="pt-3 border-t border-gray-100">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Quick Robots.txt Presets</p>
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="applyRobotsPreset('ecommerce')"
                        class="inline-flex items-center gap-1.5 rounded-full border border-gray-300 bg-white px-3.5 py-1.5 text-xs font-bold text-gray-800 hover:border-orange-500 hover:text-orange-600 transition">
                    Standard E-Commerce (Recommended)
                </button>
                <button type="button" wire:click="applyRobotsPreset('allow_all')"
                        class="inline-flex items-center gap-1.5 rounded-full border border-gray-300 bg-white px-3.5 py-1.5 text-xs font-bold text-gray-800 hover:border-emerald-500 hover:text-emerald-600 transition">
                    Allow All Crawlers
                </button>
                <button type="button" wire:click="applyRobotsPreset('block_all')"
                        class="inline-flex items-center gap-1.5 rounded-full border border-gray-300 bg-white px-3.5 py-1.5 text-xs font-bold text-gray-800 hover:border-red-500 hover:text-red-600 transition">
                    Staging / Block All Indexing
                </button>
            </div>
        </div>
    </div>

    {{-- Form --}}
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex flex-wrap items-center justify-end gap-3">
            <x-filament::button type="button" wire:click="generateNow" color="gray" size="lg" icon="heroicon-o-arrow-path">
                Generate Sitemap Now
            </x-filament::button>
            <x-filament::button type="submit" color="primary" size="lg" icon="heroicon-o-check-circle">
                Save SEO Settings &amp; Update Files
            </x-filament::button>
        </div>
    </form>

    {{-- Live XML Preview --}}
    @if ($xmlPreview)
        <details class="mt-6 rounded-xl border border-gray-200 bg-white overflow-hidden">
            <summary class="cursor-pointer select-none px-4 py-3 text-sm font-bold text-gray-800 bg-gray-50 hover:bg-gray-100 transition">
                Preview Generated sitemap.xml ({{ $totalUrls ?: substr_count($xmlPreview, '<url>') }} URLs)
            </summary>
            <pre class="p-4 text-xs font-mono bg-gray-950 text-green-300 overflow-x-auto max-h-96 leading-relaxed">{{ $xmlPreview }}</pre>
        </details>
    @endif
</x-filament-panels::page>
