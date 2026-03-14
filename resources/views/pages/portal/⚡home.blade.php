<?php

use App\Models\Article;
use App\Models\Category;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Home')] class extends Component
{
    public string $activeCategory = 'all';

    public int $loadedCount = 12;

    public int $perPage = 9;

    public function setCategory(string $slug): void
    {
        $this->activeCategory = $slug;
        $this->loadedCount = $this->perPage;
    }

    public function loadMore(): void
    {
        $this->loadedCount += $this->perPage;
    }

    public function hasMoreArticles(): bool
    {
        $query = $this->getLatestQuery();

        return $query->count() > $this->loadedCount;
    }

    public function render()
    {
        $heroArticle = Article::published()
            ->featured()
            ->with(['author', 'category'])
            ->latest('published_at')
            ->first();

        if (! $heroArticle) {
            $heroArticle = Article::published()
                ->with(['author', 'category'])
                ->latest('published_at')
                ->first();
        }

        $trending = Article::published()
            ->with(['author', 'category'])
            ->popular()
            ->take(4)
            ->get();

        $latestArticles = $this->getLatestQuery()
            ->take($this->loadedCount)
            ->get();

        $totalLatestCount = $this->getLatestQuery()->count();

        $featuredCategories = Category::active()
            ->rootLevel()
            ->orderBy('sort_order')
            ->take(6)
            ->get();

        return $this->view(compact(
            'heroArticle',
            'trending',
            'latestArticles',
            'featuredCategories',
            'totalLatestCount',
        ))->layout('layouts.portal');
    }

    protected function getLatestQuery()
    {
        $query = Article::published()
            ->with(['author', 'category']);

        $heroArticle = Article::published()->featured()->latest('published_at')->first()
            ?? Article::published()->latest('published_at')->first();

        if ($heroArticle) {
            $query->where('id', '!=', $heroArticle->id);
        }

        if ($this->activeCategory !== 'all') {
            $category = Category::where('slug', $this->activeCategory)->first();
            if ($category) {
                $query->where('category_id', $category->id);
            }
        }

        return $query->latest('published_at');
    }
}; ?>

<div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            {{-- Main Content --}}
            <div class="lg:col-span-2 space-y-10">

                {{-- Hero Article --}}
                @if($heroArticle)
                    <section>
                        <x-portal.article-card :article="$heroArticle" variant="hero" />
                    </section>
                @endif

                {{-- Trending Section --}}
                @if($trending->isNotEmpty())
                    <section>
                        <div class="flex items-center gap-3 mb-5">
                            <div class="flex items-center gap-2">
                                <span class="w-1 h-6 bg-blue-600 rounded-full"></span>
                                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Trending Now</h2>
                            </div>
                            <svg class="w-5 h-5 text-amber-500 animate-pulse" fill="currentColor" viewBox="0 0 24 24"><path d="M13.5 .67s.74 2.65.74 4.8c0 2.06-1.35 3.73-3.41 3.73-2.07 0-3.63-1.67-3.63-3.73l.03-.36C5.21 7.51 4 10.62 4 14c0 4.42 3.58 8 8 8s8-3.58 8-8C20 8.61 17.41 3.8 13.5.67zM11.71 19c-1.78 0-3.22-1.4-3.22-3.14 0-1.62 1.05-2.76 2.81-3.12 1.77-.36 3.6-1.21 4.62-2.58.39 1.29.59 2.65.59 4.04 0 2.65-2.15 4.8-4.8 4.8z"/></svg>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach($trending as $article)
                                <x-portal.article-card :article="$article" />
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Latest News with Category Filter --}}
                <section>
                    <div class="flex items-center gap-3 mb-5">
                        <span class="w-1 h-6 bg-blue-600 rounded-full"></span>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">Latest News</h2>
                    </div>

                    {{-- Category Filter Tabs --}}
                    <div class="flex items-center gap-2 flex-wrap mb-6">
                        <button wire:click="setCategory('all')"
                            class="px-4 py-1.5 text-sm font-medium rounded-full transition-colors {{ $activeCategory === 'all' ? 'bg-blue-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-600' }}">
                            All
                        </button>
                        @foreach($featuredCategories as $cat)
                            <button wire:click="setCategory('{{ $cat->slug }}')"
                                class="px-4 py-1.5 text-sm font-medium rounded-full transition-colors {{ $activeCategory === $cat->slug ? 'bg-blue-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-600' }}">
                                {{ $cat->name }}
                            </button>
                        @endforeach
                    </div>

                    @if($latestArticles->isEmpty())
                        <div class="text-center py-16 text-gray-500 dark:text-gray-400">
                            <svg class="w-12 h-12 mx-auto mb-3 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                            <p>No articles found in this category.</p>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5" id="latest-articles">
                            @foreach($latestArticles as $index => $article)
                                <div style="animation-delay: {{ $index * 0.05 }}s" class="animate-fade-in-up">
                                    <x-portal.article-card :article="$article" />
                                </div>
                            @endforeach
                        </div>

                        {{-- Load More Button --}}
                        @if($totalLatestCount > $loadedCount)
                            <div class="mt-8 text-center">
                                <button
                                    wire:click="loadMore"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center gap-2 px-6 py-3 text-sm font-medium bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-xl hover:from-blue-500 hover:to-blue-600 transition-all duration-200 shadow-lg shadow-blue-500/20 hover:shadow-xl hover:shadow-blue-500/30 disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <span wire:loading.remove>Load More Articles</span>
                                    <span wire:loading>Loading...</span>
                                    <svg wire:loading.remove class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    <svg wire:loading class="w-4 h-4 spinner" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                </button>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                    Showing {{ $latestArticles->count() }} of {{ $totalLatestCount }} articles
                                </p>
                            </div>
                        @else
                            <p class="mt-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                Showing all {{ $totalLatestCount }} articles
                            </p>
                        @endif
                    @endif
                </section>

            </div>

            {{-- Sidebar --}}
            <div class="lg:col-span-1">
                <x-portal.sidebar />
            </div>

        </div>
    </div>
</div>
