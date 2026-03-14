<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="{ darkMode: localStorage.getItem('darkMode') === 'true', mobileMenu: false, scrolled: false }" :class="{ 'dark': darkMode }" @scroll.window="scrolled = (window.pageYOffset > 20)">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Dynamic SEO --}}
    <title>{{ $seoTitle ?? trim($__env->yieldPushContent('seo_title')) ?: config('app.name', 'NewsPortal') }}</title>
    <meta name="description" content="{{ $seoDescription ?? trim($__env->yieldPushContent('seo_description')) ?: 'Your trusted source for the latest news and in-depth stories.' }}">

    {{-- Open Graph --}}
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $ogTitle ?? trim($__env->yieldPushContent('og_title')) ?: config('app.name') }}">
    <meta property="og:description" content="{{ $ogDescription ?? trim($__env->yieldPushContent('og_description')) ?: 'Your trusted source for the latest news.' }}">
    <meta property="og:image" content="{{ $ogImage ?? trim($__env->yieldPushContent('og_image')) ?: asset('images/og-default.jpg') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="{{ $ogType ?? trim($__env->yieldPushContent('og_type')) ?: 'website' }}">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $twitterTitle ?? trim($__env->yieldPushContent('twitter_title')) ?: config('app.name') }}">
    <meta name="twitter:description" content="{{ $twitterDescription ?? trim($__env->yieldPushContent('twitter_description')) ?: 'Your trusted source for the latest news.' }}">
    <meta name="twitter:image" content="{{ $twitterImage ?? trim($__env->yieldPushContent('twitter_image')) ?: asset('images/og-default.jpg') }}">

    <link rel="canonical" href="{{ $canonical ?? trim($__env->yieldPushContent('canonical')) ?: url()->current() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-950 text-gray-900 dark:text-gray-100 antialiased transition-colors duration-300 relative">
    {{-- Scroll Progress Indicator --}}
    <div class="fixed top-0 left-0 h-1 bg-gradient-to-r from-blue-500 to-purple-600 z-[60] transition-all duration-150 ease-out" style="width: 0%" :style="`width: ${(window.pageYOffset / (document.documentElement.scrollHeight - window.innerHeight)) * 100}%`"></div>

    {{-- Breaking News Ticker --}}
    @livewire('portal.breaking-news-ticker')

    {{-- Header --}}
    <header class="sticky top-0 z-50 transition-all duration-300" :class="scrolled ? 'bg-white/80 dark:bg-gray-800/80 backdrop-blur-xl backdrop-saturate-150 shadow-lg border-b border-gray-200/50 dark:border-gray-700/50' : 'bg-white/95 dark:bg-gray-800/95 backdrop-blur-md border-b border-gray-200/30 dark:border-gray-700/30'">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">

                {{-- Logo --}}
                <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2 shrink-0">
                    <span class="text-2xl font-black text-blue-600 dark:text-blue-400 tracking-tight">NEWS<span class="text-gray-900 dark:text-white">PORTAL</span></span>
                </a>

                {{-- Desktop Navigation --}}
                <nav class="hidden lg:flex items-center gap-1">
                    <a href="{{ route('home') }}" wire:navigate class="px-3 py-2 text-sm font-medium rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors {{ request()->routeIs('home') ? 'text-blue-600 dark:text-blue-400' : 'text-gray-700 dark:text-gray-300' }}">
                        Home
                    </a>
                    @foreach(\App\Models\Category::active()->rootLevel()->orderBy('sort_order')->with('children')->take(6)->get() as $category)
                        @if($category->children->count())
                            <div class="relative group">
                                <a href="{{ route('category', $category->slug) }}" wire:navigate class="flex items-center gap-1 px-3 py-2 text-sm font-medium rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors text-gray-700 dark:text-gray-300">
                                    {{ $category->name }}
                                    <svg class="w-3 h-3 transition-transform group-hover:rotate-180" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                </a>
                                <div class="absolute top-full left-0 pt-1 w-48 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-150 z-50">
                                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-100 dark:border-gray-700 py-2">
                                        @foreach($category->children as $child)
                                            <a href="{{ route('category', $child->slug) }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-gray-700 hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                                                {{ $child->name }}
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @else
                            <a href="{{ route('category', $category->slug) }}" wire:navigate class="px-3 py-2 text-sm font-medium rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors text-gray-700 dark:text-gray-300">
                                {{ $category->name }}
                            </a>
                        @endif
                    @endforeach
                </nav>

                {{-- Right Actions --}}
                <div class="flex items-center gap-2">
                    {{-- Search --}}
                    <a href="{{ route('search') }}" wire:navigate class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors text-gray-600 dark:text-gray-400" title="Search">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </a>

                    {{-- Dark Mode Toggle --}}
                    <button @click="darkMode = !darkMode; localStorage.setItem('darkMode', darkMode)" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors text-gray-600 dark:text-gray-400" title="Toggle dark mode">
                        <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                        <svg x-show="darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </button>

                    {{-- Admin Link --}}
                    @auth
                        <a href="{{ route('filament.admin.pages.dashboard') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Admin
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            Sign In
                        </a>
                    @endauth

                    {{-- Mobile Menu Button --}}
                    <button @click="mobileMenu = !mobileMenu" class="lg:hidden p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors text-gray-600 dark:text-gray-400">
                        <svg x-show="!mobileMenu" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <svg x-show="mobileMenu" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Mobile Menu --}}
        <div x-show="mobileMenu" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2" class="lg:hidden border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 py-3 px-4">
            <a href="{{ route('home') }}" wire:navigate class="block py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400">Home</a>
            @foreach(\App\Models\Category::active()->rootLevel()->orderBy('sort_order')->take(8)->get() as $category)
                <a href="{{ route('category', $category->slug) }}" wire:navigate class="block py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400">{{ $category->name }}</a>
            @endforeach
            <a href="{{ route('search') }}" wire:navigate class="block py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400">Search</a>
        </div>
    </header>

    {{-- Page Content --}}
    <main>
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="bg-gradient-to-br from-gray-900 via-gray-900 to-gray-950 dark:from-gray-950 dark:via-gray-900 dark:to-gray-950 text-gray-300 mt-16 border-t border-gray-800/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                {{-- Brand --}}
                <div class="lg:col-span-1">
                    <a href="{{ route('home') }}" wire:navigate class="text-2xl font-black text-white tracking-tight">NEWS<span class="text-blue-400">PORTAL</span></a>
                    <p class="mt-3 text-sm text-gray-400 leading-relaxed">Your trusted source for breaking news, in-depth analysis, and comprehensive coverage of the stories that matter.</p>
                    <div class="mt-4 flex items-center gap-3">
                        <a href="#" class="w-10 h-10 bg-gradient-to-br from-blue-600 to-blue-700 rounded-xl flex items-center justify-center hover:from-blue-500 hover:to-blue-600 transition-all duration-200 hover:scale-110 shadow-lg shadow-blue-500/20" aria-label="Facebook">
                            <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gradient-to-br from-sky-500 to-sky-600 rounded-xl flex items-center justify-center hover:from-sky-400 hover:to-sky-500 transition-all duration-200 hover:scale-110 shadow-lg shadow-sky-500/20" aria-label="Twitter">
                            <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gradient-to-br from-red-600 to-red-700 rounded-xl flex items-center justify-center hover:from-red-500 hover:to-red-600 transition-all duration-200 hover:scale-110 shadow-lg shadow-red-500/20" aria-label="YouTube">
                            <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                        </a>
                    </div>
                </div>

                {{-- Categories --}}
                <div>
                    <h3 class="text-white font-semibold text-sm uppercase tracking-wider mb-4">Categories</h3>
                    <ul class="space-y-2">
                        @foreach(\App\Models\Category::active()->rootLevel()->orderBy('sort_order')->take(6)->get() as $cat)
                            <li><a href="{{ route('category', $cat->slug) }}" wire:navigate class="text-sm text-gray-400 hover:text-white hover:translate-x-1 transition-all duration-200 inline-block">{{ $cat->name }}</a></li>
                        @endforeach
                    </ul>
                </div>

                {{-- Quick Links --}}
                <div>
                    <h3 class="text-white font-semibold text-sm uppercase tracking-wider mb-4">Quick Links</h3>
                    <ul class="space-y-2">
                        <li><a href="{{ route('home') }}" wire:navigate class="text-sm text-gray-400 hover:text-white hover:translate-x-1 transition-all duration-200 inline-block">Home</a></li>
                        <li><a href="{{ route('search') }}" wire:navigate class="text-sm text-gray-400 hover:text-white hover:translate-x-1 transition-all duration-200 inline-block">Search</a></li>
                        <li><a href="#" class="text-sm text-gray-400 hover:text-white hover:translate-x-1 transition-all duration-200 inline-block">About Us</a></li>
                        <li><a href="#" class="text-sm text-gray-400 hover:text-white hover:translate-x-1 transition-all duration-200 inline-block">Contact</a></li>
                        <li><a href="#" class="text-sm text-gray-400 hover:text-white hover:translate-x-1 transition-all duration-200 inline-block">Privacy Policy</a></li>
                        <li><a href="#" class="text-sm text-gray-400 hover:text-white hover:translate-x-1 transition-all duration-200 inline-block">Terms of Service</a></li>
                    </ul>
                </div>

                {{-- Newsletter --}}
                <div>
                    <h3 class="text-white font-semibold text-sm uppercase tracking-wider mb-4">Newsletter</h3>
                    <p class="text-sm text-gray-400 mb-3">Get the latest news delivered to your inbox.</p>
                    <livewire:newsletter-subscription />
                </div>
            </div>

            <div class="mt-10 pt-6 border-t border-gray-800 flex flex-col sm:flex-row items-center justify-between gap-3">
                <p class="text-xs text-gray-500">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
                <p class="text-xs text-gray-600 flex items-center gap-1">
                    <span>Built with</span>
                    <span class="text-red-500">❤</span>
                    <span>using</span>
                    <span class="gradient-text font-semibold">Laravel</span>
                    <span>&</span>
                    <span class="text-cyan-500 font-semibold">Livewire</span>
                </p>
            </div>
        </div>
    </footer>

    @livewireScripts
    @stack('scripts')
</body>
</html>
