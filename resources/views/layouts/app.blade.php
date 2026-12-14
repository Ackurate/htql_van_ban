<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Hệ thống Quản lý Văn bản') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">

        <script>
            (function () {
                try {
                    if (localStorage.getItem('qlvb-theme') === 'dark') {
                        document.documentElement.classList.add('dark');
                    }
                } catch (e) {}
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans bg-canvas text-ink antialiased">
        <div
            x-data="{ mobileNavOpen: false }"
            x-on:keydown.escape.window="mobileNavOpen = false"
            class="min-h-screen"
        >
            <a href="#main-content" class="skip-link">Chuyển tới nội dung chính</a>

            {{-- Desktop fixed sidebar --}}
            <aside
                aria-label="Điều hướng chính"
                class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:z-30 lg:flex lg:w-64 lg:flex-col bg-sidebar border-r border-hairline"
            >
                @include('layouts.navigation')
            </aside>

            {{-- Mobile drawer overlay --}}
            <div
                x-show="mobileNavOpen"
                x-transition:enter="transition-opacity ease-archival duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-archival duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                x-on:click="mobileNavOpen = false"
                class="fixed inset-0 z-40 bg-black/45 lg:hidden"
                style="display: none;"
                aria-hidden="true"
            ></div>

            {{-- Mobile slide-over sidebar --}}
            <aside
                x-show="mobileNavOpen"
                x-transition:enter="transition-transform ease-archival duration-200"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition-transform ease-archival duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                aria-label="Điều hướng di động"
                class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-sidebar border-r border-hairline lg:hidden"
                style="display: none;"
            >
                <div class="flex h-[60px] items-center justify-between px-4 border-b border-hairline">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-ink">
                        <x-application-logo class="h-6 w-6 text-accent-text" />
                        <span class="text-[15px] font-semibold tracking-tight">Quản lý Văn bản</span>
                    </a>
                    <button
                        type="button"
                        x-on:click="mobileNavOpen = false"
                        aria-label="Đóng thanh điều hướng"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-ink-secondary hover:bg-hover hover:text-ink transition-colors duration-150 ease-archival"
                    >
                        <x-icon name="x" size="18" />
                    </button>
                </div>

                @include('layouts.navigation', ['hideBrandHeader' => true])
            </aside>

            {{-- Main fluid workspace --}}
            <div class="lg:pl-64 min-h-screen flex flex-col">
                <header class="sticky top-0 z-20 min-h-[60px] bg-surface/95 backdrop-blur-sm border-b border-hairline">
                    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 min-h-[60px] py-2.5 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <button
                                type="button"
                                x-on:click="mobileNavOpen = true"
                                aria-label="Mở thanh điều hướng"
                                class="inline-flex lg:hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-hairline bg-surface text-ink hover:bg-hover transition-colors duration-150 ease-archival"
                            >
                                <x-icon name="menu" size="18" />
                            </button>

                            @isset($header)
                                <div class="min-w-0 flex-1">
                                    {{ $header }}
                                </div>
                            @endisset
                        </div>

                        <div class="hidden sm:flex items-center gap-2 shrink-0 lg:hidden">
                            <x-theme-toggle compact />
                        </div>
                    </div>
                </header>

                <main id="main-content" class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 page-enter">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
