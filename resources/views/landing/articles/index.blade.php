@extends('layouts.landing', [
    'metaTitle' => __('landing.articles.title') . ' | ' . ($settings['hotel_name'] ?? 'Aurelia Cove'),
    'metaDescription' => __('landing.articles.subtitle'),
    'metaImage' => '/images/articles/article-lifestyle.jpg',
])

@section('content')
    @php
        $hotelName = $settings['hotel_name'] ?? 'Aurelia Cove';
        $featuredArticle = $articles->firstWhere('is_featured', true) ?? $articles->first();
        $otherArticles = $featuredArticle
            ? $articles->where('id', '!=', $featuredArticle->id)->values()
            : collect();
    @endphp

    <x-landing.page-hero
        :eyebrow="$settings['articles_page_eyebrow'] ?? __('landing.articles.eyebrow')"
        :title="$settings['articles_page_title'] ?? __('landing.articles.title')"
        :subtitle="$settings['articles_page_subtitle'] ?? __('landing.articles.subtitle')"
        eyebrow-key="articles_page_eyebrow"
        title-key="articles_page_title"
        subtitle-key="articles_page_subtitle"
        image-key="articles_page_image"
        :image="$settings['articles_page_image'] ?? '/images/hero/hero-dining.jpg'"
    />

    <section class="bg-cream py-14 sm:py-18 lg:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 space-y-12 sm:space-y-14">
            @if($articles->isEmpty())
                <div data-reveal class="bg-ivory border border-espresso/10 rounded-xl p-12 text-center">
                    <p class="font-display text-3xl text-espresso">{{ __('landing.articles.empty') }}</p>
                </div>
            @else
                {{-- บทความเด่นใบแรก (ใช้ภาพ Lifestyle จากหน้าแรกเป็นปก) --}}
                @if($featuredArticle)
                    @php
                        $featuredSlug = $featuredArticle->localizedSlug();
                        $featuredTitle = $featuredArticle->localizedTitle();
                        $featuredExcerpt = $featuredArticle->localizedExcerpt();
                    @endphp
                    <article data-reveal class="card-luxury group bg-ivory border border-espresso/10 rounded-2xl overflow-hidden shadow-sm">
                        <a href="{{ route('landing.articles.show', $featuredSlug) }}" class="grid lg:grid-cols-12 items-stretch">
                            <div class="lg:col-span-7 relative aspect-[4/3] lg:aspect-auto lg:min-h-[400px] overflow-hidden bg-espresso">
                                <img
                                    src="{{ $featuredArticle->cover_image ?: '/images/articles/article-lifestyle.jpg' }}"
                                    alt="{{ $featuredTitle }}"
                                    width="1152"
                                    height="864"
                                    class="w-full h-full object-cover"
                                >
                                <div class="card-image-overlay absolute inset-0 opacity-60 lg:opacity-35" aria-hidden="true"></div>
                                <span class="absolute top-4 left-4 rounded-full bg-espresso-deep/85 backdrop-blur-sm border border-bronze-light/40 px-3.5 py-1 text-[11px] uppercase tracking-[0.18em] text-ivory">
                                    {{ $featuredArticle->category }}
                                </span>
                            </div>

                            <div class="lg:col-span-5 p-7 sm:p-10 lg:p-12 flex flex-col justify-between gap-6">
                                <div>
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-muted">
                                        <span class="uppercase tracking-[0.16em] text-bronze font-medium">{{ __('landing.articles.featured_badge') }}</span>
                                        @if($featuredArticle->published_at)
                                            <span aria-hidden="true">·</span>
                                            <time datetime="{{ $featuredArticle->published_at->toDateString() }}">{{ $featuredArticle->published_at->format('d M Y') }}</time>
                                        @endif
                                        <span aria-hidden="true">·</span>
                                        <span>{{ __('landing.articles.reading_time', ['minutes' => $featuredArticle->reading_minutes]) }}</span>
                                    </div>

                                    <h2 class="font-display font-normal text-3xl sm:text-4xl leading-[1.12] text-espresso group-hover:text-bronze transition-colors mt-4">
                                        {{ $featuredTitle }}
                                    </h2>

                                    @if($featuredExcerpt)
                                        <p class="text-[15px] text-muted leading-relaxed mt-4">
                                            {{ $featuredExcerpt }}
                                        </p>
                                    @endif
                                </div>

                                <div class="pt-5 border-t border-espresso/10 flex items-center justify-between text-sm text-espresso group-hover:text-bronze transition-colors">
                                    <span class="font-medium tracking-wide">{{ __('landing.articles.read_more') }}</span>
                                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-full border border-bronze/40 group-hover:bg-espresso group-hover:text-ivory group-hover:border-espresso transition-all">
                                        <x-icon name="arrow-right" class="w-4 h-4" stroke="1.5" />
                                    </span>
                                </div>
                            </div>
                        </a>
                    </article>
                @endif

                {{-- รายการบทความเพิ่มเติม (การ์ด 3 คอลัมน์) --}}
                @if($otherArticles->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-7">
                        @foreach($otherArticles as $idx => $article)
                            @php
                                $aSlug = $article->localizedSlug();
                                $aTitle = $article->localizedTitle();
                                $aExcerpt = $article->localizedExcerpt();
                            @endphp
                            <article data-reveal data-delay="{{ ($idx % 3) + 1 }}" class="card-luxury group bg-ivory border border-espresso/10 rounded-xl overflow-hidden shadow-sm flex flex-col">
                                <a href="{{ route('landing.articles.show', $aSlug) }}" class="flex-1 flex flex-col">
                                    <div class="relative aspect-[4/3] overflow-hidden bg-espresso">
                                        <img
                                            src="{{ $article->cover_image ?: '/images/articles/article-lifestyle.jpg' }}"
                                            alt="{{ $aTitle }}"
                                            width="1152"
                                            height="864"
                                            loading="lazy"
                                            class="w-full h-full object-cover"
                                        >
                                        <div class="card-image-overlay absolute inset-0 opacity-45" aria-hidden="true"></div>
                                        <span class="absolute top-3.5 left-3.5 rounded-full bg-espresso-deep/85 backdrop-blur-sm border border-bronze-light/40 px-3 py-1 text-[10px] uppercase tracking-[0.16em] text-ivory">
                                            {{ $article->category }}
                                        </span>
                                    </div>

                                    <div class="p-6 flex-1 flex flex-col justify-between gap-5">
                                        <div>
                                            <div class="flex items-center gap-2.5 text-xs text-muted">
                                                @if($article->published_at)
                                                    <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->format('d M Y') }}</time>
                                                    <span aria-hidden="true">·</span>
                                                @endif
                                                <span>{{ __('landing.articles.reading_time', ['minutes' => $article->reading_minutes]) }}</span>
                                            </div>
                                            <h3 class="font-display font-normal text-2xl leading-snug text-espresso group-hover:text-bronze transition-colors mt-2.5">
                                                {{ $aTitle }}
                                            </h3>
                                            @if($aExcerpt)
                                                <p class="text-sm text-muted leading-relaxed mt-3 line-clamp-3">
                                                    {{ $aExcerpt }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="pt-4 border-t border-espresso/10 flex items-center justify-between text-xs uppercase tracking-[0.14em] text-espresso group-hover:text-bronze transition-colors">
                                            <span>{{ __('landing.articles.read_more') }}</span>
                                            <x-icon name="arrow-right" class="btn-arrow w-4 h-4" stroke="1.5" />
                                        </div>
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
