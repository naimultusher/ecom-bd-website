<x-filament-panels::page>
    @php
        $stats = $this->stats;
        $customers = $this->customers;
    @endphp

    {{-- Top KPI Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-5">
        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Total Customers</p>
            <p class="text-2xl font-extrabold text-gray-900 mt-1">{{ $stats['total'] }}</p>
            <p class="text-xs text-gray-500 mt-0.5">{{ $stats['with_phone'] }} reachable by SMS</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Signed-Up Accounts</p>
            <p class="text-2xl font-extrabold text-orange-600 mt-1">{{ $stats['registered'] }}</p>
            <p class="text-xs text-gray-500 mt-0.5">Registered on storefront</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Guest Buyers</p>
            <p class="text-2xl font-extrabold text-blue-600 mt-1">{{ $stats['guests'] }}</p>
            <p class="text-xs text-gray-500 mt-0.5">Ordered without account</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Customer Spend</p>
            <p class="text-2xl font-extrabold text-green-600 mt-1">৳{{ number_format($stats['total_revenue']) }}</p>
            <p class="text-xs text-gray-500 mt-0.5">Excludes cancelled/returned</p>
        </div>
    </div>

    {{-- Search, Filters & Bulk SMS Toolbar --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4 mb-5 flex flex-col md:flex-row gap-3 md:items-center md:justify-between">
        <div class="flex flex-wrap gap-2 flex-1">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search by name, phone (01...), email, or district..."
                class="w-full sm:w-72 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none"
            />
            <select
                wire:model.live="sourceFilter"
                class="rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white focus:border-orange-500 focus:outline-none"
            >
                <option value="all">All Customers</option>
                <option value="registered">Signed-Up Users</option>
                <option value="guest">Guest Buyers Only</option>
                <option value="both">Signed-Up + Ordered</option>
                <option value="repeat">Repeat Buyers (2+ Orders)</option>
                <option value="fake">Fake / High Risk Customers</option>
            </select>
        </div>

        <div class="flex flex-wrap gap-2 items-center">
            <button
                type="button"
                wire:click="selectAllFiltered"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
            >
                Select All ({{ $stats['with_phone'] }})
            </button>
            @if(count($selectedPhones) > 0)
                <button
                    type="button"
                    wire:click="clearSelection"
                    class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-500 hover:bg-gray-50"
                >
                    Clear ({{ count($selectedPhones) }})
                </button>
            @endif
            <x-filament::button
                wire:click="openBulkSms"
                color="primary"
                icon="heroicon-o-megaphone"
            >
                Send Offer SMS {{ count($selectedPhones) > 0 ? '(' . count($selectedPhones) . ')' : '' }}
            </x-filament::button>
        </div>
    </div>

    {{-- Customers Table --}}
    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3 w-10"></th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Phone</th>
                    <th class="px-4 py-3">Source</th>
                    <th class="px-4 py-3">District</th>
                    <th class="px-4 py-3 text-center">Orders</th>
                    <th class="px-4 py-3 text-right">Total Spent</th>
                    <th class="px-4 py-3 text-center">Fraud Risk</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($customers as $c)
                    <tr class="hover:bg-orange-50/40">
                        <td class="px-4 py-3">
                            @if($c['phone'])
                                <input
                                    type="checkbox"
                                    value="{{ $c['phone'] }}"
                                    wire:model.live="selectedPhones"
                                    class="rounded border-gray-300 text-orange-500 focus:ring-orange-500"
                                />
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-bold text-gray-900">{{ $c['name'] }}</p>
                            @if($c['email'])
                                <p class="text-xs text-gray-500">{{ $c['email'] }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono font-semibold text-gray-800">
                            {{ $c['phone'] ?: '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @if($c['source'] === 'both')
                                <span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-bold text-green-700">Signed-Up & Ordered</span>
                            @elseif($c['source'] === 'registered')
                                <span class="inline-flex rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-bold text-orange-700">Signed-Up</span>
                            @else
                                <span class="inline-flex rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-bold text-blue-700">Guest Buyer</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-700">{{ $c['district'] }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="font-bold">{{ $c['orders_count'] }}</span>
                            @if($c['orders_count'] > 0)
                                <span class="block text-[10px] text-gray-500">{{ $c['success_rate'] }}% ok</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-gray-900">
                            ৳{{ number_format($c['total_spent']) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            @if($c['fraud_is_fake'] || $c['fraud_risk'] === 'high')
                                <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">{{ $c['fraud_label'] }}</span>
                            @elseif($c['fraud_risk'] === 'medium')
                                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-700">{{ $c['fraud_label'] }}</span>
                            @elseif($c['fraud_risk'] === 'low')
                                <span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-[11px] font-bold text-green-700">{{ $c['fraud_label'] }}</span>
                            @else
                                <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-500">Unchecked</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            @if($c['is_blocked'])
                                <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-bold text-rose-700">Blocked</span>
                            @else
                                <span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-bold text-green-700">Active</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                            @if($c['phone'])
                                <button
                                    type="button"
                                    wire:click="checkCustomerFraud('{{ $c['phone'] }}')"
                                    class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-bold text-amber-800 hover:bg-amber-100"
                                >
                                    Fraud
                                </button>
                                <button
                                    type="button"
                                    wire:click="openSingleSms('{{ $c['phone'] }}', '{{ addslashes($c['name']) }}')"
                                    class="inline-flex items-center rounded-lg bg-orange-500 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-orange-600"
                                >
                                    SMS
                                </button>
                                <a
                                    href="tel:{{ $c['phone'] }}"
                                    class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                >
                                    Call
                                </a>
                                <a
                                    href="https://wa.me/88{{ $c['phone'] }}"
                                    target="_blank"
                                    class="inline-flex items-center rounded-lg bg-green-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-green-700"
                                >
                                    WA
                                </a>
                                <button
                                    type="button"
                                    wire:click="toggleBlock('{{ $c['phone'] }}')"
                                    class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                                >
                                    {{ $c['is_blocked'] ? 'Unblock' : 'Block' }}
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-10 text-center text-gray-500">
                            No customers found matching your filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- SMS Composer Modal --}}
    @if($showSmsModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-gray-900">
                        @if($singleTargetPhone)
                            Send SMS to {{ $singleTargetName }} ({{ $singleTargetPhone }})
                        @else
                            Send Offer SMS to {{ count($selectedPhones) }} Customers
                        @endif
                    </h3>
                    <button type="button" wire:click="$set('showSmsModal', false)" class="text-gray-400 hover:text-gray-700 text-xl font-bold">&times;</button>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase text-gray-500 mb-1.5">Quick Templates</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($this->templates as $tpl)
                            <button
                                type="button"
                                wire:click="applyTemplate('{{ addslashes($tpl->body) }}')"
                                class="rounded-full border border-orange-200 bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 hover:bg-orange-100"
                            >
                                {{ $tpl->name }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Offer / Promotional Message</label>
                    <textarea
                        wire:model="smsMessage"
                        rows="4"
                        placeholder="Eid Special! Up to 30% OFF on smartphones & earbuds at TechHaat BD. Order now: techhaatbd.com"
                        class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none"
                    ></textarea>
                    <p class="text-[11px] text-gray-500 mt-1">
                        Tip: Use <code>{customer_name}</code> on single SMS. Make sure an SMS gateway is enabled in <strong>Integration Hub</strong> and run <code>php artisan queue:work</code> for bulk blasts.
                    </p>
                </div>

                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        wire:click="$set('showSmsModal', false)"
                        class="rounded-xl border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Cancel
                    </button>
                    <x-filament::button wire:click="sendSmsNow" color="primary" icon="heroicon-o-paper-airplane">
                        {{ $singleTargetPhone ? 'Send SMS Now' : 'Queue Bulk SMS' }}
                    </x-filament::button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
