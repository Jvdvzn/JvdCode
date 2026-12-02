@props(['configuration' => [], 'compact' => false])

@php
    /** @var array<string, mixed> $configuration */
    $configuration = is_array($configuration) ? $configuration : [];
    $hasLenses = \App\Support\FrameConfiguration::hasLenses($configuration);
    $rows = \App\Support\FrameConfiguration::summaryLines($configuration);
    $prescriptionRows = \App\Support\FrameConfiguration::prescriptionRows($configuration);
    $meta = \App\Support\FrameConfiguration::prescriptionMeta($configuration);
    $priceLines = \App\Support\FrameConfiguration::priceLines($configuration);
@endphp

@if ($configuration !== [])
    <div {{ $attributes->merge(['class' => 'text-[0.6875rem] leading-relaxed text-muted']) }}>
        <p class="inline-flex items-center gap-1 font-medium text-ink">
            <i data-lucide="{{ $hasLenses ? 'glasses' : 'frame' }}" class="h-3.5 w-3.5 text-bronze"></i>
            {{ \App\Support\FrameConfiguration::modeLabel($configuration) }}
        </p>

        @if (! empty($rows))
            <ul class="mt-1.5 space-y-0.5">
                @foreach ($rows as $row)
                    <li class="flex gap-1.5">
                        <span class="text-muted-light">{{ $row['label'] }}:</span>
                        <span class="text-ink-mute">{{ $row['value'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if (! $compact && ! empty($prescriptionRows))
            <dl class="mt-2 grid grid-cols-[auto_1fr_1fr_1fr] gap-x-2 gap-y-0.5 border border-line bg-surface/40 px-2 py-1.5 num">
                <dt class="text-muted-light">نسخه</dt>
                <dt class="text-muted-light">SPH</dt>
                <dt class="text-muted-light">CYL</dt>
                <dt class="text-muted-light">AXIS</dt>

                @foreach ($prescriptionRows as $row)
                    <dt class="text-ink">{{ $row['eye'] }}</dt>
                    <dd class="text-ink-mute">{{ $row['sph'] }}</dd>
                    <dd class="text-ink-mute">{{ $row['cyl'] }}</dd>
                    <dd class="text-ink-mute">{{ $row['axis'] }}</dd>
                @endforeach
            </dl>

            @if ($meta['addition'] || $meta['pd'] || $meta['file_name'])
                <p class="mt-1.5 flex flex-wrap gap-x-3 gap-y-0.5 text-muted-light">
                    @if ($meta['addition'])
                        <span>ADD: {{ $meta['addition'] }}</span>
                    @endif
                    @if ($meta['pd'])
                        <span>PD: {{ $meta['pd'] }}</span>
                    @endif
                    @if ($meta['file_name'])
                        <span class="inline-flex items-center gap-1">
                            <i data-lucide="paperclip" class="h-3 w-3"></i>
                            فایل نسخه پیوست شده است
                        </span>
                    @endif
                </p>
            @endif
        @endif

        @if (! $compact && count($priceLines) > 1)
            <p class="mt-1.5 text-muted-light">
                @foreach ($priceLines as $line)
                    <span class="whitespace-nowrap">
                        {{ $line['label'] }}:
                        {{ \App\Support\Money::format($line['amount']) }}
                    </span>
                    @if (! $loop->last)
                        <span aria-hidden="true"> · </span>
                    @endif
                @endforeach
            </p>
        @endif
    </div>
@endif
