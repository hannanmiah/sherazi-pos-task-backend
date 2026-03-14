<?php

use App\Models\Article;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Article')] class extends Component
{
    #[Locked]
    public Article $article;

    public function mount(string $slug): void
    {
        $this->article = Article::published()
            ->with(['author', 'category.parent', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        $this->article->incrementViews();
    }

    public function render()
    {
        $related = Article::published()
            ->where('id', '!=', $this->article->id)
            ->where(function ($q) {
                $q->where('category_id', $this->article->category_id)
                    ->orWhereHas('tags', fn ($tq) => $tq->whereIn('id', $this->article->tags->pluck('id')));
            })
            ->with(['author', 'category'])
            ->latest('published_at')
            ->take(4)
            ->get();

        $seoTitle = ($this->article->meta_title ?? $this->article->title).' - '.config('app.name');

        return $this->view(compact('related'))
            ->layout('layouts.portal', [
                'seoTitle' => $seoTitle,
                'seoDescription' => $this->article->meta_description ?? $this->article->excerpt_or_summary,
                'ogTitle' => $this->article->meta_title ?? $this->article->title,
                'ogDescription' => $this->article->meta_description ?? $this->article->excerpt_or_summary,
                'ogImage' => $this->article->featured_image_url,
                'ogType' => 'article',
                'twitterTitle' => $this->article->meta_title ?? $this->article->title,
                'twitterDescription' => $this->article->meta_description ?? $this->article->excerpt_or_summary,
                'twitterImage' => $this->article->featured_image_url,
                'canonical' => request()->url(),
            ])
            ->title($seoTitle);
    }
}; ?>

<div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">

            {{-- Article Main --}}
            <article class="lg:col-span-2">

                {{-- Breadcrumb --}}
                <nav class="flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400 mb-5" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" wire:navigate class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">Home</a>
                    @if($article->category)
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        @if($article->category->parent)
                            <a href="{{ route('category', $article->category->parent->slug) }}" wire:navigate class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">{{ $article->category->parent->name }}</a>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        @endif
                        <a href="{{ route('category', $article->category->slug) }}" wire:navigate class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">{{ $article->category->name }}</a>
                    @endif
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    <span class="text-gray-800 dark:text-gray-200 truncate max-w-xs">{{ $article->title }}</span>
                </nav>

                {{-- Badges --}}
                <div class="flex items-center gap-2 mb-4 flex-wrap">
                    @if($article->is_breaking)
                        <span class="inline-flex items-center gap-1.5 bg-red-600 text-white text-xs font-bold px-3 py-1 rounded-md uppercase">
                            <span class="w-1.5 h-1.5 bg-white rounded-full animate-pulse"></span> Breaking News
                        </span>
                    @endif
                    @if($article->is_featured)
                        <span class="bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 text-xs font-bold px-3 py-1 rounded-md uppercase">Featured</span>
                    @endif
                    @if($article->category)
                        <a href="{{ route('category', $article->category->slug) }}" wire:navigate class="bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 text-xs font-bold px-3 py-1 rounded-md uppercase hover:bg-blue-200 dark:hover:bg-blue-900/50 transition-colors">
                            {{ $article->category->name }}
                        </a>
                    @endif
                </div>

                {{-- Title --}}
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-gray-900 dark:text-white leading-tight mb-4">
                    {{ $article->title }}
                </h1>

                {{-- Excerpt --}}
                @if($article->excerpt)
                    <p class="text-lg text-gray-600 dark:text-gray-300 leading-relaxed mb-6 font-medium border-l-4 border-blue-500 pl-4">
                        {{ $article->excerpt }}
                    </p>
                @endif

                {{-- Meta bar --}}
                <div class="flex items-center justify-between flex-wrap gap-4 py-4 border-y border-gray-200 dark:border-gray-700 mb-6">
                    <div class="flex items-center gap-3">
                        <img src="{{ $article->author->avatar_url }}" alt="{{ $article->author->name }}" class="w-10 h-10 rounded-full object-cover ring-2 ring-blue-100 dark:ring-blue-900">
                        <div>
                            <a href="{{ route('author', $article->author->username ?? $article->author->id) }}" wire:navigate class="font-semibold text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition-colors block leading-none">
                                {{ $article->author->name }}
                            </a>
                            <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400 mt-1">
                                <time datetime="{{ $article->published_at?->toIso8601String() }}">{{ $article->published_at?->format('F j, Y') }}</time>
                                <span>•</span>
                                <span>{{ $article->reading_time }} min read</span>
                                <span>•</span>
                                <span>{{ number_format($article->views_count) }} views</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        {{-- Bookmark Button --}}
                        <livewire:bookmark-button :article="$article" />

                        {{-- Social Share --}}
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-gray-500 dark:text-gray-400 font-medium hidden sm:inline">Share:</span>
                        @php $shareUrl = urlencode(request()->url()); $shareTitle = urlencode($article->title); @endphp
                        <a href="https://twitter.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareTitle }}" target="_blank" rel="noopener" class="w-8 h-8 bg-black rounded-lg flex items-center justify-center hover:opacity-80 transition-opacity" aria-label="Share on X">
                            <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener" class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center hover:opacity-80 transition-opacity" aria-label="Share on Facebook">
                            <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                        <a href="https://www.linkedin.com/shareArticle?mini=true&url={{ $shareUrl }}&title={{ $shareTitle }}" target="_blank" rel="noopener" class="w-8 h-8 bg-blue-700 rounded-lg flex items-center justify-center hover:opacity-80 transition-opacity" aria-label="Share on LinkedIn">
                            <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                        </a>
                        <a href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}" target="_blank" rel="noopener" class="w-8 h-8 bg-green-500 rounded-lg flex items-center justify-center hover:opacity-80 transition-opacity" aria-label="Share on WhatsApp">
                            <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        </a>
                    </div>
                </div>

                {{-- Featured Image --}}
                @if($article->getFirstMedia('featured_image'))
                    <figure class="mb-8 rounded-xl overflow-hidden">
                        <img src="{{ $article->featured_image_url }}" alt="{{ $article->title }}" class="w-full h-auto max-h-[500px] object-cover">
                    </figure>
                @endif

                {{-- Article Content --}}
                <div class="prose prose-lg dark:prose-invert max-w-none
                    prose-headings:font-bold prose-headings:text-gray-900 dark:prose-headings:text-white
                    prose-a:text-blue-600 dark:prose-a:text-blue-400 prose-a:no-underline hover:prose-a:underline
                    prose-blockquote:border-blue-500 prose-blockquote:bg-blue-50 dark:prose-blockquote:bg-blue-900/20 prose-blockquote:rounded-r-lg prose-blockquote:py-1
                    prose-img:rounded-xl prose-img:shadow-md
                    prose-code:bg-gray-100 dark:prose-code:bg-gray-800 prose-code:rounded prose-code:px-1.5 prose-code:py-0.5">
                    {!! $article->content !!}
                </div>

                {{-- Tags --}}
                @if($article->tags->isNotEmpty())
                    <div class="mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-300 mr-2">Tags:</span>
                        @foreach($article->tags as $tag)
                            <a href="{{ route('tag', $tag->slug) }}" wire:navigate class="inline-block mr-2 mb-2 px-3 py-1 text-sm bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full hover:bg-blue-100 dark:hover:bg-blue-900/30 hover:text-blue-700 dark:hover:text-blue-400 transition-colors">
                                #{{ $tag->name }}
                            </a>
                        @endforeach
                    </div>
                @endif

                {{-- Author Card --}}
                <div class="mt-8 p-6 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-200 dark:border-gray-700">
                    <div class="flex items-start gap-4">
                        <img src="{{ $article->author->avatar_url }}" alt="{{ $article->author->name }}" class="w-16 h-16 rounded-full object-cover ring-2 ring-blue-200 dark:ring-blue-800 shrink-0">
                        <div class="flex-1 min-w-0">
                            <h3 class="font-bold text-gray-900 dark:text-white">
                                <a href="{{ route('author', $article->author->username ?? $article->author->id) }}" wire:navigate class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                                    {{ $article->author->name }}
                                </a>
                            </h3>
                            <p class="text-xs text-blue-600 dark:text-blue-400 font-medium mb-2">
                                {{ $article->author->getRoleNames()->first() ? ucfirst($article->author->getRoleNames()->first()) : 'Contributor' }}
                            </p>
                            @if($article->author->bio)
                                <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">{{ $article->author->bio }}</p>
                            @endif
                            <div class="flex items-center gap-3 mt-3">
                                @if($article->author->twitter)
                                    <a href="https://twitter.com/{{ $article->author->twitter }}" target="_blank" class="text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors" aria-label="Twitter">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                                    </a>
                                @endif
                                @if($article->author->linkedin)
                                    <a href="{{ $article->author->linkedin }}" target="_blank" class="text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors" aria-label="LinkedIn">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                                    </a>
                                @endif
                                @if($article->author->website)
                                    <a href="{{ $article->author->website }}" target="_blank" class="text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors" aria-label="Website">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Comments Section --}}
                <livewire:article-comments :article="$article" />

                {{-- Related Articles --}}
                @if($related->isNotEmpty())
                    <div class="mt-10">
                        <div class="flex items-center gap-2 mb-5">
                            <span class="w-1 h-6 bg-blue-600 rounded-full"></span>
                            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Related Articles</h2>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach($related as $relatedArticle)
                                <x-portal.article-card :article="$relatedArticle" />
                            @endforeach
                        </div>
                    </div>
                @endif

            </article>

            {{-- Sidebar --}}
            <div class="lg:col-span-1">
                <div class="sticky top-24">
                    <x-portal.sidebar />
                </div>
            </div>
        </div>
    </div>
</div>
