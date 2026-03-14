<?php

use App\Models\Article;
use App\Models\Bookmark;
use Livewire\Attributes\Reactive;
use Livewire\Component;

new class extends Component
{
    #[Reactive]
    public Article $article;

    public bool $isBookmarked = false;

    public function mount(): void
    {
        $this->isBookmarked = $this->article->isBookmarkedBy(auth()->id());
    }

    public function toggleBookmark(): void
    {
        if (! auth()->check()) {
            $this->redirect(route('login'));

            return;
        }

        $user = auth()->user();

        if ($this->isBookmarked) {
            Bookmark::query()
                ->where('user_id', $user->id)
                ->where('article_id', $this->article->id)
                ->delete();

            $this->isBookmarked = false;
            $this->dispatch('bookmark-removed', articleId: $this->article->id);

            return;
        }

        Bookmark::query()->create([
            'user_id' => $user->id,
            'article_id' => $this->article->id,
        ]);

        $this->isBookmarked = true;
        $this->dispatch('bookmark-added', articleId: $this->article->id);
    }
}; ?>

<button
    wire:click="toggleBookmark"
    wire:loading.attr="disabled"
    wire:target="toggleBookmark"
    @class([
        'inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg transition-all duration-200 disabled:opacity-60',
        'bg-pink-100 dark:bg-pink-900/30 text-pink-700 dark:text-pink-400 hover:bg-pink-200 dark:hover:bg-pink-900/50' => $isBookmarked,
        'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-600' => ! $isBookmarked,
    ])
    title="{{ $isBookmarked ? 'Remove from saved articles' : 'Save article for later' }}"
>
    <span wire:loading.remove wire:target="toggleBookmark" class="inline-flex items-center gap-1.5">
        <svg class="w-4 h-4 transition-transform duration-200 {{ $isBookmarked ? 'fill-current scale-110' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/>
        </svg>
        <span>{{ $isBookmarked ? 'Saved' : 'Save' }}</span>
    </span>

    <span wire:loading wire:target="toggleBookmark" class="inline-flex items-center gap-1.5">
        <svg class="w-4 h-4 spinner" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
        <span>Saving...</span>
    </span>
</button>
