<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<meta name="csrf-token" content="{{ csrf_token() }}">


<head>
    @include('partials.head')
</head>

{{--

<body class="min-h-screen bg-white dark:bg-zinc-800"> --}}

    <body class="h-screen bg-white dark:bg-zinc-800">

        <flux:header container class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden mr-2" icon="bars-2" inset="left" />

            <x-app-logo href="{{ route('dashboard') }}" wire:navigate />

            <flux:navbar class="-mb-px max-lg:hidden">
                <flux:navbar.item icon="layout-grid" :href="route('dashboard')"
                    :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ __('Dashboard') }}
                </flux:navbar.item>
                <flux:navbar.item icon="users" :href="route('users')" :current="request()->routeIs('users')"
                    wire:navigate>
                    {{ __(key: 'Users') }}
                </flux:navbar.item>
                <flux:navbar.item icon="chat-bubble-oval-left" :href="route('chat')"
                    :current="request()->routeIs('chat')" wire:navigate>
                    {{ __(key: 'Chat') }}
                </flux:navbar.item>

            </flux:navbar>

            <flux:spacer />
            <x-desktop-user-menu />
        </flux:header>

        <!-- Mobile Menu -->
        <flux:sidebar collapsible="mobile" sticky
            class="lg:hidden border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse
                    class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')">
                    <flux:sidebar.item icon="layout-grid" :href="route('dashboard')"
                        :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard')  }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="users" :href="route('users')" :current="request()->routeIs('users')"
                        wire:navigate>
                        {{ __('Users')  }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="chat-bubble-oval-left" :href="route('chat')"
                        :current="request()->routeIs('chat')" wire:navigate>
                        {{ __('Chat')  }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />


        </flux:sidebar>

        {{ $slot }}

        @fluxScripts

        @auth
            <livewire:pages::chat.heartbeat />
        @endauth
    </body>

</html>