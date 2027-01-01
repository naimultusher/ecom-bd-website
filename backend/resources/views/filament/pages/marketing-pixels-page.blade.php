<x-filament-panels::page>
    <div class="mb-4 rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900">
        <strong>One-stop Marketing Pixel Hub:</strong> Configure Meta, Google Tag Manager, GA4, Google Ads, TikTok, Snapchat, Pinterest, and Microsoft Clarity below. API access tokens are encrypted with Laravel's <code>encrypted:array</code> cast and never exposed publicly — only active public pixel IDs are injected into the storefront.
    </div>

    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" color="primary" size="lg" icon="heroicon-o-check-circle">
                Save All Pixel Settings
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
