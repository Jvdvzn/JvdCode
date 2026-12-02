<!DOCTYPE html>
<html lang="fa" dir="rtl" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', $seoTitle ?? (config('app.name').' | عینک طبی و آفتابی'))</title>
    <meta name="description" content="@yield('meta_description', $seoDescription ?? 'فروشگاه عینک طبی و آفتابی — انتخابی برای خاص‌پسندها.')">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="@yield('title', config('app.name'))">
    <meta property="og:description" content="@yield('meta_description', 'فروشگاه عینک طبی و آفتابی')">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
    @endif

    <link rel="canonical" href="{{ url()->current() }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('head')
</head>
<body class="min-h-screen bg-ivory text-ink antialiased">

    <a href="#main" class="skip-link bg-ink px-4 py-2 text-sm font-medium text-ivory">رفتن به محتوا</a>

    {{--
        The header store is mounted here, on a wrapper that spans the page, so
        the sticky header and its overlays share one Alpine scope while staying
        siblings: a blurred header must never contain fixed-position layers.
    --}}
    <div data-cart-scope x-data="header({ cartCount: {{ (int) ($cartCount ?? 0) }} })">
        @include('partials.announcement-bar')
        @include('partials.header')

        <main id="main">
            @yield('content')
        </main>

        @include('partials.footer')
        @include('partials.cart-drawer')
    </div>

    @include('partials.toasts')

    <script>
        window.akCsrf = @json(csrf_token());
        window.akRoutes = {
            suggest: @json(route('suggest')),
            cartAdd: @json(route('cart.add')),
            cartDrawer: @json(route('cart.drawer')),
        };
        window.akBoot = {
            cartCount: {{ (int) ($cartCount ?? 0) }},
            cartSubtotal: {{ (int) ($cartSubtotal ?? 0) }},
        };
    </script>

    @stack('scripts')
</body>
</html>
