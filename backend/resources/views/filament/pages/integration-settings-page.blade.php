<x-filament-panels::page>
    <div class="mb-4 rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900">
        <strong>All integrations are 100% Admin-Controlled.</strong> Credentials are encrypted with Laravel's <code>encrypted:array</code> cast and never leaked to the storefront API. Toggle switches update <code>GET /api/store-config</code> immediately.
    </div>
    {{ $this->table }}
</x-filament-panels::page>
