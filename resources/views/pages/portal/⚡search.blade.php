<?php

use App\Models\Article;
use App\Models\Category;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Search')] class extends Component
{
    #[Url(as: 'q')]
    public string $query = '';

    #[Url]
    public ?string $category = null;

    #[Url]
    public ?string $author = null;

    #[Url]
    public ?string $tag = null;

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public string $sortBy = 'relevance';

    public bool $showFilters = false;

    public int $perPage = 12;

    public int $loadedCount = 0;

    public function mount(): void
    {
        $this->loadedCount = $this->perPage;
    }

    public function updatedQuery(): void
    {
        $this->loadedCount = $this->perPage;
    }

    public function updatedCategory(): void
    {
        $this->loadedCount = $this->perPage;
    }

    public function updatedAuthor(): void
    {
        $this->loadedCount = $this->perPage;
    }

    public function updatedSortBy(): void
    {
        $this->loadedCount = $this->perPage;
    }

    public function loadMore(): void
    {
        $this->loadedCount += $this->perPage;
    }

    public function clearFilters(): void
    {
        $this->category = null;
        $this->author = null;
        $this->tag = null;
        $this->dateFrom = null;
        $this->dateTo = null;
        $this->sortBy = 'relevance';
        $this->loadedCount = $this->perPage;
    }

    public function getCategoriesProperty()
    {
        return Cache::remember('categories.active', 3600, fn () => Category::active()->orderBy('name')->get());
    }

    public function hasMoreArticles(): bool
    {
        return $this->articles->total() > $this->loadedCount;
    }

    public function render()
    {
        $query = Article::published()
            ->with(['author', 'category', 'tags'])
            ->when(strlen($this->query) >= 2, function ($q) {
                $q->where(function ($inner) {
                    $inner->where('title', 'like', "%{$this->query}%")
                        ->orWhere('excerpt', 'like', "%{$this->query}%")
                        ->orWhere('content', 'like', "%{$this->query}%");
                });
            })
            ->when(strlen($this->query) < 2 && empty($this->category) && empty($this->author) && empty($this->tag), fn ($q) => $q->whereRaw('0=1'))
            ->when($this->category, function ($q) {
                $category = Category::where('slug', $this->category)->first();
                if ($category) {
                    $q->where('category_id', $category->id);
                }
            })
            ->when($this->author, function ($q) {
                $q->where('user_id', $this->author);
            })
            ->when($this->tag, function ($q) {
                $q->whereHas('tags', fn ($tq) => $tq->where('slug', $this->tag));
            })
            ->when($this->dateFrom, function ($q) {
                $q->where('published_at', '>=', $this->dateFrom);
            })
            ->when($this->dateTo, function ($q) {
                $q->where('published_at', '<=', $this->dateTo);
            });

        // Apply sorting
        $query = match ($this->sortBy) {
            'newest' => $query->latest('published_at'),
            'oldest' => $query->oldest('published_at'),
            'popular' => $query->orderByDesc('views_count'),
            'trending' => $query->where('published_at', '>=', now()->subDays(7))->orderByDesc('views_count'),
            default => $query->latest('published_at'), // relevance = latest for now
        };

        $articles = $query->paginate($this->loadedCount);

        return $this->view([
            'articles' => $articles,
            'categories' => $this->categories,
        ])
            ->layout('layouts.portal')
            ->title(($this->query ? 'Search: '.$this->query : 'Search').' - '.config('app.name'));
    }
}; ?>

