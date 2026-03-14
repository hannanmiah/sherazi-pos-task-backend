@props(['article', 'variant' => 'default'])

@php
    $isHero = $variant === 'hero';
    $isCompact = $variant === 'compact';
@endphp

@if($isHero)
<article class="relative rounded-2xl overflow-hidden group bg-gray-900 h-[480px] sm:h-[560px]">
    <img src="{{ $article->featured_image_url }}" alt="{{ $article->title }}" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 opacity-80">
    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-transparent"></div>
    <div class="absolute inset-0 flex flex-col justify-end p-6 sm:p-8">
        <div class="flex items-center gap-2 mb-3 flex-wrap">
            @if($article->is_breaking)
                <span class="inline-flex items-center gap-1 bg-red-600 text-white text-xs font-bold px-2.5 py-1 rounded-md uppercase">
                    <span class="w-1.5 h-1.5 bg-white rounded-full animate-pulse"></span> Breaking
                </span>
            @endif
            @if($article->is_featured)
                <span class="bg-amber-500 text-white text-xs font-bold px-2.5 py-1 rounded-md uppercase">Featured</span>
            @endif
            <a href="{{ route('category', $article->category->slug) }}" wire:navigate class="bg-blue-600/80 hover:bg-blue-600 text-white text-xs font-semibold px-2.5 py-1 rounded-md transition-colors">
                {{ $article->category->name }}
            </a>
        </div>
        <h2 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-white leading-tight mb-3">
            <a href="{{ route('article', $article->slug) }}" wire:navigate class="hover:text-blue-300 transition-colors">{{ $article->title }}</a>
        </h2>
        <p class="text-gray-300 text-sm sm:text-base line-clamp-2 mb-4">{{ $article->excerpt_or_summary }}</p>
        <div class="flex items-center gap-3 text-xs text-gray-400">
            <img src="{{ $article->author->avatar_url }}" alt="{{ $article->author->name }}" class="w-7 h-7 rounded-full object-cover">
            <a href="{{ route('author', $article->author->username ?? $article->author->id) }}" wire:navigate class="hover:text-white transition-colors font-medium">{{ $article->author->name }}</a>
            <span>•</span>
            <time datetime="{{ $article->published_at?->toIso8601String() }}">{{ $article->published_at?->diffForHumans() }}</time>
            <span>•</span>
            <span>{{ $article->reading_time }} min read</span>
        </div>
    </div>
</article>

@elseif($isCompact)
<article class="flex gap-3 group">
    <a href="{{ route('article', $article->slug) }}" wire:navigate class="shrink-0">
        <img src="{{ $article->featured_image_thumb }}" alt="{{ $article->title }}" class="w-20 h-16 sm:w-24 sm:h-18 object-cover rounded-lg group-hover:opacity-90 transition-opacity">
    </a>
    <div class="flex-1 min-w-0">
        @if($article->category)
            <a href="{{ route('category', $article->category->slug) }}" wire:navigate class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline uppercase tracking-wide">{{ $article->category->name }}</a>
        @endif
        <h4 class="text-sm font-semibold text-gray-900 dark:text-white leading-snug mt-0.5 line-clamp-2 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
            <a href="{{ route('article', $article->slug) }}" wire:navigate>{{ $article->title }}</a>
        </h4>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $article->published_at?->diffForHumans() }}</p>
    </div>
</article>

@else
<article class="group glass-card rounded-2xl overflow-hidden card-hover animate-fade-in-up">
    <a href="{{ route('article', $article->slug) }}" wire:navigate class="block overflow-hidden aspect-video bg-gradient-to-br from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800 img-zoom-container">
        <img src="{{ $article->featured_image_url }}" alt="{{ $article->title }}" class="w-full h-full object-cover" loading="lazy">
    </a>
    <div class="p-4">
        <div class="flex items-center gap-2 mb-2 flex-wrap">
            @if($article->is_breaking)
                <span class="inline-flex items-center gap-1 bg-red-600 text-white text-xs font-bold px-2 py-0.5 rounded uppercase">
                    <span class="w-1 h-1 bg-white rounded-full animate-pulse"></span> Breaking
                </span>
            @endif
            @if($article->is_featured)
                <span class="bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 text-xs font-semibold px-2 py-0.5 rounded uppercase">Featured</span>
            @endif
            @if($article->category)
                <a href="{{ route('category', $article->category->slug) }}" wire:navigate class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline uppercase tracking-wide">{{ $article->category->name }}</a>
            @endif
        </div>
        <h3 class="font-bold text-gray-900 dark:text-white leading-snug mb-2 line-clamp-2 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
            <a href="{{ route('article', $article->slug) }}" wire:navigate>{{ $article->title }}</a>
        </h3>
        <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2 mb-3">{{ $article->excerpt_or_summary }}</p>
        <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
            <div class="flex items-center gap-1.5">
                <img src="{{ $article->author->avatar_url }}" alt="{{ $article->author->name }}" class="w-5 h-5 rounded-full object-cover">
                <a href="{{ route('author', $article->author->username ?? $article->author->id) }}" wire:navigate class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">{{ $article->author->name }}</a>
            </div>
            <div class="flex items-center gap-2">
                <time datetime="{{ $article->published_at?->toIso8601String() }}">{{ $article->published_at?->format('M d, Y') }}</time>
                <span>•</span>
                <span>{{ $article->reading_time }}m</span>
            </div>
        </div>
    </div>
</article>
@endif
