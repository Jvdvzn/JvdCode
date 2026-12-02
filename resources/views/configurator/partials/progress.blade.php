@php
    /** @var int $step Current configurator step: 1 lens, 2 options, 3 prescription, 4 review. */
    $currentStep = max(1, min(4, (int) ($step ?? 1)));

    $wizardSteps = [
        ['label' => 'انتخاب فریم', 'url' => $product->path(), 'step' => 0],
        ['label' => 'نوع عدسی', 'url' => route('configurator.lens', $product), 'step' => 1],
        ['label' => 'جنس و پوشش', 'url' => route('configurator.options', $product), 'step' => 2],
        ['label' => 'اطلاعات نسخه', 'url' => route('configurator.prescription', $product), 'step' => 3],
        ['label' => 'بازبینی سفارش', 'url' => route('configurator.review', $product), 'step' => 4],
    ];
@endphp

<nav class="mt-8 border-t border-line pt-5" aria-label="مراحل خرید عینک طبی">
    <ol class="flex flex-wrap items-center gap-x-3 gap-y-2">
        @foreach ($wizardSteps as $item)
            @php
                $isCurrent = $item['step'] === $currentStep;
                $isDone = $item['step'] < $currentStep;
            @endphp

            <li class="flex items-center gap-3">
                @if ($isDone)
                    <a href="{{ $item['url'] }}"
                       class="inline-flex items-center gap-2 text-xs text-bronze transition-colors hover:text-bronze-deep">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-bronze-wash">
                            <i data-lucide="check" class="h-3 w-3"></i>
                        </span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @elseif ($isCurrent)
                    <span class="inline-flex items-center gap-2 text-xs font-semibold text-ink"
                          aria-current="step">
                        <span class="num flex h-5 w-5 items-center justify-center rounded-full bg-ink text-[0.625rem] text-ivory">
                            {{ \App\Support\Persian::digits($item['step'] + 1) }}
                        </span>
                        <span>{{ $item['label'] }}</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-2 text-xs text-muted-light">
                        <span class="num flex h-5 w-5 items-center justify-center rounded-full border border-line-strong text-[0.625rem]">
                            {{ \App\Support\Persian::digits($item['step'] + 1) }}
                        </span>
                        <span>{{ $item['label'] }}</span>
                    </span>
                @endif

                @unless ($loop->last)
                    <span aria-hidden="true" class="hidden h-px w-6 bg-line-strong sm:block"></span>
                @endunless
            </li>
        @endforeach
    </ol>
</nav>
