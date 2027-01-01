<x-filament-panels::page>
    <div class="mb-4 rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900">
        <strong>Header &amp; Footer Builder:</strong> Choose from <strong>5 Header variations</strong> and <strong>5 Footer variations</strong>, customize background/text/accent colors, edit navigation &amp; footer links, and update copyright text — changes reflect live on the storefront immediately.
    </div>

    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" color="primary" size="lg" icon="heroicon-o-check-circle">
                Save Header &amp; Footer
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
