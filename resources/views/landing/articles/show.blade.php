@extends('layouts.landing', [
    'solidNav' => true,
    'metaTitle' => $article->localizedTitle() . ' | ' . ($settings['hotel_name'] ?? 'Aurelia Cove'),
    'metaDescription' => $article->localizedExcerpt() ?: $article->localizedTitle(),
    'metaImage' => $article->cover_image ?: '/images/articles/article-lifestyle.jpg',
])

@section('content')
    @php
        $hotelName = $settings['hotel_name'] ?? 'Aurelia Cove';
        $coverImage = $article->cover_image ?: '/images/articles/article-lifestyle.jpg';
        $articleTitle = $article->localizedTitle();
        $articleExcerpt = $article->localizedExcerpt();
        $blocks = $article->localizedContent();
    @endphp

    <article class="bg-cream pt-28 sm:pt-32 pb-16 sm:pb-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 space-y-8 sm:space-y-10">
            {{-- ลิงก์ย้อนกลับด้านบน --}}
            <div>
                <a href="{{ route('landing.articles') }}" class="font-article inline-flex items-center gap-2 text-sm text-bronze hover:text-espresso transition-colors">
                    <x-icon name="arrow-left" class="w-4 h-4" stroke="1.5" />
                    <span>{{ __('landing.articles.back_to_all') }}</span>
                </a>
            </div>

            {{-- 1) รูปหลักขนาดใหญ่ด้านบนสุดเพียงรูปเดียว (ไม่มี modal / ไม่เปิดแกลเลอรีซ้อน) --}}
            <div data-reveal class="rounded-2xl overflow-hidden border border-espresso/10 bg-espresso shadow-md">
                <img
                    src="{{ $coverImage }}"
                    alt="{{ $articleTitle }}"
                    width="1152"
                    height="864"
                    fetchpriority="high"
                    class="w-full h-[260px] sm:h-[420px] lg:h-[520px] object-cover"
                >
            </div>

            {{-- 2) กล่องหัวข้อใหญ่ + คำอธิบายย่อย + เนื้อหาบทความ + กรอบ Quote (กว้างเท่า Footer) --}}
            <div data-reveal class="bg-ivory border border-espresso/10 rounded-2xl p-6 sm:p-10 lg:p-14 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-6 mb-8 border-b border-espresso/10 text-xs text-muted font-article">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="rounded-full bg-cream border border-bronze-light/40 px-3 py-1 text-[11px] uppercase tracking-[0.16em] text-bronze font-medium">
                            {{ $article->category }}
                        </span>
                        @if($article->published_at)
                            <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->format('d F Y') }}</time>
                        @endif
                    </div>
                    <span>{{ __('landing.articles.reading_time', ['minutes' => $article->reading_minutes]) }}</span>
                </div>

                {{-- หัวข้อใหญ่ของบทความ --}}
                <h1 class="font-display font-normal text-3xl sm:text-5xl leading-[1.12] text-espresso">
                    {{ $articleTitle }}
                </h1>

                {{-- คำอธิบายย่อย --}}
                @if($articleExcerpt)
                    <p class="font-article text-lg sm:text-xl font-medium text-espresso/90 leading-relaxed mt-5 pb-8 mb-8 border-b border-espresso/10">
                        {{ $articleExcerpt }}
                    </p>
                @endif

                {{-- เนื้อหาบทความยาว (มีย่อหน้า + หัวข้อย่อย + กรอบเน้นข้อความ Quote Box) --}}
                <div class="space-y-5 font-article">
                    @foreach($blocks as $block)
                        @php $type = $block['type'] ?? 'paragraph'; @endphp
                        @if($type === 'heading')
                            <h2 class="font-display font-normal text-2xl sm:text-3xl text-espresso pt-5 pb-1 leading-snug">
                                {{ $block['text'] ?? '' }}
                            </h2>
                        @elseif($type === 'quote')
                            <blockquote class="my-7 pl-5 sm:pl-6 pr-5 py-4 border-l-2 border-bronze bg-cream/70 rounded-r-xl font-article text-[17px] sm:text-lg font-medium text-espresso leading-relaxed">
                                “{{ $block['text'] ?? '' }}”
                            </blockquote>
                        @else
                            <p class="text-[16px] sm:text-[17px] text-[#2C241E] leading-[1.9] indent-8">
                                {{ $block['text'] ?? '' }}
                            </p>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 3) บทความอื่นที่น่าสนใจ --}}
        @if($relatedArticles->isNotEmpty())
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 mt-14 sm:mt-16 pt-12 border-t border-espresso/10">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
                    <div>
                        <x-landing.eyebrow>{{ __('landing.articles.eyebrow') }}</x-landing.eyebrow>
                        <h2 class="font-display font-normal text-3xl sm:text-4xl text-espresso mt-2">
                            {{ __('landing.articles.more_stories') }}
                        </h2>
                    </div>
                    <x-landing.button :href="route('landing.articles')" variant="outline-dark">
                        {{ __('landing.articles.back_to_all') }}
                    </x-landing.button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($relatedArticles as $idx => $rel)
                        @php
                            $relSlug = $rel->localizedSlug();
                            $relTitle = $rel->localizedTitle();
                        @endphp
                        <article data-reveal data-delay="{{ $idx + 1 }}" class="card-luxury group bg-ivory border border-espresso/10 rounded-xl overflow-hidden shadow-sm flex flex-col">
                            <a href="{{ route('landing.articles.show', $relSlug) }}" class="flex-1 flex flex-col">
                                <div class="relative aspect-[4/3] overflow-hidden bg-espresso">
                                    <img
                                        src="{{ $rel->cover_image ?: '/images/articles/article-lifestyle.jpg' }}"
                                        alt="{{ $relTitle }}"
                                        loading="lazy"
                                        class="w-full h-full object-cover"
                                    >
                                    <span class="absolute top-3 left-3 rounded-full bg-espresso-deep/85 backdrop-blur-sm border border-bronze-light/40 px-2.5 py-0.5 text-[10px] uppercase tracking-[0.16em] text-ivory">
                                        {{ $rel->category }}
                                    </span>
                                </div>
                                <div class="p-5 flex-1 flex flex-col justify-between gap-3">
                                    <h3 class="font-display font-normal text-xl leading-snug text-espresso group-hover:text-bronze transition-colors">
                                        {{ $relTitle }}
                                    </h3>
                                    <span class="inline-flex items-center gap-1.5 text-xs uppercase tracking-[0.14em] text-bronze">
                                        {{ __('landing.articles.read_more') }}
                                        <x-icon name="arrow-right" class="w-3.5 h-3.5" stroke="1.5" />
                                    </span>
                                </div>
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </article>
@endsection
