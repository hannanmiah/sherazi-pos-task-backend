<aside class="space-y-6">
    {{-- Popular Tags --}}
    <div class="glass-card rounded-2xl p-6 animate-fade-in-up" style="animation-delay: 0.1s">
        <h3 class="font-bold text-gray-900 dark:text-white text-sm uppercase tracking-wider mb-4 flex items-center gap-2">
            <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            Popular Tags
        </h3>
        <div class="flex flex-wrap gap-2">
            @foreach(\Spatie\Tags\Tag::withType('article')->take(20)->get() as $tag)
                <a href="{{ route('tag', $tag->slug) }}" wire:navigate class="inline-block px-3 py-1.5 text-xs font-medium bg-gradient-to-r from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-600 text-gray-700 dark:text-gray-300 rounded-full hover:from-blue-100 hover:to-blue-200 dark:hover:from-blue-900/50 dark:hover:to-blue-800/50 hover:text-blue-700 dark:hover:text-blue-400 transition-all duration-200 hover:scale-105">
                    #{{ $tag->name }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Categories --}}
    <div class="glass-card rounded-2xl p-6 animate-fade-in-up" style="animation-delay: 0.2s">
        <h3 class="font-bold text-gray-900 dark:text-white text-sm uppercase tracking-wider mb-4 flex items-center gap-2">
            <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
            Browse Categories
        </h3>
        <ul class="space-y-1">
            @foreach(\App\Models\Category::active()->rootLevel()->withCount(['articles' => fn($q) => $q->published()])->orderBy('sort_order')->take(8)->get() as $category)
                <li>
                    <a href="{{ route('category', $category->slug) }}" wire:navigate class="flex items-center justify-between py-2 px-3 text-sm text-gray-700 dark:text-gray-300 rounded-lg hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-200 group">
                        <span class="flex items-center gap-2">
                            @if($category->color)
                                <span class="w-2.5 h-2.5 rounded-full shadow-sm" style="background-color: {{ $category->color }}"></span>
                            @else
                                <span class="w-2.5 h-2.5 rounded-full bg-blue-500 shadow-sm shadow-blue-500/50"></span>
                            @endif
                            {{ $category->name }}
                        </span>
                        <span class="text-xs bg-gradient-to-r from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-600 group-hover:from-blue-100 group-hover:to-blue-200 dark:group-hover:from-blue-900/50 dark:group-hover:to-blue-800/50 text-gray-600 dark:text-gray-400 group-hover:text-blue-600 dark:group-hover:text-blue-400 px-2.5 py-0.5 rounded-full transition-all duration-200">{{ $category->articles_count }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Latest Articles --}}
    <div class="glass-card rounded-2xl p-6 animate-fade-in-up" style="animation-delay: 0.3s">
        <h3 class="font-bold text-gray-900 dark:text-white text-sm uppercase tracking-wider mb-4 flex items-center gap-2">
            <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Latest News
        </h3>
        <div class="space-y-4">
            @foreach(\App\Models\Article::published()->with(['author','category'])->latest('published_at')->take(5)->get() as $article)
                <x-portal.article-card :article="$article" variant="compact" />
            @endforeach
        </div>
    </div>
</aside>
