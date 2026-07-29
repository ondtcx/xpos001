<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            @php
                $showSidebar = !request()->routeIs('pos.*') && !request()->routeIs('sales.*');
            @endphp

            @if ($showSidebar)
                @include('layouts.sidebar')
            @endif

            <!-- Page Heading -->
            @isset($header)
                <header @class(['md:pl-64' => $showSidebar])>
                    <div class="max-w-7xl mx-auto py-3 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main @class(['md:pl-64' => $showSidebar])>
                {{ $slot }}
            </main>

            @if ($showSidebar)
                <!-- Floating Action Button: quick access to POS -->
                <a href="{{ route('pos.index') }}"
                   class="fixed bottom-6 right-6 z-50 flex items-center gap-2 rounded-full bg-emerald-500 px-5 py-3 text-sm font-semibold text-gray-900 shadow-lg transition hover:bg-emerald-400 hover:shadow-xl active:scale-95"
                   title="Ir al punto de venta">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 8h13"/>
                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                    </svg>
                    <span class="hidden sm:inline">POS</span>
                </a>
            @endif
        </div>
    </body>
</html>
