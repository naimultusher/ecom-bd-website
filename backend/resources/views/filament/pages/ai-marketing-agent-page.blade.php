<x-filament-panels::page>
    {{-- Section 1: API Keys & ON/OFF Settings --}}
    <form wire:submit="saveSettings" class="space-y-4 mb-8">
        {{ $this->form }}
        <div class="flex justify-end">
            <x-filament::button type="submit" color="primary" icon="heroicon-o-shield-check">
                Save Agent Settings &amp; API Keys
            </x-filament::button>
        </div>
    </form>

    {{-- Section 2: Bangla Message Generator & Campaign Launcher --}}
    <div class="rounded-xl border border-gray-200 bg-white p-6 space-y-5 mb-8">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
            <div>
                <h2 class="text-base font-extrabold text-gray-900">Compose &amp; Launch Autonomous Bangla Campaign</h2>
                <p class="text-xs text-gray-500">Tell your AI agent what the offer is — it writes personalized Bangla (বাংলা) messages for each customer and sends via SMS or WhatsApp.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Campaign Title</label>
                <input type="text" wire:model="campaignTitle" placeholder="e.g., Eid Flash Sale 25% OFF" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Sending Channel</label>
                <select wire:model="channel" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white">
                    <option value="sms">Bangladeshi SMS Gateway</option>
                    <option value="whatsapp">Meta WhatsApp Cloud API</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Target Audience</label>
                <select wire:model.live="audience" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white">
                    <option value="all">All Customers (Orders + Signed-Up Users)</option>
                    <option value="signed_up">Signed-Up Users Only</option>
                    <option value="repeat_buyers">Repeat Buyers (2+ Orders)</option>
                    <option value="abandoned">Abandoned / Incomplete Checkouts</option>
                    <option value="district">Specific District</option>
                </select>
            </div>
            @if($audience === 'district')
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Select District</label>
                    <select wire:model="districtId" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white">
                        <option value="">Choose District</option>
                        @foreach($this->districts as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Featured Product (Optional)</label>
                <select wire:model="productId" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white">
                    <option value="">No specific product</option>
                    @foreach($this->products as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} (৳{{ number_format((float) ($p->sale_price ?: $p->regular_price)) }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Sample Name (for Preview)</label>
                <input type="text" wire:model="sampleCustomerName" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" />
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-700 mb-1">Offer / Campaign Brief (AI writes the final Bangla message from this)</label>
                <textarea wire:model="campaignBrief" rows="3" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" placeholder="Describe the discount, coupon code, deadline, or new arrival..."></textarea>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-filament::button type="button" wire:click="generatePreview" color="gray" icon="heroicon-o-sparkles">
                Generate Bangla Preview
            </x-filament::button>
            <x-filament::button type="button" wire:click="launchCampaign" color="primary" icon="heroicon-o-paper-airplane">
                Launch AI Agent Campaign
            </x-filament::button>
        </div>

        @if($previewMessage)
            <div class="rounded-xl border border-orange-200 bg-orange-50 p-4 space-y-1.5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-orange-700">AI Generated Bangla Preview</p>
                <p class="text-base text-gray-900 leading-relaxed whitespace-pre-line">{{ $previewMessage }}</p>
                <p class="text-[11px] text-gray-600">{{ $previewMeta }}</p>
            </div>
        @endif
    </div>

    {{-- Section 3: Recent AI Campaigns --}}
    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <div class="px-5 py-3 border-b border-gray-200">
            <h3 class="text-sm font-bold text-gray-900">Recent AI Marketing Agent Campaigns</h3>
        </div>
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-2.5">Title</th>
                    <th class="px-4 py-2.5">Channel</th>
                    <th class="px-4 py-2.5">Audience</th>
                    <th class="px-4 py-2.5 text-center">Sent / Failed</th>
                    <th class="px-4 py-2.5">Status</th>
                    <th class="px-4 py-2.5">Created</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($this->recentAiCampaigns as $camp)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $camp->title }}</td>
                        <td class="px-4 py-3 text-xs uppercase font-bold">{{ str_replace('ai_', '', $camp->provider ?? 'sms') }}</td>
                        <td class="px-4 py-3 text-xs uppercase">{{ str_replace('_', ' ', $camp->audience) }}</td>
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
                        <td colspan="6" class="px-4 py-6 text-center text-gray-500 text-xs">No AI campaigns launched yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
