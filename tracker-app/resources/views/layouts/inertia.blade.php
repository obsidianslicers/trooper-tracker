<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <!-- Meta Data -->
    @include('partials.head')
    @yield('page-meta')

    @vite(['resources/svelte/app.ts'])
    @routes
    @inertiaHead
</head>

<body class="bg-black d-flex flex-column min-vh-100 theme-{{ Auth::user()?->theme?->value ?? \App\Enums\TrooperTheme::default()->value }}">
    <a class="visually-hidden-focusable"
       href="#main-content">{{ __('layout.Skip to main content') }}</a>
    @include('partials.navbar')
    @include('partials.bread-crumbs')

    <div id="app-loading">
        <x-loading />
    </div>

    <main id="main-content"
          tabindex="-1">
        @inertia
    </main>

    {{-- shown once Svelte has drawn the page (app.ts), so the footer never jumps down the screen --}}
    <div id="app-footer"
         hidden>
        @include('partials.footer')
    </div>
    @yield('page-script')
    @stack('scripts')
    @pluginPageSlot('page.scripts')

    @auth
        @vite('resources/js/fcm-register.js')
        @vite('resources/js/notification-bell.js')
    @endauth

</body>

</html>