@php
    $selected = $getState() ?: 'classic_dark';
    $bg = $this->data['header_bg'] ?? '#0B0B0B';
    $text = $this->data['header_text'] ?? '#FFFFFF';
    $accent = $this->data['header_accent'] ?? '#F97316';
    $subBg = $this->data['subnav_bg'] ?? '#FFFFFF';
    $subText = $this->data['subnav_text'] ?? '#1F2937';

    $variants = [
        'classic_dark' => [
            'title' => '1. Classic Split',
            'desc' => 'Logo left, pill search center, nav links & icons right + category bar.',
        ],
        'centered_logo' => [
            'title' => '2. Centered Logo Boutique',
            'desc' => 'Links left, centered logo, icons right + centered search strip below.',
        ],
        'minimal_clean' => [
            'title' => '3. Minimal Single-Row',
            'desc' => 'Sleek compact single bar with inline links, small search & icons.',
        ],
        'announcement_split' => [
            'title' => '4. Announcement + Split Bar',
            'desc' => 'Gradient promo strip on top + bold search header & category bar.',
        ],
        'mega_search' => [
            'title' => '5. Marketplace Search-First',
            'desc' => 'Categories pill button + extra-wide search bar + helpline pill.',
        ],
    ];
@endphp

<div>
    <p class="text-xs font-semibold text-gray-500 mb-3">Click any header design preview below to select it (colors reflect your pickers below):</p>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($variants as $key => $meta)
            @php $isActive = $selected === $key; @endphp
            <button
                type="button"
                wire:click="$set('data.header_variant', '{{ $key }}')"
                class="text-left rounded-xl overflow-hidden transition-all border-2 bg-white {{ $isActive ? 'border-orange-500 ring-2 ring-orange-200' : 'border-gray-200 hover:border-orange-300' }}"
            >
                {{-- Visual Mini Preview --}}
                <div class="p-3 bg-gray-100 border-b border-gray-200">
                    <div class="rounded-lg overflow-hidden shadow-sm border border-black/10">
                        @if($key === 'announcement_split')
                            <div style="background: linear-gradient(90deg, {{ $accent }}, #7C3AED); color: #fff; font-size: 7px; font-weight: 700; text-align: center; padding: 3px 6px;">
                                Free delivery inside Dhaka above ৳5,000! • EMI Available
                            </div>
                        @endif

                        @if($key === 'classic_dark' || $key === 'announcement_split')
                            <div style="background: {{ $bg }}; color: {{ $text }}; padding: 8px 10px; display: flex; align-items: center; gap: 8px;">
                                <span style="font-weight: 800; font-size: 10px; white-space: nowrap;">LOGO</span>
                                <div style="flex: 1; background: #fff; border-radius: 99px; height: 14px; display: flex; align-items: center; justify-content: flex-end; padding: 0 2px;">
                                    <span style="width: 11px; height: 11px; border-radius: 99px; background: {{ $accent }}; display: inline-block;"></span>
                                </div>
                                <div style="display: flex; gap: 4px; font-size: 7px; opacity: 0.85; white-space: nowrap;">
                                    <span>Blog</span><span>Offers</span>
                                    <span style="background: linear-gradient(90deg, {{ $accent }}, #7C3AED); padding: 1px 4px; border-radius: 99px; color:#fff;">Track</span>
                                </div>
                                <div style="display: flex; gap: 3px;">
                                    <span style="width:7px;height:7px;border-radius:99px;border:1px solid {{ $text }};display:inline-block;"></span>
                                    <span style="width:7px;height:7px;border-radius:99px;background:{{ $accent }};display:inline-block;"></span>
                                </div>
                            </div>
                            <div style="background: {{ $subBg }}; color: {{ $subText }}; padding: 4px 10px; font-size: 7px; display: flex; gap: 8px; border-top: 1px solid #e5e7eb;">
                                <strong>All</strong><span>Phones</span><span>Laptops</span><span>Earbuds</span><span>Watches</span>
                            </div>
                        @elseif($key === 'centered_logo')
                            <div style="background: {{ $bg }}; color: {{ $text }}; padding: 7px 10px;">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                                    <div style="display: flex; gap: 5px; font-size: 7px; opacity: 0.85;"><span>Blog</span><span>Offers</span><span>Track</span></div>
                                    <span style="font-weight: 800; font-size: 11px;">LOGO</span>
                                    <div style="display: flex; gap: 3px;">
                                        <span style="width:7px;height:7px;border-radius:99px;border:1px solid {{ $text }};display:inline-block;"></span>
                                        <span style="width:7px;height:7px;border-radius:99px;background:{{ $accent }};display:inline-block;"></span>
                                    </div>
                                </div>
                                <div style="width: 72%; margin: 0 auto; background: #fff; border-radius: 99px; height: 13px; display: flex; align-items: center; justify-content: flex-end; padding: 0 2px;">
                                    <span style="width: 10px; height: 10px; border-radius: 99px; background: {{ $accent }}; display: inline-block;"></span>
                                </div>
                            </div>
                            <div style="background: {{ $subBg }}; color: {{ $subText }}; padding: 4px 10px; font-size: 7px; display: flex; justify-content: center; gap: 8px; border-top: 1px solid #e5e7eb;">
                                <strong>All</strong><span>Phones</span><span>Laptops</span><span>Earbuds</span>
                            </div>
                        @elseif($key === 'minimal_clean')
                            <div style="background: {{ $bg }}; color: {{ $text }}; padding: 10px 10px; display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="font-weight: 800; font-size: 10px;">LOGO</span>
                                    <span style="font-size: 7px; opacity: 0.8;">Blog</span>
                                    <span style="font-size: 7px; opacity: 0.8;">Offers</span>
                                    <span style="font-size: 7px; opacity: 0.8;">Track</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 5px;">
                                    <div style="width: 68px; background: #fff; border-radius: 99px; height: 12px; display: flex; align-items: center; justify-content: flex-end; padding: 0 2px;">
                                        <span style="width: 9px; height: 9px; border-radius: 99px; background: {{ $accent }}; display: inline-block;"></span>
                                    </div>
                                    <span style="width:7px;height:7px;border-radius:99px;background:{{ $accent }};display:inline-block;"></span>
                                </div>
                            </div>
                            <div style="padding: 4px 10px; font-size: 7px; color: #9ca3af; background: #f9fafb; text-align: center;">
                                (No category sub-navbar — ultra clean)
                            </div>
                        @else
                            {{-- mega_search --}}
                            <div style="background: {{ $bg }}; color: {{ $text }}; padding: 8px 10px; display: flex; align-items: center; gap: 6px;">
                                <span style="font-weight: 800; font-size: 10px;">LOGO</span>
                                <span style="background: {{ $accent }}; color: #fff; font-size: 6.5px; font-weight: 700; padding: 3px 6px; border-radius: 99px; white-space: nowrap;">☰ Categories</span>
                                <div style="flex: 1; background: #fff; border-radius: 99px; height: 15px; display: flex; align-items: center; justify-content: flex-end; padding: 0 2px;">
                                    <span style="width: 12px; height: 12px; border-radius: 99px; background: {{ $accent }}; display: inline-block;"></span>
                                </div>
                                <span style="background: rgba(255,255,255,0.14); font-size: 6.5px; padding: 2px 5px; border-radius: 99px; white-space: nowrap;">☎ Hotline</span>
                                <span style="width:7px;height:7px;border-radius:99px;background:{{ $accent }};display:inline-block;"></span>
                            </div>
                            <div style="background: {{ $subBg }}; color: {{ $subText }}; padding: 4px 10px; font-size: 7px; display: flex; gap: 8px; border-top: 1px solid #e5e7eb;">
                                <strong>All</strong><span>Phones</span><span>Laptops</span><span>Gaming</span><span>Audio</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Label & Selected Badge --}}
                <div class="p-3 flex items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-bold text-gray-900">{{ $meta['title'] }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $meta['desc'] }}</p>
                    </div>
                    @if($isActive)
                        <span class="shrink-0 rounded-full bg-orange-500 px-2.5 py-0.5 text-[10px] font-extrabold text-white">
                            SELECTED
                        </span>
                    @else
                        <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-0.5 text-[10px] font-semibold text-gray-500">
                            Select
                        </span>
                    @endif
                </div>
            </button>
        @endforeach
    </div>
</div>
