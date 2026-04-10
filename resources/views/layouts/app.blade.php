<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'SIMSURAT') }}</title>
        <link rel="icon" href="{{ asset('assets/img/logo_simsurat.png') }}" type="image/png">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            .breeze-loading-overlay {
                position: fixed;
                inset: 0;
                display: none;
                align-items: center;
                justify-content: center;
                background: rgba(243, 244, 246, 0.76);
                backdrop-filter: blur(3px);
                z-index: 3000;
            }

            body.is-submitting .breeze-loading-overlay {
                display: flex;
            }
        </style>
    </head>
    <body class="font-sans antialiased">
        <div class="breeze-loading-overlay" aria-hidden="true">
            <div class="rounded-2xl bg-white px-6 py-5 text-center shadow-xl ring-1 ring-slate-200">
                <div class="mx-auto mb-3 h-10 w-10 animate-spin rounded-full border-4 border-slate-200 border-t-sky-500"></div>
                <div class="text-sm font-semibold text-slate-800">Sedang memproses</div>
            </div>
        </div>
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                let locked = false;
                document.querySelectorAll('form').forEach(function(form) {
                    form.addEventListener('submit', function(event) {
                        if (locked || form.hasAttribute('data-no-loading')) {
                            if (locked) {
                                event.preventDefault();
                            }
                            return;
                        }

                        const formMethod = (form.getAttribute('method') || 'GET').toUpperCase();
                        const spoofedMethodInput = form.querySelector('input[name="_method"]');
                        const effectiveMethod = spoofedMethodInput ? spoofedMethodInput.value.toUpperCase() : formMethod;

                        if (effectiveMethod === 'GET') {
                            return;
                        }

                        locked = true;
                        document.body.classList.add('is-submitting');
                    });
                });
            });
        </script>
    </body>
</html>
