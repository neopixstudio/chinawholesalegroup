@php
    $enableWhatsapp = ($siteSettings['enable_whatsapp_button'] ?? '1') !== '0';
    $enableTawk = ($siteSettings['enable_tawk_to'] ?? '1') !== '0';

    $rawPhone = $siteSettings['whatsapp_number'] ?? $siteSettings['contact_phone'] ?? '';
    $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
    $whatsappMsg = $siteSettings['whatsapp_message'] ?? 'Hello! I would like to inquire about products on China Wholesale Group.';
    $whatsappUrl = $enableWhatsapp && $cleanPhone ? 'https://wa.me/' . $cleanPhone . '?text=' . urlencode($whatsappMsg) : null;

    $tawkPropId = trim($siteSettings['tawk_property_id'] ?? '');
    $tawkWidgetId = trim($siteSettings['tawk_widget_id'] ?? '') ?: 'default';

    // A pasted direct chat link (https://tawk.to/chat/{property}/{widget}) is enough to embed the widget.
    if ($tawkPropId === '' && preg_match('#tawk\.to/chat/([^/?]+)/?([^/?]*)#i', $siteSettings['tawk_direct_chat_link'] ?? '', $matches)) {
        $tawkPropId = $matches[1];
        $tawkWidgetId = $matches[2] ?: $tawkWidgetId;
    }

    $tawk = $enableTawk && $tawkPropId !== '';
@endphp

{{-- WhatsApp button; it sits above Tawk.to's own chat bubble when both are on. --}}
@if ($whatsappUrl)
    <div class="fixed right-4 md:right-6 z-40 print:hidden {{ $tawk ? 'bottom-40 md:bottom-24' : 'bottom-20 md:bottom-6' }}">
        <div class="relative group flex items-center">
            <div class="absolute right-full mr-3 px-3 py-1.5 bg-gray-900 text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 translate-x-2 group-hover:opacity-100 group-hover:translate-x-0 transition-all duration-200 pointer-events-none whitespace-nowrap hidden sm:block">
                Chat on WhatsApp
            </div>

            <a
                href="{{ $whatsappUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="w-13 h-13 md:w-14 md:h-14 rounded-full bg-[#25D366] hover:bg-[#20bd5a] text-white shadow-xl hover:shadow-2xl flex items-center justify-center transition-all duration-300 transform hover:scale-110 active:scale-95 focus:outline-none focus:ring-4 focus:ring-green-400/30"
                aria-label="Chat with us on WhatsApp"
                title="Chat on WhatsApp"
            >
                <svg class="w-7 h-7 fill-current drop-shadow-sm" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                </svg>
            </a>
        </div>
    </div>
@endif

{{-- Tawk.to live chat: its own bubble and popup window, open to guests. --}}
@if ($tawk)
    <script type="text/javascript">
        var Tawk_API = Tawk_API || {}, Tawk_LoadStart = new Date();
        // Lift the bubble above the mobile bottom navigation.
        Tawk_API.customStyle = {
            visibility: {
                desktop: { position: 'br', xOffset: 24, yOffset: 24 },
                mobile: { position: 'br', xOffset: 16, yOffset: 88 },
            },
        };
        @auth
            Tawk_API.visitor = { name: @js(auth()->user()->name), email: @js(auth()->user()->email) };
        @endauth
        (function () {
            var s1 = document.createElement('script'), s0 = document.getElementsByTagName('script')[0];
            s1.async = true;
            s1.src = 'https://embed.tawk.to/{{ rawurlencode($tawkPropId) }}/{{ rawurlencode($tawkWidgetId) }}';
            s1.charset = 'UTF-8';
            s1.setAttribute('crossorigin', '*');
            s0.parentNode.insertBefore(s1, s0);
        })();

        // Any element with data-open-chat opens the Tawk.to popup.
        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('[data-open-chat]');
            if (trigger && window.Tawk_API && typeof Tawk_API.maximize === 'function') {
                event.preventDefault();
                Tawk_API.maximize();
            }
        });
    </script>
@endif

{{-- Chat assistant: above the buttons that are on this page. --}}
@if (\App\Support\Chatbot\ChatbotGate::enabled())
    @include('frontend.partials.chatbot', ['below' => max(($whatsappUrl ? 1 : 0) + ($tawk ? 1 : 0), app('view')->shared('hasChatButton') ? 1 : 0)])
@endif
