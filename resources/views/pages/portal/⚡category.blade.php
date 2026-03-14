<?php

use App\Models\Article;
use App\Models\Category;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Category')] class extends Component
{
    use WithPagination;

    #[Locked]
    public string $slug = '';

    #[Locked]
    public ?Category $category = null;

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        $this->category = Category::where('slug', $slug)
            ->with(['parent', 'children'])
            ->firstOrFail();
    }

    public function render()
    {
        abort_if(! $this->category?->is_active, 404);

        $categoryIds = collect([$this->category->id])
            ->merge($this->category->children->pluck('id'))
            ->toArray();

        $articles = Article::published()
            ->whereIn('category_id', $categoryIds)
            ->with(['author', 'category'])
            ->latest('published_at')
            ->paginate(12);

        $ancestors = $this->category->ancestors ?? collect();

        return $this->view(compact('articles', 'ancestors'))
            ->layout('layouts.portal')
            ->title($this->category->meta_title ?? $this->category->name.' - '.config('app.name'));
    }
}; ?>

<div>
    {{-- Category Header --}}
    <div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            {{-- Breadcrumb --}}
            <nav class="flex items-center gap-2 text-sm text-blue-200 mb-3" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-white transition-colors">Home</a>
                @foreach($ancestors as $ancestor)
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    <a href="{{ route('category', $ancestor->slug) }}" class="hover:text-white transition-colors">{{ $ancestor->name }}</a>
                @endforeach
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-white font-medium">{{ $category->name }}</span>
            </nav>

            <h1 class="text-3xl sm:text-4xl font-bold">{{ $category->name }}</h1>
            @if($category->description)
                <p class="mt-2 text-blue-100 max-w-2xl">{{ $category->description }}</p>
            @endif
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        {{-- Subcategories --}}
        @if($category->children->isNotEmpty())
            <div class="mb-8">
                <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-3">Subcategories</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($category->children as $child)
                        <a href="{{ route('category', $child->slug) }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-full hover:border-blue-500 hover:text-blue-600 dark:hover:text-blue-400 transition-colors shadow-sm">
                            @if($child->color)
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ $child->color }}"></span>
                            @endif
                            {{ $child->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">

                @if($articles->isEmpty())
                    <div class="text-center py-20 text-gray-500 dark:text-gray-400">
                        <svg class="w-16 h-16 mx-auto mb-4 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                        <p class="font-medium">No articles yet in this category.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        @foreach($articles as $article)
                            <x-portal.article-card :article="$article" />
                        @endforeach
                    </div>
                    <div class="mt-8">{{ $articles->links() }}</div>
                @endif

            </div>
            <div class="lg:col-span-1">
                <x-portal.sidebar />
            </div>
        </div>

    </div>
</div>
