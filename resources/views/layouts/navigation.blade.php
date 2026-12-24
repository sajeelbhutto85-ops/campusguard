@php
    $linkBase = 'inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold transition duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
    $linkOn = 'bg-indigo-50 text-indigo-700';
    $linkOff = 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';

    $links = [
        ['label' => __('Lost & Found'), 'route' => 'items.index', 'active' => request()->routeIs('items.*') && ! request()->routeIs('items.create'),
         'icon' => 'M21 21l-5.2-5.2m0 0A7.5 7.5 0 105.2 5.2a7.5 7.5 0 0010.6 10.6z'],
    ];

    if (auth()->check()) {
        $links[] = ['label' => __('Dashboard'), 'route' => 'dashboard', 'active' => request()->routeIs('dashboard'),
            'icon' => 'M4 5h6v6H4V5zm10 0h6v6h-6V5zM4 15h6v4H4v-4zm10 0h6v4h-6v-4z'];

        if (auth()->user()?->isAdmin()) {
            $links[] = ['label' => __('Admin Panel'), 'route' => 'admin.dashboard', 'active' => request()->routeIs('admin.*'),
                'icon' => 'M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3z'];
        }
    }
@endphp

<nav x-data="{ open: false }" @keydown.escape.window="open = false" aria-label="Main"
     class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/85 backdrop-blur-md">
    <!-- Primary Navigation Menu -->
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-4">
            <div class="flex items-center gap-8">
                <!-- Logo -->
                <a href="{{ route('items.index') }}" class="flex shrink-0 items-center gap-2.5 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm shadow-indigo-600/30">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3zm-3 9l2 2 4-4" />
                        </svg>
                    </span>
                    <span class="text-lg font-extrabold tracking-tight text-slate-900">CampusGuard</span>
                </a>

                <!-- Navigation Links -->
                <div class="hidden items-center gap-1 md:flex">
                    @foreach ($links as $link)
                        <a href="{{ route($link['route']) }}" @if ($link['active']) aria-current="page" @endif
                           class="{{ $linkBase }} {{ $link['active'] ? $linkOn : $linkOff }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $link['icon'] }}" />
                            </svg>
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Right Side -->
            <div class="hidden items-center gap-3 md:flex">
                @auth
                    <a href="{{ route('items.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
                        Report item
                    </a>

                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button type="button" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pl-1 pr-3 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-800 text-xs font-bold text-white">
                                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(Auth::user()->name, 0, 1)) }}
                                </span>
                                <span class="max-w-[8rem] truncate">{{ Auth::user()->name }}</span>
                                @if (auth()->user()?->isAdmin())
                                    <span class="rounded-md bg-emerald-100 px-1.5 py-0.5 text-xs font-bold text-emerald-700">Admin</span>
                                @endif
                                <svg class="h-4 w-4 fill-current text-slate-400" viewBox="0 0 20 20" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Profile') }}
                            </x-dropdown-link>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @else
                    <a href="{{ route('login') }}" class="{{ $linkBase }} {{ $linkOff }}">Log in</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">Register</a>
                @endauth
            </div>

            <!-- Hamburger -->
            <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="mobile-menu" aria-label="Toggle menu"
                    class="inline-flex items-center justify-center rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 md:hidden">
                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <path x-show="! open" stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    <path x-show="open" x-cloak stroke-linecap="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div id="mobile-menu" x-show="open" x-cloak x-transition.opacity class="max-h-[calc(100vh-4rem)] overflow-y-auto border-t border-slate-200 bg-white md:hidden">
        <div class="space-y-1 px-4 py-3">
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}" @if ($link['active']) aria-current="page" @endif
                   class="{{ $linkBase }} w-full {{ $link['active'] ? $linkOn : $linkOff }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $link['icon'] }}" />
                    </svg>
                    {{ $link['label'] }}
                </a>
            @endforeach
        </div>

        <!-- Responsive Settings Options -->
        @auth
            <div class="border-t border-slate-200 px-4 py-3">
                <div class="px-3 pb-2">
                    <div class="flex items-center gap-2 text-base font-bold text-slate-900">
                        {{ Auth::user()->name }}
                        @if (auth()->user()?->isAdmin())
                            <span class="rounded-md bg-emerald-100 px-1.5 py-0.5 text-xs font-bold text-emerald-700">Admin</span>
                        @endif
                    </div>
                    <div class="break-all text-sm text-slate-500">{{ Auth::user()->email }}</div>
                </div>
                <a href="{{ route('items.create') }}" class="mb-2 flex justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white">Report item</a>
                <a href="{{ route('profile.edit') }}" class="{{ $linkBase }} w-full {{ $linkOff }}">{{ __('Profile') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="{{ $linkBase }} w-full {{ $linkOff }}">{{ __('Log Out') }}</button>
                </form>
            </div>
        @else
            <div class="grid grid-cols-2 gap-3 border-t border-slate-200 p-4">
                <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700">Log in</a>
                <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white">Register</a>
            </div>
        @endauth
    </div>
</nav>
