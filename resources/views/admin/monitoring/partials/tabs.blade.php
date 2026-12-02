@php
    $monitorTabs = [
        ['route' => 'admin.monitoring.index', 'label' => 'نمای کلی', 'match' => 'admin.monitoring.index'],
        ['route' => 'admin.monitoring.errors.index', 'label' => 'همه خطاها', 'match' => 'admin.monitoring.errors.*'],
        ['route' => 'admin.monitoring.settings.index', 'label' => 'تنظیمات پایش', 'match' => 'admin.monitoring.settings.*'],
    ];
@endphp

<nav class="mb-4 flex flex-wrap items-center gap-1 border-b border-line" aria-label="بخش‌های پایش خطا">
    @foreach ($monitorTabs as $tab)
        <a href="{{ route($tab['route']) }}"
           class="border-b-2 px-3 py-2.5 text-xs transition-colors
                  @if (request()->routeIs($tab['match']))
                      border-ink font-medium text-ink
                  @else
                      border-transparent text-muted hover:text-ink
                  @endif">
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
