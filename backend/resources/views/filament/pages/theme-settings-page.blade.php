<x-filament-panels::page>
    <div class="rounded-xl border border-gray-200 bg-white p-4 mb-5">
        <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Quick One-Click Color Presets</p>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="applyPreset('default_orange')" class="inline-flex items-center gap-2 rounded-full border border-gray-300 bg-white px-3.5 py-1.5 text-xs font-bold hover:border-orange-500">
                <span class="h-3.5 w-3.5 rounded-full" style="background:linear-gradient(90deg,#F97316,#7C3AED)"></span>
                Default Orange &amp; Purple
            </button>
            <button type="button" wire:click="applyPreset('emerald')" class="inline-flex items-center gap-2 rounded-full border border-gray-300 bg-white px-3.5 py-1.5 text-xs font-bold hover:border-emerald-500">
                <span class="h-3.5 w-3.5 rounded-full" style="background:linear-gradient(90deg,#10B981,#06B6D4)"></span>
                Emerald Tech
            </button>
            <button type="button" wire:click="applyPreset('royal_indigo')" class="inline-flex items-center gap-2 rounded-full border border-gray-300 bg-white px-3.5 py-1.5 text-xs font-bold hover:border-indigo-500">
                <span class="h-3.5 w-3.5 rounded-full" style="background:linear-gradient(90deg,#6366F1,#EC4899)"></span>
                Royal Indigo
            </button>
            <button type="button" wire:click="applyPreset('crimson')" class="inline-flex items-center gap-2 rounded-full border border-gray-300 bg-white px-3.5 py-1.5 text-xs font-bold hover:border-red-500">
                <span class="h-3.5 w-3.5 rounded-full" style="background:linear-gradient(90deg,#EF4444,#F59E0B)"></span>
                Crimson Deals
            </button>
            <button type="button" wire:click="applyPreset('ocean_blue')" class="inline-flex items-center gap-2 rounded-full border border-gray-300 bg-white px-3.5 py-1.5 text-xs font-bold hover:border-blue-500">
                <span class="h-3.5 w-3.5 rounded-full" style="background:linear-gradient(90deg,#2563EB,#06B6D4)"></span>
                Ocean Blue
            </button>
        </div>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" color="primary" size="lg" icon="heroicon-o-check-circle">
                Save Theme &amp; Branding
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
