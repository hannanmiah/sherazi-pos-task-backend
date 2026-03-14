<?php

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Reactive;
use Livewire\Component;

new class extends Component
{
    #[Reactive]
    public Article $article;

    #[Locked]
    public ?int $replyingTo = null;

    public string $content = '';

    public bool $showForm = false;

    public function mount(): void
    {
        $this->showForm = Auth::check();
    }

    public function submitComment(): void
    {
        if (! Auth::check()) {
            $this->redirect(route('login'));

            return;
        }

        $this->validate([
            'content' => 'required|min:3|max:5000',
        ]);

        Comment::query()->create([
            'article_id' => $this->article->id,
            'user_id' => Auth::id(),
            'parent_id' => $this->replyingTo,
            'content' => $this->content,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'status' => 'pending',
        ]);

        $this->content = '';
        $this->replyingTo = null;
        $this->showForm = true;

        $this->dispatch('comment-submitted');
    }

    public function startReply(int $commentId): void
    {
        if (! Auth::check()) {
            $this->redirect(route('login'));

            return;
        }

        $this->replyingTo = $commentId;
        $this->content = '';
        $this->showForm = true;
    }

    public function cancelReply(): void
    {
        $this->replyingTo = null;
        $this->content = '';
    }

    public function deleteComment(int $commentId): void
    {
        $comment = Comment::query()->findOrFail($commentId);

        Gate::authorize('delete', $comment);

        $comment->delete();

        $this->dispatch('comment-deleted');
    }

    public function getCommentsProperty()
    {
        return Comment::query()
            ->forArticle($this->article->id)
            ->approved()
            ->topLevel()
            ->with(['user', 'replies.user', 'replies.replies.user'])
            ->latest()
            ->get();
    }

    public function getPendingCommentsCountProperty(): int
    {
        if (! Auth::check()) {
            return 0;
        }

        return Comment::query()
            ->forArticle($this->article->id)
            ->where('user_id', Auth::id())
            ->pending()
            ->count();
    }

    public function render()
    {
        return $this->view([
            'comments' => $this->comments,
            'pendingCount' => $this->pendingCommentsCount,
        ]);
    }
}; ?>

<div class="mt-12 animate-fade-in-up">
    <div class="flex items-center gap-3 mb-6">
        <span class="w-1 h-6 bg-blue-600 rounded-full"></span>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white">
            Comments ({{ $comments->count() }})
        </h2>
    </div>

    @if ($pendingCount > 0)
        <div class="mb-6 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <div>
                    <p class="text-sm font-medium text-amber-800 dark:text-amber-300">
                        You have {{ $pendingCount }} {{ str('comment')->plural($pendingCount) }} awaiting moderation.
                    </p>
                    <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">Comments are reviewed before being published.</p>
                </div>
            </div>
        </div>
    @endif

    @if (auth()->check())
        @if ($replyingTo)
            <div class="mb-6 p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm font-medium text-blue-700 dark:text-blue-300">Replying to a comment</span>
                    <button wire:click="cancelReply" type="button" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">Cancel</button>
                </div>
            </div>
        @endif

        <form wire:submit="submitComment" class="mb-8">
            <div class="flex gap-4">
                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-10 h-10 rounded-full object-cover ring-2 ring-blue-100 dark:ring-blue-900 flex-shrink-0">
                <div class="flex-1">
                    <textarea
                        wire:model.live.debounce.300ms="content"
                        placeholder="{{ $replyingTo ? 'Write your reply...' : 'Share your thoughts...' }}"
                        rows="3"
                        class="w-full px-4 py-3 text-sm bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-gray-900 dark:text-white placeholder-gray-500 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 resize-none transition-all duration-200"
                        required
                    ></textarea>
                    <div class="flex items-center justify-between mt-2">
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            <span class="font-medium">{{ strlen($content) }}</span>/5000 characters
                        </p>
                        <button
                            type="submit"
                            @disabled(blank(trim($content)))
                            wire:loading.attr="disabled"
                            wire:target="submitComment"
                            class="px-4 py-2 text-sm font-medium bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-xl hover:from-blue-500 hover:to-blue-600 transition-all duration-200 shadow-lg shadow-blue-500/20 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span wire:loading.remove wire:target="submitComment">{{ $replyingTo ? 'Post Reply' : 'Post Comment' }}</span>
                            <span wire:loading wire:target="submitComment">Submitting...</span>
                        </button>
                    </div>
                    @error('content')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </form>
    @else
        <div class="mb-8 p-6 text-center bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-200 dark:border-gray-700">
            <svg class="w-12 h-12 mx-auto text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
            <p class="text-gray-700 dark:text-gray-300 font-medium mb-2">Sign in to join the conversation</p>
            <a href="{{ route('login') }}" wire:navigate class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                Sign In
            </a>
        </div>
    @endif

    @if ($comments->isEmpty())
        <div class="text-center py-12">
            <svg class="w-16 h-16 mx-auto text-gray-300 dark:text-gray-700 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
            <p class="text-gray-600 dark:text-gray-400">No comments yet. Be the first to share your thoughts!</p>
        </div>
    @else
        <div class="space-y-6">
            @foreach ($comments as $comment)
                @include('livewire.partials.comment-item', ['comment' => $comment, 'depth' => 0])
            @endforeach
        </div>
    @endif
</div>
