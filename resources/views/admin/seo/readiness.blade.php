@extends('layouts.admin')

@section('title', 'آمادگی سئوی هوش مصنوعی')
@section('heading', 'آمادگی سئوی هوش مصنوعی (GEO/AEO)')
@section('subheading', 'ارزیابی شفاف از ساختار فنی، محتوا و دسترسی خزنده‌ها')

@section('actions')
    <a href="{{ route('admin.seo.index') }}" class="border border-line-strong px-3 py-2 text-[0.6875rem] text-muted hover:border-ink hover:text-ink">
        مدیریت متادیتا
    </a>
    <a href="{{ route('admin.seo.readiness.export') }}" class="bg-ink px-3 py-2 text-[0.6875rem] text-ivory hover:bg-ink-soft">
        خروجی JSON
    </a>
@endsection

@section('content')
    @if (session('status'))
        <div class="mb-4 border border-success/30 bg-success-wash px-4 py-3 text-sm text-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 border border-danger/30 bg-danger-wash px-4 py-3 text-sm text-danger">
            <ul class="space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid gap-4 xl:grid-cols-[1fr_20rem]">
        <div class="space-y-4">
            <div class="border border-line bg-paper p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-ink">امتیاز آمادگی (اکتشافی)</p>
                        <p class="num mt-1 text-3xl font-semibold {{ $report['score'] >= 65 ? 'text-success' : ($report['score'] >= 40 ? 'text-bronze' : 'text-danger') }}">
                            {{ \App\Support\Persian::digits($report['score']) }}٪
                        </p>
                        <p class="mt-1 text-[0.6875rem] text-muted">{{ $report['label'] }}</p>
                    </div>
                    <p class="num text-[0.625rem] text-muted-light">{{ $report['generated_at'] }}</p>
                </div>

                <div class="mt-3 h-1.5 w-full bg-line">
                    <div class="h-1.5 {{ $report['score'] >= 65 ? 'bg-success' : ($report['score'] >= 40 ? 'bg-bronze' : 'bg-danger') }}"
                         style="width: {{ max(2, $report['score']) }}%"></div>
                </div>

                <p class="mt-3 border-t border-line pt-3 text-[0.625rem] leading-6 text-muted">
                    {{ $report['disclaimer'] }}
                </p>
            </div>

            @foreach ($report['sections'] as $section)
                <section class="border border-line bg-paper">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
                        <div>
                            <h2 class="text-sm font-semibold text-ink">{{ $section['title'] }}</h2>
                            <p class="mt-0.5 text-[0.625rem] text-muted">{{ $section['description'] }}</p>
                        </div>
                        <span class="num text-xs {{ $section['score'] >= 65 ? 'text-success' : ($section['score'] >= 40 ? 'text-bronze' : 'text-danger') }}">
                            {{ \App\Support\Persian::digits($section['score']) }}٪
                        </span>
                    </div>

                    <ul class="divide-y divide-line">
                        @foreach ($section['checks'] as $check)
                            <li class="flex items-start justify-between gap-4 px-4 py-3">
                                <div class="flex items-start gap-2">
                                    <span class="mt-1 inline-block h-2 w-2 shrink-0 rounded-full
                                        {{ $check['status'] === 'ok' ? 'bg-success' : ($check['status'] === 'warning' ? 'bg-bronze' : 'bg-danger') }}"></span>
                                    <div>
                                        <p class="text-xs text-ink">{{ $check['label'] }}</p>
                                        <p class="mt-0.5 text-[0.625rem] leading-5 text-muted">{{ $check['detail'] }}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 text-[0.5625rem]
                                    {{ $check['status'] === 'ok' ? 'text-success' : ($check['status'] === 'warning' ? 'text-bronze' : 'text-danger') }}">
                                    {{ $check['status'] === 'ok' ? 'سالم' : ($check['status'] === 'warning' ? 'قابل بهبود' : 'نیازمند اصلاح') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        <aside class="space-y-4">
            <div class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">بررسی لینک‌های داخلی</h2>
                <p class="mt-1 text-[0.625rem] leading-6 text-muted">
                    نقشه سایت خزش می‌شود و لینک‌های شکسته، صفحات یتیم و لینک‌های خارج از نقشه سایت ثبت می‌شوند.
                </p>

                @can('viewAny', \App\Models\SeoEntry::class)
                    <form action="{{ route('admin.seo.links.check') }}" method="POST" class="mt-3">
                        @csrf
                        <button type="submit" class="w-full bg-ink px-3 py-2 text-[0.6875rem] text-ivory hover:bg-ink-soft">
                            اجرای بررسی لینک‌ها
                        </button>
                    </form>
                @endcan

                @php $linkReport = $report['link_report'] ?? null; @endphp

                @if (is_array($linkReport))
                    <dl class="mt-4 space-y-2 border-t border-line pt-3 text-[0.6875rem]">
                        <div class="flex justify-between"><dt class="text-muted">زمان</dt><dd class="num text-ink">{{ $linkReport['generated_at'] ?? '—' }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">صفحات خزش‌شده</dt><dd class="num text-ink">{{ \App\Support\Persian::digits($linkReport['visited'] ?? 0) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">لینک شکسته</dt><dd class="num {{ empty($linkReport['broken']) ? 'text-success' : 'text-danger' }}">{{ \App\Support\Persian::digits(count($linkReport['broken'] ?? [])) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">صفحه یتیم</dt><dd class="num {{ empty($linkReport['orphans']) ? 'text-success' : 'text-bronze' }}">{{ \App\Support\Persian::digits(count($linkReport['orphans'] ?? [])) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">لینک خارج از نقشه سایت</dt><dd class="num text-ink">{{ \App\Support\Persian::digits(count($linkReport['unlisted_internal_links'] ?? [])) }}</dd></div>
                    </dl>

                    @if (! empty($linkReport['broken']))
                        <div class="mt-3 border-t border-line pt-3">
                            <p class="text-[0.625rem] font-medium text-danger">لینک‌های شکسته</p>
                            <ul class="mt-2 space-y-1 text-[0.5625rem]" dir="ltr">
                                @foreach (array_slice($linkReport['broken'], 0, 10) as $broken)
                                    <li class="break-all text-muted">{{ $broken['status'] ?? '?' }} — {{ $broken['url'] ?? '' }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (! empty($linkReport['orphans']))
                        <div class="mt-3 border-t border-line pt-3">
                            <p class="text-[0.625rem] font-medium text-bronze">صفحات بدون لینک ورودی</p>
                            <ul class="mt-2 space-y-1 text-[0.5625rem]" dir="ltr">
                                @foreach (array_slice($linkReport['orphans'], 0, 15) as $orphan)
                                    <li class="break-all text-muted">{{ $orphan }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @else
                    <p class="mt-4 border-t border-line pt-3 text-[0.625rem] text-muted">هنوز گزارشی ثبت نشده است.</p>
                @endif
            </div>

            <div class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">نکته</h2>
                <p class="mt-2 text-[0.625rem] leading-6 text-muted">
                    این گزارش فقط داده‌های همین سایت را بررسی می‌کند. هیچ اتصالی به Google Search Console،
                    Bing یا سرویس‌های سنجش ارجاع هوش مصنوعی وجود ندارد و امتیاز، رتبه واقعی نیست.
                </p>
            </div>
        </aside>
    </div>
@endsection
