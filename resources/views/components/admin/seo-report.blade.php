@props([
    'summary',
    'topPages',
    'chart',
    'pages',
    'filters',
    'sourceLabels',
    'typeLabels',
])

@php
    $currentSort = $filters['sort'] ?? 'total_views';
    $currentDir = $filters['dir'] ?? 'desc';
    $sortKey = $currentSort.'|'.$currentDir;
    $nextDir = fn (string $col) => ($currentSort === $col && $currentDir === 'desc') ? 'asc' : 'desc';
    $sortUrl = fn (string $col) => route('admin.seo.index', array_merge(request()->query(), [
        'sort' => $col,
        'dir' => $nextDir($col),
    ]));
    $sortArrow = fn (string $col) => $currentSort === $col ? ($currentDir === 'asc' ? '↑' : '↓') : '';

    $pointsJson = json_encode($chart['points'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    $trafficMax = max(1, (int) ($chart['traffic_max'] ?? 10));
    $sourceMax = max(1, (int) ($chart['source_max'] ?? 10));
    $pointCount = count($chart['points'] ?? []);
    $labelStep = max(1, (int) ceil($pointCount / 7));
@endphp

<div class="space-y-5">
    {{-- Row 1: Unified 5-Column KPI Strip with Period Comparison --}}
    <div class="rounded-2xl bg-[#13131A] border border-white/[0.07] grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x divide-white/[0.07]">
        {{-- KPI 1: Views --}}
        <div class="p-4 sm:p-5">
            <p class="text-xs text-[#8E8E9E]">ยอดเข้าชมรวม (Views)</p>
            <div class="mt-2 flex items-baseline gap-2.5">
                <span class="text-2xl sm:text-[26px] font-semibold text-white tracking-tight">
                    {{ number_format($summary['total_views']) }}
                </span>
                @if ($summary['views_delta'] !== null)
                    <span class="text-xs font-medium {{ $summary['views_delta'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                        {{ $summary['views_delta'] >= 0 ? '+' : '' }}{{ $summary['views_delta'] }}%
                    </span>
                @endif
            </div>
            <p class="mt-1 text-[11px] text-[#6E6E7E]">เทียบ {{ $summary['prev_from'] }} – {{ $summary['prev_to'] }}</p>
        </div>

        {{-- KPI 2: Unique Visitors --}}
        <div class="p-4 sm:p-5">
            <p class="text-xs text-[#8E8E9E]">ผู้เข้าชมไม่ซ้ำ (Unique)</p>
            <div class="mt-2 flex items-baseline gap-2.5">
                <span class="text-2xl sm:text-[26px] font-semibold text-[#C4B5FD] tracking-tight">
                    {{ number_format($summary['total_unique']) }}
                </span>
                @if ($summary['unique_delta'] !== null)
                    <span class="text-xs font-medium {{ $summary['unique_delta'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                        {{ $summary['unique_delta'] >= 0 ? '+' : '' }}{{ $summary['unique_delta'] }}%
                    </span>
                @endif
            </div>
            <p class="mt-1 text-[11px] text-[#6E6E7E]">นับไม่ซ้ำรายวันต่อหน้า</p>
        </div>

        {{-- KPI 3: LINE Clicks & CTR --}}
        <div class="p-4 sm:p-5">
            <p class="text-xs text-[#8E8E9E]">คลิกปุ่มจอง LINE (CTR)</p>
            <div class="mt-2 flex items-baseline gap-2.5">
                <span class="text-2xl sm:text-[26px] font-semibold text-emerald-300 tracking-tight">
                    {{ number_format($summary['total_line_clicks']) }}
                </span>
                <span class="text-xs font-medium text-[#BEBECA]">
                    ({{ $summary['ctr_percent'] }}%)
                </span>
                @if ($summary['clicks_delta'] !== null)
                    <span class="text-xs font-medium {{ $summary['clicks_delta'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                        {{ $summary['clicks_delta'] >= 0 ? '+' : '' }}{{ $summary['clicks_delta'] }}%
                    </span>
                @endif
            </div>
            <p class="mt-1 text-[11px] text-[#6E6E7E]">อัตราคลิกจองต่อยอดเข้าชม</p>
        </div>

        {{-- KPI 4: Mobile % --}}
        <div class="p-4 sm:p-5">
            <p class="text-xs text-[#8E8E9E]">อุปกรณ์ (มือถือ / คอม)</p>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-[26px] font-semibold text-white tracking-tight">
                    {{ $summary['mobile_percent'] }}%
                </span>
                <span class="text-xs text-[#7D7D8E]">/ {{ $summary['desktop_percent'] }}%</span>
            </div>
            <div class="mt-2 h-1.5 w-full rounded-full bg-white/[0.06] overflow-hidden">
                <div class="h-full bg-[#A78BFA]" style="width: {{ $summary['mobile_percent'] }}%"></div>
            </div>
        </div>

        {{-- KPI 5: SEO Readiness --}}
        <div class="p-4 sm:p-5">
            <p class="text-xs text-[#8E8E9E]">ความพร้อม Meta SEO</p>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-[26px] font-semibold text-white tracking-tight">
                    {{ $summary['optimized_pages'] }}
                </span>
                <span class="text-xs text-[#7D7D8E]">/ {{ $summary['total_pages'] }} หน้าสมบูรณ์</span>
            </div>
            <p class="mt-1 text-[11px] text-[#6E6E7E]">ตรวจจุดขาดรายหน้าด้านล่าง</p>
        </div>
    </div>

    {{-- Row 2: Split Chart (Left) + Top 5 Ranking (Right) --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        {{-- Left: Smooth Multi-Line Daily Chart --}}
        <div
            class="xl:col-span-7 p-5 rounded-2xl bg-[#13131A] border border-white/[0.07] flex flex-col justify-between"
            x-data="{
                chartTab: 'traffic',
                hoverIdx: null,
                points: {{ $pointsJson }}
            }"
        >
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-medium text-[#F4F4F6]">แนวโน้มการเข้าชมรายวัน</h2>
                    <p class="text-[11px] text-[#7D7D8E]">{{ $filters['from'] }} ถึง {{ $filters['to'] }}</p>
                </div>

                <div class="inline-flex p-1 rounded-xl bg-[#0E0E13] border border-white/[0.07]">
                    <button
                        type="button"
                        @click="chartTab = 'traffic'; hoverIdx = null"
                        :class="chartTab === 'traffic' ? 'bg-[#1D1D28] text-white shadow-sm' : 'text-[#8E8E9E] hover:text-white'"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                    >
                        ยอดเข้าชม & คลิก LINE
                    </button>
                    <button
                        type="button"
                        @click="chartTab = 'sources'; hoverIdx = null"
                        :class="chartTab === 'sources' ? 'bg-[#1D1D28] text-white shadow-sm' : 'text-[#8E8E9E] hover:text-white'"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                    >
                        แยกตามช่องทาง
                    </button>
                </div>
            </div>

            {{-- SVG Multi-Line Chart --}}
            <div class="relative w-full">
                <svg viewBox="0 0 640 212" class="w-full h-56 overflow-visible" @mouseleave="hoverIdx = null">
                    {{-- Horizontal Y-axis Gridlines --}}
                    @foreach ([0, 0.25, 0.5, 0.75, 1] as $tick)
                        @php
                            $yPos = round(186 - ($tick * 170), 1);
                        @endphp
                        <line x1="44" y1="{{ $yPos }}" x2="624" y2="{{ $yPos }}" stroke="rgba(255,255,255,0.06)" stroke-dasharray="3 3" />
                        <text
                            x="36"
                            y="{{ $yPos + 4 }}"
                            text-anchor="end"
                            fill="#6E6E7E"
                            font-size="10"
                            x-text="Math.round((chartTab === 'traffic' ? {{ $trafficMax }} : {{ $sourceMax }}) * {{ $tick }})"
                        ></text>
                    @endforeach

                    {{-- Mode 1: Traffic Series (Views / Unique / LINE Clicks) --}}
                    <g x-show="chartTab === 'traffic'">
                        @if (! empty($chart['traffic_paths']['views']['path']))
                            <path d="{{ $chart['traffic_paths']['views']['path'] }}" fill="none" stroke="#A78BFA" stroke-width="2.4" stroke-linecap="round" />
                            <path d="{{ $chart['traffic_paths']['unique']['path'] }}" fill="none" stroke="#34D399" stroke-width="2.1" stroke-linecap="round" />
                            <path d="{{ $chart['traffic_paths']['line_clicks']['path'] }}" fill="none" stroke="#F472B6" stroke-width="2" stroke-linecap="round" />
                        @endif
                    </g>

                    {{-- Mode 2: Source Series (Organic / LINE / Social / Direct) --}}
                    <g x-show="chartTab === 'sources'" x-cloak>
                        @if (! empty($chart['source_paths']['organic']['path']))
                            <path d="{{ $chart['source_paths']['organic']['path'] }}" fill="none" stroke="#34D399" stroke-width="2.3" stroke-linecap="round" />
                            <path d="{{ $chart['source_paths']['line']['path'] }}" fill="none" stroke="#A78BFA" stroke-width="2.2" stroke-linecap="round" />
                            <path d="{{ $chart['source_paths']['social']['path'] }}" fill="none" stroke="#F472B6" stroke-width="2" stroke-linecap="round" />
                            <path d="{{ $chart['source_paths']['direct']['path'] }}" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" />
                        @endif
                    </g>

                    {{-- Interactive Hover Columns & X-Axis Labels --}}
                    @foreach (($chart['points'] ?? []) as $i => $pt)
                        @php
                            $dotX = $chart['traffic_paths']['views']['dots'][$i]['x'] ?? 334;
                        @endphp
                        @if ($i % $labelStep === 0 || $i === $pointCount - 1)
                            <text x="{{ $dotX }}" y="205" text-anchor="middle" fill="#6E6E7E" font-size="10">
                                {{ $pt['label'] }}
                            </text>
                        @endif
                        <line
                            x1="{{ $dotX }}" y1="16" x2="{{ $dotX }}" y2="186"
                            x-show="hoverIdx === {{ $i }}"
                            stroke="rgba(167,139,250,0.35)"
                            stroke-width="1"
                        />
                        <rect
                            x="{{ $dotX - 16 }}"
                            y="12"
                            width="32"
                            height="178"
                            fill="transparent"
                            class="cursor-crosshair"
                            @mouseenter="hoverIdx = {{ $i }}"
                        />
                    @endforeach
                </svg>

                {{-- Hover Tooltip Card --}}
                <div
                    x-show="hoverIdx !== null && points[hoverIdx]"
                    x-cloak
                    class="mt-2 px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-xs flex flex-wrap items-center justify-between gap-3"
                >
                    <span class="font-medium text-white" x-text="points[hoverIdx]?.label"></span>
                    <div class="flex flex-wrap items-center gap-3 text-[11px]" x-show="chartTab === 'traffic'">
                        <span class="text-[#C4B5FD]">Views: <strong x-text="points[hoverIdx]?.views"></strong></span>
                        <span class="text-emerald-300">Unique: <strong x-text="points[hoverIdx]?.unique"></strong></span>
                        <span class="text-pink-300">คลิก LINE: <strong x-text="points[hoverIdx]?.line_clicks"></strong></span>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-[11px]" x-show="chartTab === 'sources'">
                        <span class="text-emerald-300">Organic: <strong x-text="points[hoverIdx]?.organic"></strong></span>
                        <span class="text-[#C4B5FD]">LINE: <strong x-text="points[hoverIdx]?.line"></strong></span>
                        <span class="text-pink-300">Social: <strong x-text="points[hoverIdx]?.social"></strong></span>
                        <span class="text-slate-300">Direct: <strong x-text="points[hoverIdx]?.direct"></strong></span>
                    </div>
                </div>
            </div>

            {{-- Legend --}}
            <div class="mt-3 pt-3 border-t border-white/[0.06] flex flex-wrap items-center gap-4 text-[11px] text-[#9D9DAE]">
                <template x-if="chartTab === 'traffic'">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#A78BFA]"></span>Views</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#34D399]"></span>Unique</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#F472B6]"></span>คลิกจอง LINE</span>
                    </div>
                </template>
                <template x-if="chartTab === 'sources'">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#34D399]"></span>Organic (Google)</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#A78BFA]"></span>LINE OA</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#F472B6]"></span>Social</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#94A3B8]"></span>Direct</span>
                    </div>
                </template>
            </div>
        </div>

        {{-- Right: Top 5 Pages / Rooms Ranking --}}
        <div class="xl:col-span-5 p-5 rounded-2xl bg-[#13131A] border border-white/[0.07] flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-medium text-[#F4F4F6]">5 อันดับหน้ายอดนิยม</h2>
                    <p class="text-[11px] text-[#7D7D8E]">ยอดเข้าชมเทียบช่วงก่อนหน้า &amp; อัตราคลิก LINE</p>
                </div>
            </div>

            <div class="flex-1 divide-y divide-white/[0.06]">
                @forelse ($topPages as $idx => $top)
                    @php
                        $badgeColors = [
                            'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
                            'bg-[#A78BFA]/20 text-[#DDD6FE] border-[#A78BFA]/30',
                            'bg-pink-500/20 text-pink-300 border-pink-500/30',
                            'bg-amber-500/20 text-amber-300 border-amber-500/30',
                            'bg-slate-500/20 text-slate-300 border-slate-500/30',
                        ];
                        $badgeClass = $badgeColors[$idx] ?? $badgeColors[4];
                        $initial = strtoupper(mb_substr(ltrim((string) $top->path, '/') ?: 'H', 0, 1));
                    @endphp
                    <div class="py-3 first:pt-1 last:pb-1 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="text-xs font-medium text-[#7D7D8E] w-4 shrink-0">{{ $idx + 1 }}</span>
                            <span class="w-8 h-8 rounded-lg border text-xs font-semibold inline-flex items-center justify-center shrink-0 {{ $badgeClass }}">
                                {{ $initial }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-[#F4F4F6] truncate">{{ $top->page_label }}</p>
                                <p class="text-[11px] font-mono text-[#8E8E9E] truncate">{{ $top->path }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-4 shrink-0 text-right">
                            <div>
                                <p class="text-sm font-semibold text-white">
                                    {{ number_format((int) $top->total_views) }}
                                    @if ($top->delta_percent !== null)
                                        <span class="text-[11px] font-medium {{ $top->delta_percent >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                            {{ $top->delta_percent >= 0 ? '↑' : '↓' }}{{ abs($top->delta_percent) }}%
                                        </span>
                                    @endif
                                </p>
                                <p class="text-[11px] text-[#7D7D8E]">
                                    คลิก LINE {{ number_format((int) $top->total_line_clicks) }} ({{ $top->ctr_percent }}%)
                                </p>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-xs text-[#7D7D8E]">
                        ยังไม่มีข้อมูลการเข้าชมในช่วงเวลานี้
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Row 3: Marketing & SEO Overview DataTable --}}
    <div class="rounded-2xl bg-[#13131A] border border-white/[0.07] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-white/[0.07] bg-[#16161F] text-[11px] uppercase tracking-wider text-[#8E8E9E]">
                        <th class="py-3.5 px-4 font-medium">
                            <a href="{{ $sortUrl('path') }}" data-ajax-link class="inline-flex items-center gap-1 hover:text-white">
                                <span>หน้าเว็บ (URL / Title)</span>
                                <span class="text-[#A78BFA]">{{ $sortArrow('path') }}</span>
                            </a>
                        </th>
                        <th class="py-3.5 px-4 font-medium">ประเภท</th>
                        <th class="py-3.5 px-4 font-medium text-right">
                            <a href="{{ $sortUrl('total_views') }}" data-ajax-link class="inline-flex items-center gap-1 hover:text-white">
                                <span>Views</span>
                                <span class="text-[#A78BFA]">{{ $sortArrow('total_views') }}</span>
                            </a>
                        </th>
                        <th class="py-3.5 px-4 font-medium text-right">
                            <a href="{{ $sortUrl('total_unique') }}" data-ajax-link class="inline-flex items-center gap-1 hover:text-white">
                                <span>Unique</span>
                                <span class="text-[#A78BFA]">{{ $sortArrow('total_unique') }}</span>
                            </a>
                        </th>
                        <th class="py-3.5 px-4 font-medium text-right">
                            <a href="{{ $sortUrl('total_line_clicks') }}" data-ajax-link class="inline-flex items-center gap-1 hover:text-white">
                                <span>คลิก LINE (CTR)</span>
                                <span class="text-[#A78BFA]">{{ $sortArrow('total_line_clicks') }}</span>
                            </a>
                        </th>
                        <th class="py-3.5 px-4 font-medium">
                            <select
                                aria-label="เรียงตามช่องทางหลัก"
                                @change="applySort($event.target.value)"
                                class="bg-[#1D1D28] border border-white/[0.1] rounded-lg px-2.5 py-1 text-[11px] font-medium text-[#D4D4DD] focus:border-[#A78BFA] focus:ring-0 cursor-pointer"
                            >
                                <option value="total_views|desc" @selected($sortKey === 'total_views|desc')>ช่องทางหลัก (ทั้งหมด)</option>
                                <option value="organic_views|desc" @selected($sortKey === 'organic_views|desc')>เรียงตาม Organic มากสุด</option>
                                <option value="line_views|desc" @selected($sortKey === 'line_views|desc')>เรียงตาม LINE มากสุด</option>
                                <option value="social_views|desc" @selected($sortKey === 'social_views|desc')>เรียงตาม Social มากสุด</option>
                                <option value="direct_views|desc" @selected($sortKey === 'direct_views|desc')>เรียงตาม Direct มากสุด</option>
                            </select>
                        </th>
                        <th class="py-3.5 px-4 font-medium">มือถือ</th>
                        <th class="py-3.5 px-4 font-medium">ตรวจสอบจุดที่ขาด (SEO Check)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06] text-sm">
                    @forelse ($pages as $row)
                        @php
                            $pageModel = new \App\Models\SeoPage([
                                'meta_title' => $row->meta_title,
                                'meta_description' => $row->meta_description,
                                'og_image' => $row->og_image,
                                'is_indexable' => (bool) $row->is_indexable,
                            ]);
                            $health = $pageModel->healthSummary();
                            $healthBadge = match ($health['status']) {
                                'good' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
                                'warn' => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
                                default => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
                            };
                            $rowViews = (int) $row->total_views;
                            $rowClicks = (int) $row->total_line_clicks;
                            $rowCtr = $rowViews > 0 ? round(($rowClicks / $rowViews) * 100, 1) : 0.0;
                            $mobilePct = $rowViews > 0 ? (int) round(((int) $row->mobile_views / $rowViews) * 100) : 0;
                            $rowSources = [
                                'Organic' => (int) $row->organic_views,
                                'LINE' => (int) $row->line_views,
                                'Direct' => (int) $row->direct_views,
                                'Social' => (int) $row->social_views,
                                'Referral' => (int) $row->referral_views,
                            ];
                            arsort($rowSources);
                            $bestSrc = (string) array_key_first($rowSources);
                            $bestSrcCount = $rowSources[$bestSrc] ?? 0;
                        @endphp
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-3.5 px-4 max-w-xs">
                                <p class="font-medium text-[#F4F4F6] truncate">{{ $row->page_label }}</p>
                                <p class="text-xs text-[#A78BFA] font-mono truncate">{{ $row->path }}</p>
                                <p class="mt-0.5 text-[11px] text-[#7D7D8E] truncate">
                                    {{ $row->meta_title ?: '— ยังไม่กำหนด Meta Title —' }}
                                </p>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-lg bg-[#1B1B26] border border-white/[0.07] text-xs text-[#C8C8D4]">
                                    {{ $typeLabels[$row->page_type] ?? $row->page_type }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-semibold text-white whitespace-nowrap">
                                {{ number_format($rowViews) }}
                            </td>
                            <td class="py-3.5 px-4 text-right text-[#C4B5FD] whitespace-nowrap">
                                {{ number_format((int) $row->total_unique) }}
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <span class="font-medium text-emerald-300">{{ number_format($rowClicks) }}</span>
                                <span class="text-[11px] text-[#7D7D8E]">({{ $rowCtr }}%)</span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-[#C8C8D4]">
                                @if ($bestSrcCount > 0)
                                    <span>{{ $bestSrc }}</span>
                                    <span class="text-[#7D7D8E]">({{ number_format($bestSrcCount) }})</span>
                                @else
                                    <span class="text-[#6E6E7E]">—</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-[#C8C8D4]">
                                {{ $mobilePct }}%
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md border text-[11px] {{ $healthBadge }}">
                                        {{ $health['label'] }}
                                    </span>
                                    @foreach ($health['issues'] as $issue)
                                        <span class="px-2 py-0.5 rounded-md bg-white/[0.04] border border-white/[0.08] text-[11px] text-[#BEBECA]">
                                            {{ $issue }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 px-4 text-center text-sm text-[#7D7D8E]">
                                ไม่พบข้อมูลหน้าที่ตรงกับเงื่อนไข — ลองเปิดหน้าเว็บหลักหรือปรับตัวกรองใหม่
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pages->hasPages())
            <div class="px-4 py-3 border-t border-white/[0.07]" data-ajax-pagination>
                {{ $pages->links() }}
            </div>
        @endif
    </div>
</div>
