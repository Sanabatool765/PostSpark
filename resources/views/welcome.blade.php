<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'PostSpark') }} — AI Social Media Posts in Seconds</title>
        <meta name="description" content="PostSpark writes scroll-stopping social media posts for Instagram, LinkedIn, Twitter and Facebook in seconds. Pick a tone, describe your topic, and get ready-to-post variations instantly.">

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased font-sans text-gray-900 bg-white" x-data="{ mobileMenuOpen: false }">

        {{-- Navigation --}}
        <header class="sticky top-0 z-50 bg-white/80 backdrop-blur border-b border-gray-100">
            <div class="max-w-7xl mx-auto px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <a href="/" class="flex items-center gap-2">
                        <x-brand-mark class="size-9 rounded-xl" />
                        <span class="text-lg font-bold tracking-tight">PostSpark</span>
                    </a>

                    <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-gray-600">
                        <a href="#features" class="hover:text-gray-900 transition">Features</a>
                        <a href="#how-it-works" class="hover:text-gray-900 transition">How it works</a>
                        <a href="#pricing" class="hover:text-gray-900 transition">Pricing</a>
                    </nav>

                    <div class="hidden md:flex items-center gap-3">
                        @auth
                            <a href="{{ url('/dashboard') }}" wire:navigate
                               class="px-4 py-2 text-sm font-semibold rounded-xl bg-gradient-to-r from-red-600 to-pink-600 text-white hover:from-red-700 hover:to-pink-700 transition">
                                Go to Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="px-4 py-2 text-sm font-semibold text-gray-700 hover:text-gray-900 transition">
                                Log in
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}"
                                   class="px-4 py-2 text-sm font-semibold rounded-xl bg-gradient-to-r from-red-600 to-pink-600 text-white hover:from-red-700 hover:to-pink-700 transition shadow-sm shadow-red-600/20">
                                    Start Free →
                                </a>
                            @endif
                        @endauth
                    </div>

                    {{-- Mobile toggle --}}
                    <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden p-2 -mr-2 text-gray-600">
                        <svg x-show="!mobileMenuOpen" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" /></svg>
                        <svg x-show="mobileMenuOpen" x-cloak class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                {{-- Mobile menu --}}
                <div x-show="mobileMenuOpen" x-cloak class="md:hidden pb-4 space-y-1">
                    <a href="#features" @click="mobileMenuOpen = false" class="block px-2 py-2 text-sm font-medium text-gray-600">Features</a>
                    <a href="#how-it-works" @click="mobileMenuOpen = false" class="block px-2 py-2 text-sm font-medium text-gray-600">How it works</a>
                    <a href="#pricing" @click="mobileMenuOpen = false" class="block px-2 py-2 text-sm font-medium text-gray-600">Pricing</a>
                    <div class="flex gap-3 px-2 pt-3">
                        @auth
                            <a href="{{ url('/dashboard') }}" wire:navigate class="flex-1 text-center px-4 py-2 text-sm font-semibold rounded-xl bg-gradient-to-r from-red-600 to-pink-600 text-white">Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="flex-1 text-center px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 text-gray-700">Log in</a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="flex-1 text-center px-4 py-2 text-sm font-semibold rounded-xl bg-gradient-to-r from-red-600 to-pink-600 text-white">Start Free</a>
                            @endif
                        @endauth
                    </div>
                </div>
            </div>
        </header>

        {{-- Hero --}}
        <section class="relative overflow-hidden bg-white">
            {{-- Single subtle corner accent — not a full-section wash --}}
            <div class="pointer-events-none absolute -top-32 -right-32 -z-10 size-[26rem] rounded-full bg-gradient-to-br from-red-200/40 to-pink-200/40 blur-3xl"></div>

            <div class="max-w-4xl mx-auto px-6 lg:px-8 pt-20 pb-16 lg:pt-28 lg:pb-20 text-center">
                <span class="inline-flex items-center gap-2 rounded-full bg-red-50 text-red-700 text-xs font-semibold px-3 py-1.5 ring-1 ring-red-100 animate-fade-in-up">
                    ✨ AI-powered content, ready in seconds
                </span>

                <h1 class="mt-6 text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-gray-900 animate-fade-in-up [animation-delay:100ms]">
                    Never stare at a
                    <span class="bg-gradient-to-r from-red-600 to-pink-600 bg-clip-text text-transparent">blank caption box</span>
                    again
                </h1>

                <p class="mt-6 text-lg text-gray-600 max-w-2xl mx-auto animate-fade-in-up [animation-delay:200ms]">
                    Describe what you want to post, pick a tone and platform, and PostSpark generates polished, ready-to-publish captions and hashtags for Instagram, LinkedIn, Twitter and Facebook — instantly.
                </p>

                <div class="mt-8 flex flex-wrap items-center justify-center gap-4 animate-fade-in-up [animation-delay:300ms]">
                    @auth
                        <a href="{{ url('/dashboard') }}" wire:navigate
                           class="px-6 py-3 rounded-xl bg-gradient-to-r from-red-600 to-pink-600 text-white font-semibold hover:from-red-700 hover:to-pink-700 transition shadow-lg shadow-red-600/20">
                            Go to Dashboard →
                        </a>
                    @else
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                               class="px-6 py-3 rounded-xl bg-gradient-to-r from-red-600 to-pink-600 text-white font-semibold hover:from-red-700 hover:to-pink-700 transition shadow-lg shadow-red-600/20">
                                Start Generating Free →
                            </a>
                        @endif
                        <a href="#how-it-works" class="px-6 py-3 rounded-xl font-semibold text-gray-700 hover:text-gray-900 transition">
                            See how it works
                        </a>
                    @endauth
                </div>

                <div class="mt-8 flex items-center justify-center gap-6 text-sm text-gray-500 animate-fade-in-up [animation-delay:400ms]">
                    <div class="flex items-center gap-1.5">
                        <svg class="size-4 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/></svg>
                        No credit card required
                    </div>
                    <div class="flex items-center gap-1.5">
                        <svg class="size-4 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/></svg>
                        Free credits to start
                    </div>
                </div>
            </div>

            {{-- Platform strip --}}
            <div class="max-w-5xl mx-auto px-6 lg:px-8 pb-20 lg:pb-24">
                <div class="pt-10 border-t border-gray-100">
                    <p class="text-center text-sm font-medium text-gray-500 mb-6">Write posts tailored for every platform</p>
                    <div class="flex flex-wrap justify-center gap-x-10 gap-y-4 text-gray-400 font-semibold text-sm">
                        <span>Instagram</span>
                        <span>LinkedIn</span>
                        <span>Twitter / X</span>
                        <span>Facebook</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Features --}}
        <section id="features" class="py-24 lg:py-32 bg-gray-50 border-t border-gray-100">
            <div class="max-w-7xl mx-auto px-6 lg:px-8">
                <div class="max-w-2xl mx-auto text-center">
                    <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-gray-900">Everything you need to post consistently</h2>
                    <p class="mt-4 text-lg text-gray-600">From first draft to publish-ready, PostSpark handles the busywork so you can focus on your message.</p>
                </div>

                <div class="mt-16 grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ([
                        [
                            'title' => 'Instant AI generation',
                            'desc' => 'Describe your topic in a sentence and get multiple ready-to-post variations in seconds.',
                            'path' => 'M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z',
                        ],
                        [
                            'title' => '8 tones to match your voice',
                            'desc' => 'Professional, witty, bold, inspirational and more — every post sounds like you.',
                            'path' => 'M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 01-.825-.242m9.345-8.334a2.126 2.126 0 00-.476-.095 48.64 48.64 0 00-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0011.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155a48.62 48.62 0 003.14-.28',
                        ],
                        [
                            'title' => 'Built for every platform',
                            'desc' => 'Optimized copy and hashtags for Instagram, LinkedIn, Twitter and Facebook.',
                            'path' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z',
                        ],
                        [
                            'title' => 'Quick-start templates',
                            'desc' => 'Jump-start common post types — launches, promotions, tips and more.',
                            'path' => 'M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.376H9.375a1.125 1.125 0 01-1.125-1.125v-9.25',
                        ],
                        [
                            'title' => 'Edit and regenerate freely',
                            'desc' => 'Tweak any variation inline or regenerate until it feels exactly right.',
                            'path' => 'M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L15.812 5.487m1.05-1.05l3.65 3.65m-3.65-3.65L6.832 15.82',
                        ],
                        [
                            'title' => 'Save and revisit',
                            'desc' => 'Keep your favorite posts and full generation history in one place.',
                            'path' => 'M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z',
                        ],
                    ] as $feature)
                        <div class="group rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-100 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-red-100">
                            <div class="flex size-12 items-center justify-center rounded-2xl bg-gradient-to-br from-red-500 to-pink-500 text-white shadow-md shadow-red-200 mb-4 transition-transform duration-300 group-hover:scale-105">
                                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['path'] }}" />
                                </svg>
                            </div>
                            <h3 class="font-semibold text-gray-900">{{ $feature['title'] }}</h3>
                            <p class="mt-2 text-sm text-gray-600 leading-relaxed">{{ $feature['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- How it works --}}
        <section id="how-it-works" class="py-24 lg:py-32 bg-white border-t border-gray-100">
            <div class="max-w-7xl mx-auto px-6 lg:px-8">
                <div class="max-w-2xl mx-auto text-center">
                    <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-gray-900">From idea to post in three steps</h2>
                </div>

                <div class="mt-16 relative">
                    <div class="hidden md:block absolute top-5 left-[16.6%] right-[16.6%] border-t-2 border-dashed border-red-200" aria-hidden="true"></div>

                    <div class="relative grid md:grid-cols-3 gap-10">
                        @foreach ([
                            ['n' => '1', 'title' => 'Describe your topic', 'desc' => 'Tell PostSpark what you want to post about, or start from a ready-made template.'],
                            ['n' => '2', 'title' => 'Pick tone & platform', 'desc' => 'Choose the voice and the platform you\'re posting to, and let the AI do the rest.'],
                            ['n' => '3', 'title' => 'Generate, tweak & post', 'desc' => 'Get multiple variations, edit or regenerate, then copy and publish anywhere.'],
                        ] as $step)
                            <div class="relative text-center md:text-left">
                                <span class="relative z-10 inline-flex size-10 items-center justify-center rounded-full bg-gradient-to-br from-red-500 to-pink-600 text-white font-bold shadow-md shadow-red-200">
                                    {{ $step['n'] }}
                                </span>
                                <h3 class="mt-4 text-lg font-semibold text-gray-900">{{ $step['title'] }}</h3>
                                <p class="mt-2 text-sm text-gray-600 leading-relaxed">{{ $step['desc'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- Pricing --}}
        <section id="pricing" class="py-24 lg:py-32 bg-gray-50 border-t border-gray-100">
            <div class="max-w-7xl mx-auto px-6 lg:px-8">
                <div class="max-w-2xl mx-auto text-center">
                    <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-gray-900">Simple, pay-as-you-go credits</h2>
                    <p class="mt-4 text-lg text-gray-600">Every generation uses one credit. Buy a pack whenever you need more — no subscriptions, no expiry.</p>
                </div>

                <div class="mt-16 grid md:grid-cols-3 gap-6 max-w-4xl mx-auto md:items-center">
                    @foreach ([
                        ['name' => 'Starter', 'credits' => 50, 'price' => 500, 'popular' => false],
                        ['name' => 'Popular', 'credits' => 200, 'price' => 1500, 'popular' => true],
                        ['name' => 'Pro', 'credits' => 500, 'price' => 3000, 'popular' => false],
                    ] as $pack)
                        <div class="relative rounded-2xl bg-white p-8 transition duration-300 hover:-translate-y-1 {{ $pack['popular'] ? 'shadow-2xl shadow-red-200 ring-2 ring-red-600 md:scale-105 z-10' : 'shadow-sm ring-1 ring-gray-100 hover:shadow-lg' }}">
                            @if ($pack['popular'])
                                <div class="absolute inset-x-0 top-0 h-1.5 rounded-t-2xl bg-gradient-to-r from-red-500 via-pink-500 to-red-500"></div>
                                <span class="absolute -top-3 left-1/2 -translate-x-1/2 bg-gradient-to-r from-red-600 to-pink-600 text-white text-xs font-semibold px-3 py-1 rounded-full shadow-md shadow-red-300">
                                    ✨ Most Popular
                                </span>
                            @endif

                            <h3 class="font-semibold text-gray-900">{{ $pack['name'] }}</h3>
                            <p class="mt-4 flex items-baseline gap-1">
                                <span class="text-3xl font-extrabold text-gray-900">Rs {{ number_format($pack['price']) }}</span>
                            </p>
                            <p class="mt-1 text-sm text-gray-500">{{ $pack['credits'] }} credits</p>

                            @if ($pack['popular'])
                                <ul class="mt-5 space-y-2 text-sm text-gray-600">
                                    @foreach (['All 4 platforms', 'Priority generation', 'Credits never expire'] as $perk)
                                        <li class="flex items-center gap-2">
                                            <svg class="size-4 text-red-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                            </svg>
                                            {{ $perk }}
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <a href="{{ Route::has('register') ? route('register') : url('/dashboard') }}"
                               class="mt-6 block text-center px-4 py-2.5 rounded-xl font-semibold transition {{ $pack['popular'] ? 'bg-gradient-to-r from-red-600 to-pink-600 text-white hover:from-red-700 hover:to-pink-700 shadow-md shadow-red-600/20' : 'border border-gray-300 text-gray-700 hover:bg-gray-50' }}">
                                Get Started
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Final CTA --}}
        <section class="py-20 lg:py-24 bg-white border-t border-gray-100">
            <div class="max-w-4xl mx-auto px-6 lg:px-8">
                <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-red-600 to-pink-600 px-8 py-16 lg:py-20 text-center shadow-xl">
                    {{-- Decorative glow — isolated behind text, opacity never touches the copy --}}
                    <div class="pointer-events-none absolute -top-16 -right-16 size-64 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 -left-10 size-72 rounded-full bg-black/10 blur-3xl"></div>

                    <div class="relative">
                        <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white">Ready to post something great?</h2>
                        <p class="mt-4 text-lg text-red-50 max-w-xl mx-auto">Join PostSpark and turn your next idea into a ready-to-publish post in under a minute.</p>

                        <div class="mt-8">
                            @auth
                                <a href="{{ url('/dashboard') }}" wire:navigate
                                   class="inline-block px-6 py-3 rounded-xl bg-white text-red-600 font-semibold hover:bg-red-50 transition shadow-lg">
                                    Go to Dashboard →
                                </a>
                            @else
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}"
                                       class="inline-block px-6 py-3 rounded-xl bg-white text-red-600 font-semibold hover:bg-red-50 transition shadow-lg">
                                        Start Generating Free →
                                    </a>
                                @endif
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Footer --}}
        <footer class="border-t border-gray-100">
            <div class="max-w-7xl mx-auto px-6 lg:px-8 py-12">
                <div class="flex flex-col md:flex-row justify-between items-center gap-6">
                    <a href="/" class="flex items-center gap-2">
                        <x-brand-mark class="size-8 rounded-xl" />
                        <span class="font-bold tracking-tight">PostSpark</span>
                    </a>

                    <nav class="flex flex-wrap justify-center gap-6 text-sm text-gray-500">
                        <a href="#features" class="hover:text-gray-900 transition">Features</a>
                        <a href="#how-it-works" class="hover:text-gray-900 transition">How it works</a>
                        <a href="#pricing" class="hover:text-gray-900 transition">Pricing</a>
                        @guest
                            <a href="{{ route('login') }}" class="hover:text-gray-900 transition">Log in</a>
                        @endguest
                    </nav>

                    <p class="text-sm text-gray-400">&copy; {{ date('Y') }} PostSpark. All rights reserved.</p>
                </div>
            </div>
        </footer>
    </body>
</html>
