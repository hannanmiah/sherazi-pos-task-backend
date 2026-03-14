<?php

use App\Models\User;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Author')] class extends Component
{
    use WithPagination;

    #[Locked]
    public User $author;

    public function mount(string $username): void
    {
        $this->author = User::where('username', $username)
            ->orWhere('id', $username)
            ->firstOrFail();
    }

    public function render()
    {
        $articles = $this->author->articles()
            ->published()
            ->with(['category'])
            ->latest('published_at')
            ->paginate(12);

        $articleCount = $this->author->articles()->published()->count();
        $totalViews = $this->author->articles()->published()->sum('views_count');

        return $this->view(compact('articles', 'articleCount', 'totalViews'))
            ->layout('layouts.portal')
            ->title($this->author->name.' - '.config('app.name'));
    }
}; ?>

<div>
    {{-- Author Header --}}
    <div class="bg-gradient-to-r from-slate-800 to-slate-900 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6">
                <img src="{{ $author->avatar_url }}" alt="{{ $author->name }}" class="w-24 h-24 rounded-full object-cover ring-4 ring-white/20 shrink-0">
                <div class="text-center sm:text-left">
                    <h1 class="text-2xl sm:text-3xl font-bold">{{ $author->name }}</h1>
                    <p class="text-blue-400 font-medium mt-1">
                        {{ $author->getRoleNames()->first() ? ucfirst($author->getRoleNames()->first()) : 'Contributor' }}
                    </p>
                    @if($author->bio)
                        <p class="text-gray-300 mt-2 max-w-2xl text-sm leading-relaxed">{{ $author->bio }}</p>
                    @endif
                    <div class="flex items-center gap-6 mt-4 justify-center sm:justify-start">
                        <div class="text-center">
                            <p class="text-2xl font-bold">{{ $articleCount }}</p>
                            <p class="text-xs text-gray-400 uppercase tracking-wider">Articles</p>
                        </div>
                        <div class="w-px h-10 bg-white/20"></div>
                        <div class="text-center">
                            <p class="text-2xl font-bold">{{ number_format($totalViews) }}</p>
                            <p class="text-xs text-gray-400 uppercase tracking-wider">Total Views</p>
                        </div>
                        @if($author->twitter || $author->linkedin || $author->website)
                            <div class="w-px h-10 bg-white/20"></div>
                            <div class="flex items-center gap-2">
                                @if($author->twitter)
                                    <a href="https://twitter.com/{{ $author->twitter }}" target="_blank" class="w-8 h-8 bg-white/10 hover:bg-white/20 rounded-lg flex items-center justify-center transition-colors">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                                    </a>
                                @endif
                                @if($author->linkedin)
                                    <a href="{{ $author->linkedin }}" target="_blank" class="w-8 h-8 bg-white/10 hover:bg-white/20 rounded-lg flex items-center justify-center transition-colors">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                                    </a>
                                @endif
                                @if($author->website)
                                    <a href="{{ $author->website }}" target="_blank" class="w-8 h-8 bg-white/10 hover:bg-white/20 rounded-lg flex items-center justify-center transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                @if($articles->isEmpty())
                    <div class="text-center py-20 text-gray-500 dark:text-gray-400">
                        <p class="font-medium">No published articles yet.</p>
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
