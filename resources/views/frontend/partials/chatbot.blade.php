{{--
    Chat assistant (Admin → Settings → Chat assistant). Answers stream from Frontend\ChatbotController.
    $below: how many other chat buttons stand in the same corner, under this one.
--}}
@php
    use App\Support\Chatbot\ChatbotSettings;

    $chatName = ChatbotSettings::assistantName();
    $chatGreeting = ChatbotSettings::greeting();
    $chatSuggestions = ChatbotSettings::suggestions();
    $chatInitial = mb_strtoupper(mb_substr($chatName, 0, 1));
    $chatImages = ChatbotSettings::imagesAllowed();
    $chatCss = ChatbotSettings::customCss();
    $chatStyle = "--shop-chat-below: {$below}";
    if ($chatAccent = ChatbotSettings::accentColor()) {
        $chatStyle .= "; --shop-chat-accent: {$chatAccent}; --shop-chat-on-accent: ".ChatbotSettings::accentTextColor();
    }
    $chatTexts = [
        'error' => 'Something went wrong. Please try again in a moment.',
        'limit' => 'You have asked a lot of questions. Please wait a few minutes.',
        'reload' => 'Your session has expired. Please reload the page.',
        'greeting' => $chatGreeting,
        'imageInvalid' => 'Please attach a JPG, PNG or WebP photo of at most 4 MB.',
        'imageMaxBytes' => config('chatbot.image_max_kb') * 1024,
    ];
@endphp
<link rel="stylesheet" href="{{ asset('css/chatbot.css') }}?v={{ @filemtime(public_path('css/chatbot.css')) }}">
@if ($chatCss !== '')
        <style id="shop-chat-custom">{!! $chatCss !!}</style>
@endif
<div id="shop-chat" class="shop-chat" data-endpoint="{{ route('chatbot.message') }}" style="{{ $chatStyle }}">
    <button type="button" class="shop-chat__bubble" aria-expanded="false" aria-controls="shop-chat-panel" aria-label="Chat with our assistant">
        <svg class="shop-chat__bubble-open" viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path fill="currentColor" d="M4 4h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H9l-5 4v-4H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm3 6.5a1.5 1.5 0 1 0 0 .01zm5 0a1.5 1.5 0 1 0 0 .01zm5 0a1.5 1.5 0 1 0 0 .01z"/></svg>
        <svg class="shop-chat__bubble-close" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" d="M6 9l6 6 6-6"/></svg>
    </button>
    <section id="shop-chat-panel" class="shop-chat__panel" role="dialog" aria-labelledby="shop-chat-name" hidden>
        <header class="shop-chat__header">
            <span class="shop-chat__avatar" aria-hidden="true">{{ $chatInitial }}</span>
            <div class="shop-chat__who">
                <strong id="shop-chat-name" class="shop-chat__name">{{ $chatName }}</strong>
                <span class="shop-chat__status">AI assistant · replies instantly</span>
            </div>
            <button type="button" class="shop-chat__icon-btn shop-chat__reset" aria-label="New chat" title="New chat">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 4v6h6M20 20v-6h-6M5.5 15a7 7 0 0 0 12.2 2.3M18.5 9A7 7 0 0 0 6.3 6.7"/></svg>
            </button>
            <button type="button" class="shop-chat__icon-btn shop-chat__minimize" aria-label="Minimise chat" title="Minimise chat">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" d="M6 12h12"/></svg>
            </button>
            <button type="button" class="shop-chat__icon-btn shop-chat__close" aria-label="End chat" title="End chat">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </header>
        <div class="shop-chat__log" aria-live="polite">
            <div class="shop-chat__row shop-chat__row--bot">
                <span class="shop-chat__avatar shop-chat__avatar--small" aria-hidden="true">{{ $chatInitial }}</span>
                <p class="shop-chat__msg shop-chat__msg--bot">{{ $chatGreeting }}</p>
            </div>
            @if ($chatSuggestions)
                <div class="shop-chat__suggestions" role="group" aria-label="Suggestions">
                    @foreach ($chatSuggestions as $suggestion)
                        <button type="button" class="shop-chat__suggestion" data-suggestion="{{ $suggestion }}">{{ $suggestion }}</button>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="shop-chat__confirm" role="alertdialog" aria-modal="true" aria-labelledby="shop-chat-end-title" aria-describedby="shop-chat-end-text" hidden>
            <div class="shop-chat__confirm-box">
                <strong id="shop-chat-end-title" class="shop-chat__confirm-title">End the conversation?</strong>
                <p id="shop-chat-end-text" class="shop-chat__confirm-text">The chat will be closed and cleared from this window. Next time you start a new one.</p>
                <div class="shop-chat__confirm-actions">
                    <button type="button" class="shop-chat__confirm-cancel">Keep chatting</button>
                    <button type="button" class="shop-chat__confirm-end">End chat</button>
                </div>
            </div>
        </div>
        <form class="shop-chat__form">
            <div class="shop-chat__preview" hidden>
                <img class="shop-chat__preview-img" alt="">
                <button type="button" class="shop-chat__preview-remove" aria-label="Remove photo" title="Remove photo">&times;</button>
            </div>
            <div class="shop-chat__composer">
                @if ($chatImages)
                    <input type="file" class="visually-hidden shop-chat__file" id="shop-chat-file" accept="image/jpeg,image/png,image/webp" tabindex="-1" aria-hidden="true">
                    <button type="button" class="shop-chat__icon-btn shop-chat__attach" aria-label="Attach a photo" title="Attach a photo">
                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M21.4 11.1l-8.5 8.5a5.5 5.5 0 0 1-7.8-7.8l8.5-8.5a3.7 3.7 0 0 1 5.2 5.2l-8.5 8.5a1.8 1.8 0 0 1-2.6-2.6l7.8-7.8"/></svg>
                    </button>
                @endif
                <label class="visually-hidden" for="shop-chat-input">Your question …</label>
                <textarea id="shop-chat-input" rows="1" maxlength="{{ config('chatbot.message_max') }}" autocomplete="off" placeholder="Your question …" required></textarea>
                <button type="submit" class="shop-chat__send" aria-label="Send" title="Send">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="M12 19V5M5 12l7-7 7 7"/></svg>
                </button>
            </div>
            <p class="shop-chat__note">AI answers can be wrong. Please don't share personal data. <a href="{{ route('privacy') }}">Privacy</a></p>
        </form>
    </section>
    <script type="application/json" class="shop-chat__texts">{!! json_encode($chatTexts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
</div>
<script defer src="{{ asset('js/chatbot.js') }}?v={{ @filemtime(public_path('js/chatbot.js')) }}"></script>
