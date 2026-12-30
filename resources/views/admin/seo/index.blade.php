@extends('layouts.admin', ['activeNav' => 'seo', 'pageTitle' => 'SEO & ภาพรวมการเข้าชม'])

@section('title', 'SEO & ภาพรวมการเข้าชม')

@section('content')
    @php
        $sortOptions = [
            'total_views|desc' => 'ยอดดูมากสุด (Views ↓)',
            'total_views|asc' => 'ยอดดูน้อยสุด (Views ↑)',
            'total_unique|desc' => 'Unique มากสุด',
            'total_line_clicks|desc' => 'คลิกจอง LINE มากสุด',
            'organic_views|desc' => 'ช่องทาง Organic เยอะสุด',
            'line_views|desc' => 'ช่องทาง LINE เยอะสุด',
            'social_views|desc' => 'ช่องทาง Social เยอะสุด',
            'direct_views|desc' => 'ช่องทาง Direct เยอะสุด',
        ];
        $initialSortKey = ($filters['sort'] ?? 'total_views').'|'.($filters['dir'] ?? 'desc');
        $rangeLabels = ['today' => 'วันนี้', '7d' => '7 วันล่าสุด', '30d' => '30 วันล่าสุด', 'custom' => 'กำหนดช่วงเอง'];
    @endphp

    <div
        class="space-y-5"
        x-data="{
            baseUrl: '{{ route('admin.seo.index') }}',
            exportUrl: '{{ route('admin.seo.export', request()->query()) }}',
            filterModal: false,
            range: '{{ $filters['range'] ?? '7d' }}',
            from: '{{ $filters['from'] ?? '' }}',
            to: '{{ $filters['to'] ?? '' }}',
            pageType: '{{ $filters['page_type'] ?? '' }}',
            source: '{{ $filters['source'] ?? '' }}',
            search: '{{ $filters['search'] ?? '' }}',
            sortKey: '{{ $initialSortKey }}',
            loading: false,
            errorMsg: '',
            controller: null,

            rangeLabel() {
                const map = { today: 'วันนี้', '7d': '7 วันล่าสุด', '30d': '30 วันล่าสุด', custom: `${this.from} – ${this.to}` };
                return map[this.range] || '7 วันล่าสุด';
            },

            activeFilterCount() {
                let count = this.range !== '7d' ? 1 : 0;
                if (this.pageType) count++;
                if (this.source) count++;
                if (this.search.trim()) count++;
                if (this.sortKey !== 'total_views|desc') count++;
                return count;
            },

            buildQueryParams(page = null) {
                const [sort, dir] = this.sortKey.split('|');
                const params = new URLSearchParams();
                params.set('range', this.range);
                if (this.range === 'custom') {
                    if (this.from) params.set('from', this.from);
                    if (this.to) params.set('to', this.to);
                }
                if (this.pageType) params.set('page_type', this.pageType);
                if (this.source) params.set('source', this.source);
                if (this.search.trim()) params.set('search', this.search.trim());
                params.set('sort', sort);
                params.set('dir', dir);
                if (page) params.set('page', page);
                return params;
            },

            applyFiltersFromModal() {
                this.filterModal = false;
                this.fetchReport();
            },

            applySort(value) {
                this.sortKey = value;
                this.fetchReport();
            },

            resetFilters() {
                this.range = '7d';
                this.from = '';
                this.to = '';
                this.pageType = '';
                this.source = '';
                this.search = '';
                this.sortKey = 'total_views|desc';
                this.filterModal = false;
                this.fetchReport();
            },

            handleReportClick(event) {
                const link = event.target.closest('a[data-ajax-link], [data-ajax-pagination] a');
                if (!link) return;
                event.preventDefault();
                const targetUrl = new URL(link.href);
                const sort = targetUrl.searchParams.get('sort');
                const dir = targetUrl.searchParams.get('dir');
                const page = targetUrl.searchParams.get('page');
                if (sort && dir) {
                    this.sortKey = `${sort}|${dir}`;
                }
                this.fetchReport(targetUrl.toString(), page);
            },

            async fetchReport(customUrl = null, page = null) {
                if (this.controller) {
                    this.controller.abort();
                }
                this.controller = new AbortController();
                this.loading = true;
                this.errorMsg = '';

                const url = customUrl || `${this.baseUrl}?${this.buildQueryParams(page).toString()}`;

                try {
                    const response = await fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        signal: this.controller.signal,
                    });

                    if (!response.ok) {
                        throw new Error('โหลดข้อมูลไม่สำเร็จ');
                    }

                    const data = await response.json();
                    this.$refs.reportContainer.innerHTML = data.html;
                    this.exportUrl = data.exportUrl;
                    if (data.from) this.from = data.from;
                    if (data.to) this.to = data.to;
                    window.history.replaceState({}, '', url);
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        this.errorMsg = 'ไม่สามารถอัปเดตข้อมูลได้ กรุณาลองใหม่อีกครั้ง';
                    }
                } finally {
                    this.loading = false;
                }
            }
        }"
        @keydown.escape.window="filterModal = false"
    >
        {{-- Clean Top Bar: Title + Active Summary Pill + Filter Modal Trigger + Export CSV --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl sm:text-3xl font-medium text-[#F4F4F6] tracking-tight">
                        SEO &amp; ภาพรวมการเข้าชม
                    </h1>
                    <span class="px-2.5 py-1 rounded-lg bg-[#15151C] border border-white/[0.08] text-[11px] text-[#C4B5FD]" x-text="rangeLabel()">
                        {{ $rangeLabels[$filters['range'] ?? '7d'] ?? '7 วันล่าสุด' }}
                    </span>
                    <button
                        type="button"
                        x-show="pageType"
                        x-cloak
                        @click="pageType = ''; fetchReport()"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#A78BFA]/15 border border-[#A78BFA]/35 text-[11px] text-[#DDD6FE] hover:bg-[#A78BFA]/25 transition-colors"
                    >
                        <span x-text="'ประเภท: ' + ({{ Js::from($typeLabels) }}[pageType] || pageType)"></span>
                        <span>&times;</span>
                    </button>
                    <button
                        type="button"
                        x-show="source"
                        x-cloak
                        @click="source = ''; fetchReport()"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#A78BFA]/15 border border-[#A78BFA]/35 text-[11px] text-[#DDD6FE] hover:bg-[#A78BFA]/25 transition-colors"
                    >
                        <span x-text="'ช่องทาง: ' + ({{ Js::from($sourceLabels) }}[source] || source)"></span>
                        <span>&times;</span>
                    </button>
                    <button
                        type="button"
                        x-show="search.trim() !== ''"
                        x-cloak
                        @click="search = ''; fetchReport()"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#A78BFA]/15 border border-[#A78BFA]/35 text-[11px] text-[#DDD6FE] hover:bg-[#A78BFA]/25 transition-colors"
                    >
                        <span x-text="'ค้นหา: ' + search"></span>
                        <span>&times;</span>
                    </button>
                </div>
                <p class="mt-1 text-sm text-[#8E8E9E]">
                    วิเคราะห์ยอดเข้าชมเทียบช่วงก่อนหน้า อัตราคลิก LINE และตรวจเช็กจุดขาด SEO รายหน้า
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <span x-show="loading" x-cloak class="text-xs text-[#C4B5FD] animate-pulse mr-1">
                    กำลังโหลด...
                </span>

                {{-- Filter Modal Button --}}
                <button
                    type="button"
                    @click="filterModal = true"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#15151C] border border-white/[0.1] text-xs font-medium text-[#E4E4EC] hover:border-[#A78BFA]/50 hover:text-white transition-colors"
                >
                    <x-icon name="search" class="w-3.5 h-3.5 text-[#A78BFA]" stroke="1.5" />
                    <span>ตัวกรอง</span>
                    <span
                        x-show="activeFilterCount() > 0"
                        x-cloak
                        x-text="activeFilterCount()"
                        class="px-1.5 py-0.5 rounded-md bg-[#A78BFA]/20 text-[#DDD6FE] text-[10px] font-semibold"
                    ></span>
                </button>

                <a
                    :href="exportUrl"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#A78BFA]/15 border border-[#A78BFA]/35 text-xs font-medium text-[#DDD6FE] hover:bg-[#A78BFA]/25 transition-colors"
                >
                    <x-icon name="external" class="w-3.5 h-3.5" stroke="1.5" />
                    <span>Export CSV</span>
                </a>
            </div>
        </div>

        {{-- Error Banner --}}
        <div
            x-show="errorMsg"
            x-cloak
            x-text="errorMsg"
            class="px-4 py-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs sm:text-sm text-rose-300"
        ></div>

        {{-- Filter Modal (Clean Pop-up — Zero Button Clutter on Main Screen) --}}
        <div
            x-show="filterModal"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
            @click.self="filterModal = false"
        >
            <div class="w-full max-w-lg rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-white/[0.07] flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-medium text-white">ตัวกรองข้อมูล SEO &amp; การเข้าชม</h2>
                        <p class="text-xs text-[#7D7D8E]">กรองช่วงเวลา ประเภทหน้า และช่องทางแบบอัปเดตทันที</p>
                    </div>
                    <button type="button" @click="filterModal = false" class="p-1.5 rounded-lg text-[#8E8E9E] hover:text-white hover:bg-white/[0.06]">
                        <x-icon name="close" class="w-5 h-5" stroke="1.5" />
                    </button>
                </div>

                <form @submit.prevent="applyFiltersFromModal()" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-2">ช่วงเวลา</label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach ($rangeLabels as $key => $label)
                                <button
                                    type="button"
                                    @click="range = '{{ $key }}'"
                                    :class="range === '{{ $key }}' ? 'bg-[#A78BFA]/20 text-[#DDD6FE] border-[#A78BFA]/50' : 'bg-[#0E0E13] text-[#9D9DAE] border-white/[0.08] hover:text-white'"
                                    class="px-3 py-2 rounded-xl border text-xs font-medium transition-colors"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" x-show="range === 'custom'" x-cloak>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">ตั้งแต่วันที่</label>
                            <input type="date" x-model="from" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">ถึงวันที่</label>
                            <input type="date" x-model="to" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">ประเภทหน้า</label>
                            <select x-model="pageType" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                                <option value="">ทุกประเภทหน้า</option>
                                @foreach ($typeLabels as $typeKey => $typeText)
                                    <option value="{{ $typeKey }}">{{ $typeText }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">ช่องทางเข้าชม (Source)</label>
                            <select x-model="source" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                                <option value="">ทุกช่องทาง</option>
                                @foreach ($sourceLabels as $srcKey => $srcText)
                                    <option value="{{ $srcKey }}">{{ $srcText }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1">จัดเรียงผลลัพธ์</label>
                        <select x-model="sortKey" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                            @foreach ($sortOptions as $optKey => $optLabel)
                                <option value="{{ $optKey }}">{{ $optLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1">ค้นหา URL / ชื่อหน้า</label>
                        <input
                            type="text"
                            x-model="search"
                            placeholder="/rooms หรือชื่อห้องพัก..."
                            class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white placeholder-[#6E6E7E] focus:border-[#A78BFA] focus:ring-0"
                        >
                    </div>

                    <div class="pt-3 border-t border-white/[0.07] flex items-center justify-between gap-2">
                        <button
                            type="button"
                            @click="resetFilters()"
                            class="px-3.5 py-2 rounded-xl bg-[#191923] border border-white/[0.07] text-xs font-medium text-[#9D9DAE] hover:text-white transition-colors"
                        >
                            ล้างตัวกรองทั้งหมด
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="filterModal = false" class="px-4 py-2 rounded-xl bg-[#1A1A25] text-xs font-medium text-[#C8C8D4] hover:text-white">
                                ยกเลิก
                            </button>
                            <button type="submit" class="px-5 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold transition-colors">
                                ใช้ตัวกรอง
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- AJAX Report Container (KPI Strip + Chart + Top 5 + DataTable + Pagination) --}}
        <div
            x-ref="reportContainer"
            @click="handleReportClick($event)"
            :class="loading ? 'opacity-60 pointer-events-none transition-opacity duration-150' : 'transition-opacity duration-150'"
        >
            <x-admin.seo-report
                :summary="$summary"
                :topPages="$topPages"
                :chart="$chart"
                :pages="$pages"
                :filters="$filters"
                :sourceLabels="$sourceLabels"
                :typeLabels="$typeLabels"
            />
        </div>
    </div>
@endsection
