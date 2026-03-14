@php
    $maxDepth = 2;
    $showReplies = $depth < $maxDepth;
@endphp

<div class="comment-item" style="margin-left: {{ $depth > 0 ? '3rem' : '0' }}">
    <div class="flex gap-3">
        <img src="{{ $comment->user->avatar_url }}" alt="{{ $comment->user->name }}" class="w-10 h-10 rounded-full object-cover ring-2 ring-gray-100 dark:ring-gray-700 flex-shrink-0">
        <div class="flex-1">
            <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <a href="{{ route('author', $comment->user->username ?? $comment->user->id) }}" wire:navigate class="font-semibold text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                                {{ $comment->user->name }}
                            </a>
                            @if($comment->user_id === $comment->article->user_id)
                                <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded-full">Author</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ $comment->created_at->diffForHumans() }}
                        </p>
                    </div>

                    @if(auth()->check() && (auth()->id() === $comment->user_id || auth()->user()->can('delete', $comment)))
                        <button wire:click="deleteComment({{ $comment->id }})" class="text-gray-400 hover:text-red-600 dark:hover:text-red-400 transition-colors p-1" title="Delete comment">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    @endif
                </div>

                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-wrap">{{ $comment->content }}</p>

                <div class="flex items-center gap-4 mt-3">
                    @if(auth()->check() && $showReplies)
                        <button wire:click="startReply({{ $comment->id }})" class="flex items-center gap-1.5 text-xs font-medium text-gray-500 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                            Reply
                        </button>
                    @endif

                    @if($comment->replies_count > 0)
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $comment->replies_count }} {{ str('reply')->plural($comment->replies_count) }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Replies --}}
            @if($showReplies && $comment->replies->isNotEmpty())
                <div class="mt-4 space-y-4">
                    @foreach($comment->replies->load('user') as $reply)
                        @if($reply->status === 'approved')
                            @include('livewire.partials.comment-item', ['comment' => $reply, 'depth' => $depth + 1])
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
