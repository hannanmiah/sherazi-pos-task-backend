<?php

use App\Models\Article;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Tags\Tag;

new #[Title('Tag')] class extends Component
{
    use WithPagination;

    #[Locked]
    public string $slug = '';

    #[Locked]
    public ?Tag $tag = null;

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        $this->tag = Tag::where('slug->en', $slug)->orWhere('slug', $slug)->firstOrFail();
    }

    public function render()
    {
        $articles = Article::published()
            ->withAnyTags([$this->tag->name], 'article')
            ->with(['author', 'category'])
            ->latest('published_at')
            ->paginate(12);

        return $this->view(compact('articles'))
            ->layout('layouts.portal')
            ->title('Tag: '.$this->tag->name.' - '.config('app.name'));
    }
}; ?>

<div>
    <div class="bg-gradient-to-r from-purple-600 to-purple-800 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <nav class="flex items-center gap-2 text-sm text-purple-200 mb-3" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-white transition-colors">Home</a>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span>Tags</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-white font-medium">{{ $tag->name }}</span>
            </nav>
            <div class="flex items-center gap-3">
                <svg class="w-8 h-8 text-purple-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                <h1 class="text-3xl font-bold">#{{ $tag->name }}</h1>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                @if($articles->isEmpty())
                    <div class="text-center py-20 text-gray-500 dark:text-gray-400">
                        <p class="font-medium">No articles found with this tag.</p>
                    </div>
                @else
                    <div class="flex items-center justify-between mb-5">
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            <strong class="text-gray-900 dark:text-white">{{ $articles->total() }}</strong> article{{ $articles->total() !== 1 ? 's' : '' }} tagged
                        </p>
                    </div>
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
