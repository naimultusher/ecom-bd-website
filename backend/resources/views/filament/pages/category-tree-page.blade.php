<x-filament-panels::page>
    <div
        x-data="{
            draggingId: null,
            dropTarget: null,
            startDrag(id, e) {
                this.draggingId = id;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', String(id));
            },
            dropOn(parentId) {
                if (this.draggingId === null || this.draggingId === parentId) {
                    this.dropTarget = null;
                    return;
                }
                $wire.makeChildOf(this.draggingId, parentId);
                this.draggingId = null;
                this.dropTarget = null;
            },
            endDrag() {
                this.draggingId = null;
                this.dropTarget = null;
            }
        }"
        class="space-y-5"
    >
        {{-- Instructions + Quick Add --}}
        <div class="rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900">
            <strong>How to organize sub-categories:</strong> Drag any category card and <strong>drop it onto another category</strong> to turn it into a <strong>Sub-Category</strong>. Drop any sub-category onto the <strong>Top-Level Drop Zone</strong> below to turn it back into a Parent Category.
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Quick Add Category / Sub-Category</p>
            <form wire:submit="createQuickCategory" class="flex flex-col sm:flex-row gap-2">
                <input
                    type="text"
                    wire:model="newName"
                    placeholder="Category or Sub-Category name (e.g., iPhone, Gaming Laptops)..."
                    class="flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none"
                />
                <select
                    wire:model="newParentId"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white focus:border-orange-500 focus:outline-none"
                >
                    <option value="">As Top-Level Parent Category</option>
                    @foreach($this->allCategories as $opt)
                        <option value="{{ $opt->id }}">Sub-category of: {{ $opt->name }}</option>
                    @endforeach
                </select>
                <x-filament::button type="submit" color="primary" icon="heroicon-o-plus">
                    Add
                </x-filament::button>
            </form>
        </div>

        {{-- Promote to Top-Level Drop Zone --}}
        <div
            @dragover.prevent="dropTarget = 'root'"
            @dragleave="if (dropTarget === 'root') dropTarget = null"
            @drop.prevent="dropOn(null)"
            :class="dropTarget === 'root' ? 'border-orange-500 bg-orange-50 text-orange-700' : 'border-dashed border-gray-300 bg-gray-50 text-gray-500'"
            class="rounded-xl border-2 p-4 text-center text-xs font-bold uppercase tracking-wider transition"
        >
            ↑ Drop any sub-category here to make it a Top-Level Parent Category
        </div>

        {{-- Draggable Category Hierarchy Tree --}}
        <div class="space-y-3">
            @foreach($this->parents as $parent)
                <div
                    class="rounded-xl border-2 bg-white overflow-hidden transition"
                    :class="dropTarget === {{ $parent->id }} ? 'border-orange-500 ring-2 ring-orange-200' : 'border-gray-200'"
                >
                    {{-- Parent Category Row --}}
                    <div
                        draggable="true"
                        @dragstart="startDrag({{ $parent->id }}, $event)"
                        @dragend="endDrag()"
                        @dragover.prevent="dropTarget = {{ $parent->id }}"
                        @dragleave="if (dropTarget === {{ $parent->id }}) dropTarget = null"
                        @drop.prevent="dropOn({{ $parent->id }})"
                        class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 cursor-grab active:cursor-grabbing hover:bg-gray-50"
                    >
                        <div class="flex items-center gap-3">
                            <span class="text-gray-400 font-bold select-none">⋮⋮</span>
                            <span class="font-extrabold text-sm text-gray-900">{{ $parent->name }}</span>
                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600">
                                {{ $parent->products_count }} products
                            </span>
                            @if($parent->children->count() > 0)
                                <span class="rounded-full bg-orange-100 px-2 py-0.5 text-[11px] font-bold text-orange-700">
                                    {{ $parent->children->count() }} sub-categories
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                wire:click="toggleHeaderNav({{ $parent->id }})"
                                class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $parent->show_in_nav ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}"
                            >
                                {{ $parent->show_in_nav ? 'In Header Bar' : 'Hidden from Header' }}
                            </button>
                            <a
                                href="{{ \App\Filament\Resources\CategoryResource::getUrl('edit', ['record' => $parent]) }}"
                                class="rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                            >
                                Edit
                            </a>
                        </div>
                    </div>

                    {{-- Nested Sub-Categories --}}
                    @if($parent->children->count() > 0)
                        <div class="bg-gray-50 border-t border-gray-200 pl-8 pr-4 py-2 space-y-1.5">
                            @foreach($parent->children as $child)
                                <div
                                    draggable="true"
                                    @dragstart.stop="startDrag({{ $child->id }}, $event)"
                                    @dragend="endDrag()"
                                    @dragover.prevent.stop="dropTarget = {{ $child->id }}"
                                    @dragleave="if (dropTarget === {{ $child->id }}) dropTarget = null"
                                    @drop.prevent.stop="dropOn({{ $child->id }})"
                                    :class="dropTarget === {{ $child->id }} ? 'border-orange-500 bg-orange-50' : 'border-gray-200 bg-white'"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 cursor-grab active:cursor-grabbing"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <span class="text-orange-500 font-bold text-xs">↳</span>
                                        <span class="text-gray-400 select-none">⋮⋮</span>
                                        <span class="font-semibold text-sm text-gray-800">{{ $child->name }}</span>
                                        <span class="text-[11px] text-gray-500">({{ $child->products_count }})</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="makeChildOf({{ $child->id }}, null)"
                                            class="rounded border border-gray-300 bg-white px-2 py-0.5 text-[10px] font-semibold text-gray-600 hover:border-orange-400"
                                        >
                                            Make Parent
                                        </button>
                                        <a
                                            href="{{ \App\Filament\Resources\CategoryResource::getUrl('edit', ['record' => $child]) }}"
                                            class="rounded border border-gray-300 bg-white px-2 py-0.5 text-[10px] font-semibold text-gray-700 hover:bg-gray-50"
                                        >
                                            Edit
                                        </a>
                                    </div>
                                </div>

                                {{-- 3rd-level nested sub-categories if any --}}
                                @if($child->children->count() > 0)
                                    <div class="pl-8 space-y-1">
                                        @foreach($child->children as $grand)
                                            <div
                                                draggable="true"
                                                @dragstart.stop="startDrag({{ $grand->id }}, $event)"
                                                @dragend="endDrag()"
                                                class="flex items-center justify-between rounded border border-gray-200 bg-white px-3 py-1.5 text-xs cursor-grab"
                                            >
                                                <span><span class="text-orange-400 mr-1">↳↳</span><strong>{{ $grand->name }}</strong> ({{ $grand->products_count }})</span>
                                                <button type="button" wire:click="makeChildOf({{ $grand->id }}, null)" class="text-[10px] text-gray-500 hover:text-orange-600 font-semibold">Make Parent</button>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
