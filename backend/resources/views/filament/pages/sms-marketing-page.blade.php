<x-filament-panels::page>
    <form wire:submit="dispatchCampaign" class="space-y-4">
        {{ $this->form }}
        <x-filament::button type="submit" color="primary" icon="heroicon-o-paper-airplane">
            Queue Bulk SMS Campaign
        </x-filament::button>
    </form>

    <div class="mt-8 rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <div class="px-5 py-3 border-b border-gray-200">
            <h3 class="text-sm font-bold text-gray-900">Recent SMS Campaigns</h3>
        </div>
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-2.5">Title</th>
                    <th class="px-4 py-2.5">Audience</th>
                    <th class="px-4 py-2.5 text-center">Recipients</th>
                    <th class="px-4 py-2.5 text-center">Sent / Failed</th>
                    <th class="px-4 py-2.5">Status</th>
                    <th class="px-4 py-2.5">Created</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($this->recentCampaigns as $camp)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $camp->title }}</td>
                        <td class="px-4 py-3 uppercase text-xs">{{ str_replace('_', ' ', $camp->audience) }}</td>
                        <td class="px-4 py-3 text-center">{{ $camp->total_recipients }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="text-green-600 font-bold">{{ $camp->sent_count }}</span> /
                            <span class="text-rose-600 font-bold">{{ $camp->failed_count }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase
                                {{ $camp->status === 'completed' ? 'bg-green-100 text-green-700' : ($camp->status === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $camp->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $camp->created_at?->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-500 text-xs">No SMS campaigns yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
