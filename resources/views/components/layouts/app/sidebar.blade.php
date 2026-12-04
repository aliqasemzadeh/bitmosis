<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800 antialiased">
        <flux:sidebar sticky collapsible="mobile" class="bg-zinc-50 dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-700">
            <flux:sidebar.header>
                <a href="{{ route('home') }}" class="flex items-center space-x-2 rtl:space-x-reverse" wire:navigate>
                    <x-app-logo />
                </a>

                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('bitmosis.platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>{{ __('bitmosis.dashboard') }}</flux:sidebar.item>
                    <flux:sidebar.item icon="layout-grid" :href="route('symbol.index')" :current="request()->routeIs('symbol.index')" wire:navigate>{{ __('bitmosis.symbols') }}</flux:sidebar.item>
                    <flux:sidebar.item icon="briefcase" :href="route('position.index')" :current="request()->routeIs('position.index')" wire:navigate>{{ __('bitmosis.positions') }}</flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:sidebar.spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="user-cog" :href="route('settings.user')" :current="request()->routeIs('settings.user')" wire:navigate>{{ __('bitmosis.user_settings') }}</flux:sidebar.item>
                <flux:sidebar.item icon="settings" :href="route('settings.index')" :current="request()->routeIs('settings.index')" wire:navigate>{{ __('bitmosis.system_settings') }}</flux:sidebar.item>
            </flux:sidebar.nav>

            @auth
            <flux:dropdown position="top" align="start" class="max-lg:hidden">
                <flux:sidebar.profile :initials="auth()->user()->initials()" :name="auth()->user()->name" />

                <flux:menu>
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
            @endauth
        </flux:sidebar>

        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            @auth
            <flux:dropdown position="top" align="end">
                <flux:profile :initials="auth()->user()->initials()" />

                <flux:menu>
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
            @endauth
        </flux:header>

        {{ $slot }}

        @fluxScripts
        @persist('toast')
        <flux:toast />
        @endpersist
    </body>
</html>
