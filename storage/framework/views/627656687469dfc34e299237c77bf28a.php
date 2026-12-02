<?php
    $assistantPublicEnabled = (bool) \App\Models\AssistantSetting::get('public_enabled', false);
?>

<?php if($assistantPublicEnabled): ?>
    <?php
        $assistantReady = app(\App\Services\Assistant\SmartAssistant::class)->isEnabled();
        $widgetColor = (string) \App\Models\AssistantSetting::get('widget_color', '#101010');
        $widgetColor = preg_match('/^#[0-9a-fA-F]{6}$/', $widgetColor) ? $widgetColor : '#101010';
        $widgetPosition = \App\Models\AssistantSetting::get('widget_position', 'right') === 'left' ? 'left' : 'right';
        $widgetTitle = trim((string) \App\Models\AssistantSetting::get('widget_title', '')) ?: 'دستیار خرید';
        $welcomeMessage = trim((string) \App\Models\AssistantSetting::get('welcome_message', ''))
            ?: 'سلام! من دستیار فروشگاه هستم. درباره انتخاب فریم، لنز یا سفارش بپرسید.';
        $widgetAvatar = \App\Support\Media::url((string) \App\Models\AssistantSetting::get('widget_avatar', ''));
        $brandName = \App\Support\StoreContact::name();
        $messageMax = (int) config('assistant.public.message_max_length', 1000);
    ?>

    <div id="ak-assistant"
         class="ak-assistant ak-assistant--<?php echo e($widgetPosition); ?>"
         dir="rtl"
         style="--ak-assistant-color: <?php echo e($widgetColor); ?>;"
         data-welcome="<?php echo e($welcomeMessage); ?>"
         data-ready="<?php echo e($assistantReady ? '1' : '0'); ?>"
         data-history-url="<?php echo e(route('assistant.chat.show')); ?>"
         data-chat-url="<?php echo e(route('assistant.chat.store')); ?>"
         data-clear-url="<?php echo e(route('assistant.chat.destroy')); ?>"
         data-brand="<?php echo e($brandName); ?>">

        <button type="button" id="ak-assistant-toggle" class="ak-assistant__toggle"
                aria-label="گفتگو با دستیار هوشمند <?php echo e($brandName); ?>"
                aria-expanded="false" aria-controls="ak-assistant-panel">
            <?php if($widgetAvatar !== null): ?>
                <img src="<?php echo e($widgetAvatar); ?>" alt="دستیار <?php echo e($brandName); ?>" class="ak-assistant__avatar-img" width="32" height="32">
            <?php else: ?>
                <svg class="ak-assistant__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M12 3l1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6L12 3z"/>
                    <path d="M18 15l.8 2.2L21 18l-2.2.8L18 21l-.8-2.2L15 18l2.2-.8L18 15z"/>
                </svg>
            <?php endif; ?>
            <span class="ak-assistant__pulse" aria-hidden="true"></span>
        </button>

        <section id="ak-assistant-panel" class="ak-assistant__panel" aria-label="<?php echo e($widgetTitle); ?>" hidden>
            <header class="ak-assistant__header">
                <span class="ak-assistant__header-avatar">
                    <?php if($widgetAvatar !== null): ?>
                        <img src="<?php echo e($widgetAvatar); ?>" alt="" class="ak-assistant__avatar-img" width="34" height="34">
                    <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M12 3l1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6L12 3z"/>
                        </svg>
                    <?php endif; ?>
                </span>

                <div class="ak-assistant__header-text">
                    <p class="ak-assistant__title"><?php echo e($widgetTitle); ?></p>
                    <p class="ak-assistant__subtitle">
                        <span class="ak-assistant__dot" aria-hidden="true"></span>
                        <?php echo e($assistantReady ? 'پاسخ‌گویی خودکار' : 'در حال حاضر غیرفعال'); ?>

                    </p>
                </div>

                <button type="button" id="ak-assistant-clear" class="ak-assistant__icon-btn" title="پاک کردن گفتگو" aria-label="پاک کردن گفتگو">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M4 7h16M9 7V5h6v2M7 7l1 12h8l1-12"/>
                    </svg>
                </button>

                <button type="button" id="ak-assistant-close" class="ak-assistant__icon-btn" title="بستن" aria-label="بستن گفتگو">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </header>

            <div id="ak-assistant-messages" class="ak-assistant__messages" role="log" aria-live="polite" aria-relevant="additions"></div>

            <div id="ak-assistant-error" class="ak-assistant__error" hidden>
                <span id="ak-assistant-error-text"></span>
                <button type="button" id="ak-assistant-retry" class="ak-assistant__retry" hidden>تلاش دوباره</button>
            </div>

            <form id="ak-assistant-form" class="ak-assistant__form" autocomplete="off">
                <label class="ak-assistant__sr" for="ak-assistant-input">پیام شما</label>
                <input id="ak-assistant-input" type="text" maxlength="<?php echo e($messageMax); ?>"
                       placeholder="پیام خود را بنویسید…" autocomplete="off" enterkeyhint="send" required>
                <button type="submit" id="ak-assistant-send" class="ak-assistant__send" aria-label="ارسال پیام">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path d="M4 12l16-8-5 8 5 8-16-8z"/>
                    </svg>
                </button>
            </form>

            <p class="ak-assistant__hint">پاسخ‌ها ممکن است کامل نباشند؛ برای موارد مهم با فروشگاه تماس بگیرید.</p>
        </section>
    </div>

    <?php $__env->startPush('head'); ?>
        <style>
            .ak-assistant { position: fixed; bottom: 1.25rem; z-index: 45; font-family: Vazirmatn, 'Segoe UI', Tahoma, sans-serif; }
            .ak-assistant--right { right: 1.25rem; }
            .ak-assistant--left { left: 1.25rem; }
            .ak-assistant__toggle {
                position: relative; display: flex; align-items: center; justify-content: center;
                width: 3.5rem; height: 3.5rem; border: 0; border-radius: 9999px; cursor: pointer;
                background: var(--ak-assistant-color, #101010); color: #f6f3ec;
                box-shadow: 0 10px 30px rgba(16, 16, 16, .22);
                transition: transform .2s ease, box-shadow .2s ease;
            }
            .ak-assistant__toggle:hover { transform: translateY(-2px); box-shadow: 0 14px 34px rgba(16, 16, 16, .28); }
            .ak-assistant__toggle:focus-visible { outline: 2px solid #8c6b41; outline-offset: 3px; }
            .ak-assistant__icon { width: 1.55rem; height: 1.55rem; }
            .ak-assistant__avatar-img { width: 2rem; height: 2rem; border-radius: 9999px; object-fit: cover; }
            .ak-assistant__pulse {
                position: absolute; inset: 0; border-radius: 9999px;
                border: 2px solid var(--ak-assistant-color, #101010); opacity: 0;
                animation: ak-assistant-pulse 3.2s ease-out infinite;
            }
            @keyframes ak-assistant-pulse { 0% { transform: scale(1); opacity: .5; } 70%, 100% { transform: scale(1.45); opacity: 0; } }

            .ak-assistant__panel {
                position: absolute; bottom: 4.5rem; width: min(23rem, calc(100vw - 2.5rem));
                max-height: min(34rem, calc(100vh - 7rem)); display: flex; flex-direction: column;
                background: #fff; border: 1px solid #e4e0d6; box-shadow: 0 24px 60px rgba(16, 16, 16, .2);
                opacity: 0; visibility: hidden; transform: translateY(0.75rem) scale(.98);
                transition: opacity .2s ease, transform .2s ease, visibility .2s;
                overflow: hidden;
            }
            .ak-assistant--right .ak-assistant__panel { right: 0; }
            .ak-assistant--left .ak-assistant__panel { left: 0; }
            .ak-assistant__panel.is-open { opacity: 1; visibility: visible; transform: translateY(0) scale(1); }

            .ak-assistant__header {
                display: flex; align-items: center; gap: .625rem; padding: .875rem 1rem;
                background: var(--ak-assistant-color, #101010); color: #f6f3ec;
            }
            .ak-assistant__header-avatar {
                display: flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem;
                border-radius: 9999px; background: rgba(246, 243, 236, .14); color: #f6f3ec; flex: 0 0 auto;
            }
            .ak-assistant__header-avatar svg { width: 1.25rem; height: 1.25rem; }
            .ak-assistant__header-text { min-width: 0; flex: 1; }
            .ak-assistant__title { margin: 0; font-size: .8125rem; font-weight: 600; }
            .ak-assistant__subtitle { margin: .125rem 0 0; display: flex; align-items: center; gap: .375rem; font-size: .625rem; opacity: .78; }
            .ak-assistant__dot { width: .375rem; height: .375rem; border-radius: 9999px; background: #7dd3a7; display: inline-block; }
            .ak-assistant__icon-btn {
                display: flex; align-items: center; justify-content: center; width: 1.75rem; height: 1.75rem;
                border: 0; background: transparent; color: inherit; cursor: pointer; opacity: .7; border-radius: 9999px;
            }
            .ak-assistant__icon-btn:hover { opacity: 1; background: rgba(246, 243, 236, .12); }
            .ak-assistant__icon-btn svg { width: 1rem; height: 1rem; }

            .ak-assistant__messages { flex: 1; overflow-y: auto; padding: 1rem; display: flex; flex-direction: column; gap: .625rem; background: #faf8f3; }
            .ak-msg { max-width: 85%; padding: .625rem .75rem; border-radius: .875rem; font-size: .8125rem; line-height: 1.9; white-space: pre-wrap; overflow-wrap: anywhere; }
            .ak-msg--assistant { align-self: flex-start; background: #fff; border: 1px solid #e4e0d6; color: #2b2b26; border-start-start-radius: .25rem; }
            .ak-msg--user { align-self: flex-end; background: var(--ak-assistant-color, #101010); color: #f6f3ec; border-start-end-radius: .25rem; }
            .ak-msg--typing { display: inline-flex; gap: .25rem; align-items: center; }
            .ak-msg--typing span { width: .375rem; height: .375rem; border-radius: 9999px; background: #8c6b41; opacity: .45; animation: ak-typing 1.2s infinite ease-in-out; }
            .ak-msg--typing span:nth-child(2) { animation-delay: .15s; }
            .ak-msg--typing span:nth-child(3) { animation-delay: .3s; }
            @keyframes ak-typing { 0%, 60%, 100% { transform: translateY(0); opacity: .35; } 30% { transform: translateY(-3px); opacity: 1; } }
            .ak-msg__time { display: block; margin-top: .25rem; font-size: .5625rem; opacity: .55; }

            .ak-assistant__error {
                margin: 0 1rem .5rem; padding: .5rem .625rem; display: flex; align-items: center; justify-content: space-between; gap: .5rem;
                border: 1px solid rgba(179, 38, 30, .3); background: #fdf1f0; color: #b3261e; font-size: .6875rem; line-height: 1.7;
            }
            .ak-assistant__retry { border: 0; background: transparent; color: #b3261e; text-decoration: underline; cursor: pointer; font-size: .6875rem; }

            .ak-assistant__form { display: flex; align-items: center; gap: .5rem; padding: .625rem .75rem; border-top: 1px solid #e4e0d6; background: #fff; }
            .ak-assistant__form input {
                flex: 1; min-width: 0; height: 2.5rem; padding: 0 .75rem; font-size: .8125rem; color: #101010;
                border: 1px solid #e4e0d6; background: #faf8f3; border-radius: .5rem;
            }
            .ak-assistant__form input:focus { outline: none; border-color: #8c6b41; }
            .ak-assistant__send {
                display: flex; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; flex: 0 0 auto;
                border: 0; border-radius: .5rem; background: var(--ak-assistant-color, #101010); color: #f6f3ec; cursor: pointer;
            }
            .ak-assistant__send:disabled { opacity: .5; cursor: not-allowed; }
            .ak-assistant__send svg { width: 1.15rem; height: 1.15rem; }
            .ak-assistant__hint { margin: 0; padding: .5rem .75rem .75rem; background: #fff; font-size: .5625rem; line-height: 1.8; color: #8a8a80; text-align: center; }
            .ak-assistant__sr { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }

            @media (max-width: 640px) {
                .ak-assistant { bottom: 1rem; }
                .ak-assistant--right { right: 1rem; }
                .ak-assistant--left { left: 1rem; }
                .ak-assistant__panel {
                    position: fixed; inset-inline: 0; bottom: 0; width: 100%; max-height: 82vh;
                    border-radius: 1rem 1rem 0 0; transform: translateY(100%);
                }
                .ak-assistant__panel.is-open { transform: translateY(0); }
            }

            @media (prefers-reduced-motion: reduce) {
                .ak-assistant__pulse { animation: none; }
                .ak-assistant__panel, .ak-assistant__toggle { transition: none; }
            }
        </style>
    <?php $__env->stopPush(); ?>

    <?php $__env->startPush('scripts'); ?>
        <?php echo app('Illuminate\Foundation\Vite')('resources/js/assistant-widget.js'); ?>
    <?php $__env->stopPush(); ?>
<?php endif; ?>
<?php /**PATH C:\xamppp\htdocs\AK_optic\resources\views/partials/assistant-widget.blade.php ENDPATH**/ ?>