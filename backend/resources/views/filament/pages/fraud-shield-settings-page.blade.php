<x-filament-panels::page>
    <div class="rounded-xl border border-gray-200 bg-white p-5 mb-6">
        <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Instant Phone Fraud Check Tester</p>
        <form wire:submit="runTestCheck" class="flex flex-col sm:flex-row gap-2">
            <input
                type="text"
                wire:model="testPhone"
                placeholder="Enter BD phone (01XXXXXXXXX)"
                class="flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none"
            />
            <x-filament::button type="submit" color="primary" icon="heroicon-o-magnifying-glass">
                Check Phone Risk
            </x-filament::button>
        </form>

        @if($testResult)
            <div class="mt-4 rounded-xl border p-4 text-sm {{ $testResult['is_fake'] ? 'border-rose-300 bg-rose-50 text-rose-900' : 'border-green-300 bg-green-50 text-green-900' }}">
                <strong>{{ $testResult['phone'] }}</strong> —
                Provider: <strong>{{ strtoupper($testResult['provider']) }}</strong> •
                Total: <strong>{{ $testResult['total_parcels'] }}</strong> •
                Delivered: <strong>{{ $testResult['success_parcels'] }}</strong> •
                Cancelled: <strong>{{ $testResult['cancel_parcels'] }}</strong> •
                Success Rate: <strong>{{ $testResult['success_rate'] }}%</strong> •
                Status: <strong>{{ $testResult['is_fake'] ? 'FAKE / HIGH RISK' : strtoupper($testResult['risk_level']) }}</strong>
            </div>
        @endif
    </div>

    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}
        <div class="flex justify-end">
            <x-filament::button type="submit" color="primary" size="lg" icon="heroicon-o-shield-check">
                Save All Fraud API Settings
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
