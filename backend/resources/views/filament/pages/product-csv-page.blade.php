<x-filament-panels::page>
    @php
        $stats = $this->getStats();
    @endphp

    {{-- Stats Strip --}}
    <div class="grid grid-cols-2 md:grid-cols-6 gap-3 mb-5">
        <div class="rounded-xl border border-gray-200 bg-white p-3.5">
            <p class="text-[11px] font-bold uppercase text-gray-500">Products</p>
            <p class="text-2xl font-extrabold text-gray-900 mt-1">{{ $stats['total_products'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-3.5">
            <p class="text-[11px] font-bold uppercase text-gray-500">Active</p>
            <p class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $stats['active_products'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-3.5">
            <p class="text-[11px] font-bold uppercase text-gray-500">With Variants</p>
            <p class="text-2xl font-extrabold text-blue-600 mt-1">{{ $stats['with_variants'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-3.5">
            <p class="text-[11px] font-bold uppercase text-gray-500">EMI Enabled</p>
            <p class="text-2xl font-extrabold text-orange-500 mt-1">{{ $stats['emi_products'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-3.5">
            <p class="text-[11px] font-bold uppercase text-gray-500">Attributes</p>
            <p class="text-2xl font-extrabold text-purple-600 mt-1">{{ $stats['total_attributes'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-3.5">
            <p class="text-[11px] font-bold uppercase text-gray-500">Categories</p>
            <p class="text-2xl font-extrabold text-gray-800 mt-1">{{ $stats['total_categories'] }}</p>
        </div>
    </div>

    {{-- Export & Template Card --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 mb-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-base font-extrabold text-gray-900">Export Products &amp; Sample CSV Template</h2>
                <p class="text-xs text-gray-500 mt-1">
                    UTF-8 CSV (Excel-safe for Bangla &amp; ৳ symbol) with all product fields, categories/sub-categories, images, specs, variations (JSON), SEO meta, and dynamic <code>attr:*</code> columns.
                </p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <a href="{{ route('admin.products.csv.export', ['scope' => 'all']) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 text-xs font-bold transition">
                    ↓ Export All Products CSV
                </a>
                <a href="{{ route('admin.products.csv.export', ['scope' => 'active']) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white hover:border-orange-500 text-gray-800 px-3.5 py-2 text-xs font-bold transition">
                    Export Active Only
                </a>
                <a href="{{ route('admin.products.csv.export', ['scope' => 'emi']) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white hover:border-orange-500 text-gray-800 px-3.5 py-2 text-xs font-bold transition">
                    Export EMI Only
                </a>
                <a href="{{ route('admin.products.csv.template') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-gray-900 hover:bg-gray-800 text-white px-3.5 py-2 text-xs font-bold transition">
                    Download Sample CSV
                </a>
            </div>
        </div>
    </div>

    {{-- Import Form --}}
    <form wire:submit="import" class="space-y-5">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" color="primary" size="lg" icon="heroicon-o-arrow-up-tray">
                Import Products from CSV
            </x-filament::button>
        </div>
    </form>

    {{-- Import Result Summary --}}
    @if ($importSummary)
        <div class="mt-6 rounded-xl border {{ empty($importSummary['errors']) ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50' }} p-5 space-y-3">
            <h3 class="text-sm font-extrabold text-gray-900">Import Report</h3>
            <div class="flex flex-wrap gap-3 text-xs font-bold">
                <span class="rounded-full bg-white border border-gray-200 px-3 py-1">Rows Processed: {{ $importSummary['total_rows'] }}</span>
                <span class="rounded-full bg-emerald-100 text-emerald-800 px-3 py-1">Created: {{ $importSummary['created'] }}</span>
                <span class="rounded-full bg-blue-100 text-blue-800 px-3 py-1">Updated: {{ $importSummary['updated'] }}</span>
                <span class="rounded-full bg-gray-200 text-gray-800 px-3 py-1">Skipped: {{ $importSummary['skipped'] }}</span>
            </div>
            @if (!empty($importSummary['errors']))
                <div class="rounded-lg bg-white border border-red-200 p-3 max-h-60 overflow-y-auto">
                    <p class="text-xs font-bold text-red-700 mb-2">Row Errors ({{ count($importSummary['errors']) }}):</p>
                    <ul class="space-y-1 text-xs text-red-700 list-disc pl-4">
                        @foreach ($importSummary['errors'] as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    {{-- Column Reference --}}
    <details class="mt-6 rounded-xl border border-gray-200 bg-white overflow-hidden">
        <summary class="cursor-pointer select-none px-4 py-3 text-sm font-bold text-gray-800 bg-gray-50 hover:bg-gray-100 transition">
            All CSV Columns Reference ({{ count($stats['headers']) }} columns incl. dynamic attributes)
        </summary>
        <div class="p-4 space-y-3 text-xs text-gray-700">
            <div class="flex flex-wrap gap-1.5">
                @foreach ($stats['headers'] as $col)
                    <code class="px-2 py-0.5 rounded {{ str_starts_with($col, 'attr:') ? 'bg-purple-50 text-purple-700 border border-purple-200' : (str_starts_with($col, 'seo_') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-gray-100 text-gray-800 border border-gray-200') }}">
                        {{ $col }}
                    </code>
                @endforeach
            </div>
            <ul class="list-disc pl-5 space-y-1 text-gray-600">
                <li><strong>category</strong>: Use <code>Parent &gt; Sub-Category</code> to assign or auto-create sub-categories.</li>
                <li><strong>additional_categories</strong> &amp; <strong>gallery_images</strong>: Separate multiple items with <code>|</code>. Gallery images optionally accept <code>path::alt text</code>.</li>
                <li><strong>attr:*</strong>: Dynamic columns for every Product Attribute (pipe <code>|</code> or comma <code>,</code> separated values). Adding a new <code>attr:size</code> column in your CSV auto-creates the attribute!</li>
                <li><strong>specifications</strong>: JSON object or <code>Key: Value | Key2: Value2</code>.</li>
                <li><strong>variants</strong>: JSON array with <code>sku</code>, <code>title</code>, <code>regular_price</code>, <code>sale_price</code>, <code>stock_quantity</code>, <code>weight_kg</code>, <code>image</code>, <code>attributes</code>, and <code>is_active</code>.</li>
            </ul>
        </div>
    </details>
</x-filament-panels::page>
