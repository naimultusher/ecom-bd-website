@php
    $selected = $getState() ?: 'rich_4col';
    $bg = $this->data['footer_bg'] ?? '#0B0B0B';
    $text = $this->data['footer_text'] ?? '#D1D5DB';
    $heading = $this->data['footer_heading'] ?? '#FFFFFF';
    $accent = $this->data['footer_accent'] ?? '#F97316';

    $variants = [
        'rich_4col' => [
            'title' => '1. Rich 4-Column Store',
            'desc' => 'Brand & contact, link columns, WhatsApp/outlets + SEO category strip.',
        ],
        'minimal_centered' => [
            'title' => '2. Minimal Centered',
            'desc' => 'Centered logo, single horizontal links row, WhatsApp & hotline pills.',
        ],
        'newsletter_split' => [
            'title' => '3. Split Brand Card + Grid',
            'desc' => 'Highlighted brand/contact card on left + multi-column links on right.',
        ],
        'dark_compact' => [
            'title' => '4. Compact 3-Column Grid',
            'desc' => 'Tight modern 3-column layout with crisp bottom copyright bar.',
        ],
        'boxed_cards' => [
            'title' => '5. Elevated Card Columns',
            'desc' => 'Distinct rounded dark card boxes for Brand, Links, Policy & Support.',
        ],
    ];
@endphp

<div>
    <p class="text-xs font-semibold text-gray-500 mb-3">Click any footer design preview below to select it (colors reflect your pickers below):</p>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($variants as $key => $meta)
            @php $isActive = $selected === $key; @endphp
            <button
                type="button"
                wire:click="$set('data.footer_variant', '{{ $key }}')"
                class="text-left rounded-xl overflow-hidden transition-all border-2 bg-white {{ $isActive ? 'border-orange-500 ring-2 ring-orange-200' : 'border-gray-200 hover:border-orange-300' }}"
            >
                {{-- Visual Mini Preview --}}
                <div class="p-3 bg-gray-100 border-b border-gray-200">
                    <div class="rounded-lg overflow-hidden shadow-sm border border-black/10 p-3" style="background: {{ $bg }}; color: {{ $text }}; font-size: 7px;">
                        @if($key === 'rich_4col')
                            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.12);">
                                <div><strong style="color:{{ $heading }};font-size:9px;">LOGO</strong><div style="opacity:.7;margin-top:3px;">Helpline<br>Email<br>Dhaka</div></div>
                                <div><strong style="color:{{ $heading }};">ABOUT US</strong><div style="opacity:.75;margin-top:3px;">About<br>Careers<br>FAQs</div></div>
                                <div><strong style="color:{{ $heading }};">POLICY</strong><div style="opacity:.75;margin-top:3px;">Privacy<br>Warranty<br>Return</div></div>
                                <div><strong style="color:{{ $heading }};">SUPPORT</strong><div style="margin-top:4px;background:#16A34A;color:#fff;padding:2px 5px;border-radius:4px;width:fit-content;">WhatsApp</div><div style="opacity:.7;margin-top:3px;">FB YT IG</div></div>
                            </div>
                            <div style="padding: 4px 0; border-bottom: 1px solid rgba(255,255,255,0.1); opacity:.6;">Popular: Phones • Laptops • Earbuds • Watches</div>
                        @elseif($key === 'minimal_centered')
                            <div style="text-align: center; padding: 8px 4px; border-bottom: 1px solid rgba(255,255,255,0.12);">
                                <strong style="color:{{ $heading }};font-size:10px;">LOGO</strong>
                                <div style="display:flex;justify-content:center;gap:7px;margin:6px 0;opacity:.85;"><span>About</span><span>Policy</span><span>Blog</span><span>Track</span><span>Contact</span></div>
                                <div style="display:flex;justify-content:center;gap:5px;">
                                    <span style="background:#16A34A;color:#fff;padding:2px 7px;border-radius:99px;">WhatsApp</span>
                                    <span style="border:1px solid {{ $accent }};color:{{ $heading }};padding:2px 7px;border-radius:99px;">☎ Hotline</span>
                                </div>
                            </div>
                        @elseif($key === 'newsletter_split')
                            <div style="display: grid; grid-template-columns: 1.2fr 2fr; gap: 10px; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.12);">
                                <div style="background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.12);border-radius:6px;padding:7px;">
                                    <strong style="color:{{ $heading }};font-size:9px;">LOGO</strong>
                                    <div style="opacity:.7;margin-top:3px;">Helpline &amp; Address</div>
                                    <div style="margin-top:4px;background:#16A34A;color:#fff;padding:2px 5px;border-radius:4px;width:fit-content;">WhatsApp</div>
                                </div>
                                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;padding-top:4px;">
                                    <div><strong style="color:{{ $heading }};">ABOUT</strong><div style="opacity:.75;margin-top:3px;">About<br>Blog<br>FAQ</div></div>
                                    <div><strong style="color:{{ $heading }};">POLICY</strong><div style="opacity:.75;margin-top:3px;">Privacy<br>Return<br>EMI</div></div>
                                    <div><strong style="color:{{ $heading }};">HELP</strong><div style="opacity:.75;margin-top:3px;">Track<br>Contact</div></div>
                                </div>
                            </div>
                        @elseif($key === 'dark_compact')
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.12);">
                                <div><strong style="color:{{ $heading }};font-size:9px;">LOGO</strong><div style="opacity:.7;margin-top:3px;">Compact info &amp; helpline</div></div>
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px;">
                                    <div><strong style="color:{{ $heading }};">ABOUT</strong><div style="opacity:.75;margin-top:2px;">About<br>Blog</div></div>
                                    <div><strong style="color:{{ $heading }};">POLICY</strong><div style="opacity:.75;margin-top:2px;">Privacy<br>Return</div></div>
                                </div>
                                <div><div style="background:#16A34A;color:#fff;padding:2px 5px;border-radius:4px;width:fit-content;">WhatsApp</div><div style="opacity:.7;margin-top:3px;">Showrooms</div></div>
                            </div>
                        @else
                            {{-- boxed_cards --}}
                            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 5px; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.12);">
                                <div style="background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.12);border-radius:6px;padding:6px;"><strong style="color:{{ $heading }};font-size:8px;">LOGO</strong><div style="opacity:.7;margin-top:2px;">Contact</div></div>
                                <div style="background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.12);border-radius:6px;padding:6px;"><strong style="color:{{ $heading }};">ABOUT</strong><div style="opacity:.75;margin-top:2px;">About<br>FAQs</div></div>
                                <div style="background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.12);border-radius:6px;padding:6px;"><strong style="color:{{ $heading }};">POLICY</strong><div style="opacity:.75;margin-top:2px;">Privacy<br>Return</div></div>
                                <div style="background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.12);border-radius:6px;padding:6px;"><strong style="color:{{ $heading }};">HELP</strong><div style="margin-top:3px;background:#16A34A;color:#fff;padding:1px 4px;border-radius:3px;width:fit-content;">WA</div></div>
                            </div>
                        @endif
                        <div style="display:flex;justify-content:space-between;opacity:.65;padding-top:5px;">
                            <span>© {{ date('Y') }} Store Name</span>
                            <span>SSLCommerz • bKash • COD</span>
                        </div>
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
