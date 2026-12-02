<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', \App\Support\StoreContact::name())</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ivory text-ink antialiased">

    <div class="grid min-h-screen lg:grid-cols-2">

        {{-- Editorial panel: hidden on small screens to keep the form first. --}}
        <aside class="relative hidden flex-col justify-between bg-ink p-12 text-ivory lg:flex">
            <a href="{{ route('home') }}" class="wordmark text-xl">{{ \App\Support\StoreContact::name() }}</a>

            <div>
                <p class="eyebrow text-bronze-soft">عینک طبی و آفتابی</p>
                <p class="mt-5 text-headline font-semibold leading-tight">
                    انتخابی برای<br>خاص‌پسندها
                </p>
                <p class="mt-6 max-w-sm text-sm leading-relaxed text-ivory/60">
                    مجموعه‌ای از فریم‌های طبی و عینک‌های آفتابی، با مشاوره برای انتخاب فریم مناسب صورت شما.
                </p>
            </div>

            <p class="text-xs text-ivory/40">ارسال به سراسر کشور</p>
        </aside>

        {{-- Form panel --}}
        <main class="flex items-center justify-center px-6 py-16">
            <div class="w-full max-w-sm">
                <a href="{{ route('home') }}" class="wordmark text-lg text-ink lg:hidden">{{ \App\Support\StoreContact::name() }}</a>

                <div class="mt-8 lg:mt-0">
                    @yield('form')
                </div>
            </div>
        </main>
    </div>

    <script>
        window.akCsrf = @json(csrf_token());
        window.akRoutes = {
            suggest: @json(route('suggest')),
            cartAdd: @json(route('cart.add')),
            cartDrawer: @json(route('cart.drawer')),
        };
        window.akBoot = { cartCount: 0, cartSubtotal: 0 };
    </script>
</body>
</html>