<div>
    {{-- Hero Search Section --}}
    <div class="bg-gradient-to-br from-gray-900 via-blue-900 to-purple-900 text-white py-12">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 text-center">
            <h1 class="text-3xl sm:text-4xl font-bold mb-6 animate-fade-in-scale">Search Articles</h1>
            <div class="relative animate-fade-in-up" style="animation-delay: 0.1s">
                <input wire:model.live.debounce.400ms="query"
                    type="text"
                    placeholder="Search for news, topics, events..."
                    class="w-full px-5 py-4 pr-12 text-gray-900 bg-white rounded-2xl text-base focus:outline-none focus:ring-4 focus:ring-blue-400/50 shadow-2xl"
                    autofocus
                >
                <div class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <div wire:loading.delay class="absolute right-12 top-1/2 -translate-y-1/2">
                    <svg class="w-5 h-5 text-blue-400 spinner" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                </div>
            </div>

            {{-- Filter Toggle --}}
            <button wire:click="showFilters = !showFilters" class="mt-4 inline-flex items-center gap-2 px-4 py-2 text-sm font-medium bg-white/10 hover:bg-white/20 backdrop-blur-sm rounded-xl transition-all duration-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                {{ $showFilters ? 'Hide' : 'Show' }} Filters
                @if($category || $author || $tag || $dateFrom || $dateTo || $sortBy !== 'relevance')
                    <span class="w-2 h-2 bg-blue-400 rounded-full animate-pulse"></span>
                @endif
            </button>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            {{-- Filters Sidebar (when shown) --}}
            @if($showFilters)
                <div class="lg:col-span-1 order-2 lg:order-1 animate-fade-in-up">
                    <div class="glass-card rounded-2xl p-6 sticky top-24">
                        <div class="flex items-center justify-between mb-5">
                            <h3 class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                                Filters
                            </h3>
                            @if($category || $author || $tag || $dateFrom || $dateTo || $sortBy !== 'relevance')
                                <button wire:click="clearFilters" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">Clear all</button>
                            @endif
                        </div>

                        {{-- Sort By --}}
                        <div class="mb-5">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Sort By</label>
                            <select wire:model.live="sortBy" class="w-full px-3 py-2 text-sm bg-gray-100 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                                <option value="relevance">Relevance</option>
                                <option value="newest">Newest First</option>
                                <option value="oldest">Oldest First</option>
                                <option value="popular">Most Viewed</option>
                                <option value="trending">Trending (7 days)</option>
                            </select>
                        </div>

                        {{-- Category Filter --}}
                        <div class="mb-5">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Category</label>
                            <select wire:model.live="category" class="w-full px-3 py-2 text-sm bg-gray-100 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                                <option value="">All Categories</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Date Range --}}
                        <div class="mb-5">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Date Range</label>
                            <div class="space-y-2">
                                <input type="date" wire:model.live="dateFrom" class="w-full px-3 py-2 text-sm bg-gray-100 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                                <input type="date" wire:model.live="dateTo" class="w-full px-3 py-2 text-sm bg-gray-100 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            </div>
                        </div>

                        @if(auth()->check() && auth()->user()->can('viewAny', App\Models\User::class))
                            {{-- Author Filter (for admins) --}}
                            <div class="mb-5">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Author</label>
                                <select wire:model.live="author" class="w-full px-3 py-2 text-sm bg-gray-100 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                                    <option value="">All Authors</option>
                                    @foreach(App\Models\User::has('articles')->get() as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Results --}}
            <div class="{{ $showFilters ? 'lg:col-span-2 order-1 lg:order-2' : 'lg:col-span-3 order-1' }}">
                @if(strlen($query) < 2 && empty($category) && empty($author) && empty($tag))
                    <div class="text-center py-20 text-gray-500 dark:text-gray-400 animate-fade-in-scale">
                        <svg class="w-20 h-20 mx-auto mb-4 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <p class="font-medium text-xl">Start searching...</p>
                        <p class="text-sm mt-2 text-gray-400">Enter keywords, select filters, or explore our latest articles</p>
                    </div>
                @elseif($articles->isEmpty())
                    <div class="text-center py-20 text-gray-500 dark:text-gray-400 animate-fade-in-scale">
                        <svg class="w-20 h-20 mx-auto mb-4 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <p class="font-medium text-xl">No results found</p>
                        <p class="text-sm mt-2 text-gray-400">Try adjusting your filters or search terms</p>
                        @if($category || $author || $tag || $dateFrom || $dateTo)
                            <button wire:click="clearFilters" class="mt-4 inline-flex items-center gap-2 px-4 py-2 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                Clear Filters
                            </button>
                        @endif
                    </div>
                @else
                    <div class="flex items-center justify-between mb-6 animate-fade-in-up">
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $articles->total() }}</span>
                            result{{ $articles->total() !== 1 ? 's' : '' }}
                            @if($query)
                                for "<span class="text-blue-600 dark:text-blue-400 font-medium">{{ $query }}</span>"
                            @endif
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5" id="search-results">
                        @foreach($articles as $index => $article)
                            <div style="animation-delay: {{ $index * 0.05 }}s" class="animate-fade-in-up">
                                <x-portal.article-card :article="$article" />
                            </div>
                        @endforeach
                    </div>

                    {{-- Load More Button (Infinite Scroll) --}}
                    @if($this->hasMoreArticles())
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
                                Showing {{ $articles->count() }} of {{ $articles->total() }} results
                            </p>
                        </div>
                    @else
                        <p class="mt-8 text-center text-sm text-gray-500 dark:text-gray-400">
                            Showing all {{ $articles->total() }} results
                        </p>
                    @endif
                @endif
            </div>

            {{-- Sidebar (when filters not shown) --}}
            @if(!$showFilters)
                <div class="lg:col-span-1 order-2">
                    <x-portal.sidebar />
                </div>
            @endif

        </div>
    </div>
</div>
