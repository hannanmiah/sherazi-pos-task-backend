<div>
    @if($articles->isNotEmpty())
        <div class="bg-red-600 text-white py-1.5 overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-3">
                <span class="shrink-0 inline-flex items-center gap-1.5 bg-white text-red-600 text-xs font-bold px-2.5 py-1 rounded-md uppercase tracking-wide">
                    <span class="w-1.5 h-1.5 bg-red-600 rounded-full animate-pulse"></span>
                    Breaking
                </span>
                <div class="overflow-hidden flex-1">
                    <div class="flex gap-8 items-center animate-ticker whitespace-nowrap">
                        @foreach($articles as $article)
                            <a href="{{ route('article', $article->slug) }}" wire:navigate wire:key="ticker-article-{{ $article->id }}" class="text-sm hover:underline shrink-0">
                                {{ $article->title }}
                            </a>
                            @unless($loop->last)<span class="text-red-300 shrink-0">•</span>@endunless
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
