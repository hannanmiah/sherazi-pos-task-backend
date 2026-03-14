<?php

use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    public string $email = '';

    public string $name = '';

    public bool $subscribed = false;

    public string $message = '';

    public string $messageType = 'success';

    public function subscribe(): void
    {
        $validator = Validator::make(
            ['email' => $this->email, 'name' => $this->name],
            [
                'email' => 'required|email|max:255',
                'name' => 'nullable|string|max:255',
            ],
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $subscriber = NewsletterSubscriber::query()
            ->withTrashed()
            ->where('email', $this->email)
            ->first();

        if ($subscriber) {
            if ($subscriber->trashed()) {
                $subscriber->restore();
                $subscriber->update([
                    'subscribed_at' => now(),
                    'unsubscribed_at' => null,
                    'is_active' => true,
                ]);
                $this->message = 'Welcome back! You have been resubscribed to our newsletter.';
                $this->messageType = 'success';
            } elseif ($subscriber->isUnsubscribed()) {
                $subscriber->resubscribe();
                $this->message = 'Welcome back! You have been resubscribed to our newsletter.';
                $this->messageType = 'success';
            } elseif ($subscriber->isVerified()) {
                $this->message = 'You are already subscribed to our newsletter.';
                $this->messageType = 'info';
            } else {
                $this->message = 'A verification email has been sent to your email address. Please check your inbox.';
                $this->messageType = 'info';
            }
        } else {
            NewsletterSubscriber::query()->create([
                'email' => $this->email,
                'name' => blank($this->name) ? null : $this->name,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            $this->message = 'Thank you for subscribing! Please check your email to verify your subscription.';
            $this->messageType = 'success';
        }

        $this->subscribed = true;
        $this->reset('email', 'name');
    }

    public function resetForm(): void
    {
        $this->subscribed = false;
        $this->message = '';
        $this->resetValidation();
    }
}; ?>

<div>
    @if ($message !== '')
        <div @class([
            'rounded-xl border p-4 mb-4 flex items-start gap-3 shadow-lg',
            'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800 text-green-800 dark:text-green-300' => $messageType === 'success',
            'bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-300' => $messageType === 'info',
            'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800 text-red-800 dark:text-red-300' => $messageType === 'error',
        ]) role="alert">
            @if ($messageType === 'success')
                <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            @elseif ($messageType === 'info')
                <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
            @else
                <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-4a1 1 0 00-.894.553l-3 6A1 1 0 007 14h6a1 1 0 00.894-1.447l-3-6A1 1 0 0010 6zm0 2.236L11.382 12H8.618L10 8.236zM9 15a1 1 0 102 0 1 1 0 00-2 0z" clip-rule="evenodd"/></svg>
            @endif

            <div class="flex-1">
                <p class="text-sm font-medium">{{ $message }}</p>

                @if ($subscribed)
                    <button wire:click="resetForm" type="button" class="mt-2 text-sm underline hover:no-underline opacity-75 hover:opacity-100 transition-opacity">
                        Subscribe another email
                    </button>
                @endif
            </div>
        </div>
    @endif

    <form wire:submit="subscribe" class="flex flex-col gap-3">
        <div class="relative">
            <input
                id="newsletter-email"
                type="email"
                wire:model.live="email"
                placeholder=" "
                class="peer w-full px-4 py-3 text-sm bg-gray-800/50 dark:bg-gray-800/50 border border-gray-700/50 rounded-xl text-white placeholder-transparent focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200"
                wire:loading.attr="disabled"
                wire:target="subscribe"
                required
            >
            <label for="newsletter-email" class="absolute left-4 top-3 text-sm text-gray-500 transition-all duration-200 pointer-events-none peer-placeholder-shown:text-base peer-placeholder-shown:top-3.5 peer-placeholder-shown:text-gray-500 peer-focus:top-1 peer-focus:text-xs peer-focus:text-blue-500 peer-not-placeholder-shown:top-1 peer-not-placeholder-shown:text-xs peer-not-placeholder-shown:text-gray-400">
                Your email address
            </label>
        </div>

        @error('email')
            <p class="text-xs text-red-400">{{ $message }}</p>
        @enderror

        <button
            type="submit"
            @disabled(blank($email))
            wire:loading.attr="disabled"
            wire:target="subscribe"
            class="group relative w-full px-4 py-3 text-sm font-medium bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-xl hover:from-blue-500 hover:to-blue-600 transition-all duration-200 shadow-lg shadow-blue-500/20 hover:shadow-xl hover:shadow-blue-500/30 disabled:opacity-50 disabled:cursor-not-allowed overflow-hidden"
        >
            <span wire:loading.remove wire:target="subscribe" class="relative z-10 flex items-center justify-center gap-2">
                <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                Subscribe to Newsletter
            </span>
            <span wire:loading wire:target="subscribe" class="relative z-10 flex items-center justify-center gap-2">
                <svg class="w-4 h-4 spinner" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                Subscribing...
            </span>
        </button>

        <p class="text-xs text-gray-500 text-center">
            By subscribing, you agree to receive our newsletter. You can unsubscribe at any time.
        </p>
    </form>
</div>
