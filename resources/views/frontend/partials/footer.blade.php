@php
    $settings = $siteSettings;
    $socialLinks = array_values(array_filter([
        ! empty($settings['facebook_url']) ? ['href' => $settings['facebook_url'], 'icon' => 'facebook', 'label' => 'Facebook', 'bg' => 'bg-blue-600 hover:bg-teal-900'] : null,
        ! empty($settings['youtube_url']) ? ['href' => $settings['youtube_url'], 'icon' => 'youtube', 'label' => 'YouTube', 'bg' => 'bg-red-600 hover:bg-red-700'] : null,
        ! empty($settings['instagram_url']) ? ['href' => $settings['instagram_url'], 'icon' => 'instagram', 'label' => 'Instagram', 'bg' => 'bg-pink-600 hover:bg-pink-700'] : null,
        ! empty($settings['whatsapp_number']) ? ['href' => 'https://wa.me/'.preg_replace('/\D/', '', $settings['whatsapp_number']), 'icon' => 'whatsapp', 'label' => 'WhatsApp', 'bg' => 'bg-green-500 hover:bg-green-600'] : null,
        ! empty($settings['tiktok_url']) ? ['href' => $settings['tiktok_url'], 'icon' => null, 'label' => 'TikTok', 'bg' => 'bg-gray-900 hover:bg-gray-800'] : null,
    ]));
@endphp

<footer class="bg-gray-50 pt-16 pb-8 border-t border-gray-200 mt-12">
    {{-- Partner Logos --}}
    @if ($footer['show_partners'] && $globalPartners->isNotEmpty())
        <div class="container mx-auto px-6 mb-12 border-b border-gray-200 pb-12 flex flex-wrap justify-center gap-8">
            @foreach ($globalPartners as $partner)
                <a
                    href="{{ $partner->link_url ?: '#' }}"
                    @if ($partner->link_url && str_starts_with($partner->link_url, 'http')) target="_blank" rel="noopener" @endif
                    class="h-12 w-32 bg-gray-200 rounded opacity-50 flex items-center justify-center font-bold text-gray-500 hover:opacity-80 transition"
                >
                    @if ($partner->logo_url)
                        <img src="{{ $partner->logo_url }}" alt="{{ $partner->name }}" loading="lazy" class="max-h-8 max-w-[80%] object-contain" />
                    @else
                        <span>{{ $partner->name }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    @endif

    {{-- Main Footer --}}
    <div class="container mx-auto px-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12">
        {{-- About --}}
        <div>
            <a href="{{ route('home') }}" class="inline-block mb-6">
                @if ($footer['logo_url'])
                    <img src="{{ $footer['logo_url'] }}" alt="{{ $footer['site_name'] }}" loading="lazy" class="h-10 w-auto max-w-[200px] object-contain" />
                @else
                    <span class="text-xl font-black text-teal-600">{{ $footer['site_name'] }}</span>
                @endif
            </a>
            @if ($footer['description'])
                <p class="text-sm text-gray-600 leading-relaxed mb-6 whitespace-pre-line">{{ $footer['description'] }}</p>
            @endif
        </div>

        {{-- Contact --}}
        <div>
            <h2 class="text-lg font-bold text-gray-800 mb-6">{{ $footer['footer_contact_title'] }}</h2>
            <address class="not-italic">
                <ul class="space-y-4 text-sm text-gray-600">
                    @if (! empty($settings['contact_address']))
                        <li class="flex items-start gap-3">
                            <x-shop.icon name="MapPin" :size="18" class="text-teal-500 flex-shrink-0 mt-0.5" />
                            <span>{{ $settings['contact_address'] }}</span>
                        </li>
                    @endif
                    @if (! empty($settings['contact_phone']))
                        <li class="flex items-center gap-3">
                            <x-shop.icon name="Phone" :size="18" class="text-teal-500 flex-shrink-0" />
                            <a href="tel:{{ $settings['contact_phone'] }}" class="hover:text-teal-600 transition">{{ $settings['contact_phone'] }}</a>
                        </li>
                    @endif
                    @if (! empty($settings['contact_email']))
                        <li class="flex items-center gap-3">
                            <x-shop.icon name="Mail" :size="18" class="text-teal-500 flex-shrink-0" />
                            <a href="mailto:{{ $settings['contact_email'] }}" class="hover:text-teal-600 transition">{{ $settings['contact_email'] }}</a>
                        </li>
                    @endif
                </ul>
            </address>
        </div>

        {{-- Information --}}
        <nav aria-label="{{ $footer['footer_links_title'] }}">
            <h2 class="text-lg font-bold text-gray-800 mb-6">{{ $footer['footer_links_title'] }}</h2>
            <ul class="space-y-3 text-sm text-gray-600">
                @foreach ($footer['links'] as $link)
                    <li>
                        <a
                            href="{{ $link['url'] }}"
                            @if (str_starts_with($link['url'], 'http')) target="_blank" rel="noopener" @endif
                            class="hover:text-teal-600 transition"
                        >{{ $link['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Social & Apps --}}
        <div>
            <h2 class="text-lg font-bold text-gray-800 mb-6">{{ $footer['footer_social_title'] }}</h2>
            <div class="flex flex-wrap gap-3 mb-8">
                @forelse ($socialLinks as $link)
                    <a
                        href="{{ $link['href'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="{{ $link['label'] }}"
                        @class(['w-10 h-10 rounded-full text-white flex items-center justify-center transition', $link['bg']])
                    >
                        @switch($link['icon'])
                            @case('facebook')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                                @break
                            @case('youtube')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.95-1.96C18.88 4 12 4 12 4s-6.88 0-8.59.46A2.78 2.78 0 0 0 1.46 6.42 29 29 0 0 0 1 12a29 29 0 0 0 .46 5.58 2.78 2.78 0 0 0 1.95 1.96C5.12 20 12 20 12 20s6.88 0 8.59-.46a2.78 2.78 0 0 0 1.96-1.96A29 29 0 0 0 23 12a29 29 0 0 0-.46-5.58z"/><polygon fill="white" points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02"/></svg>
                                @break
                            @case('instagram')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                                @break
                            @case('whatsapp')
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                @break
                            @default
                                <span class="text-xs font-bold">TT</span>
                        @endswitch
                    </a>
                @empty
                    <p class="text-sm text-gray-400 italic">No social links configured yet.</p>
                @endforelse
            </div>

            @if ($footer['footer_app_store_url'] || $footer['footer_play_store_url'])
                <h2 class="text-lg font-bold text-gray-800 mb-4">{{ $footer['footer_app_title'] }}</h2>
                <div class="flex flex-col gap-3">
                    @if ($footer['footer_app_store_url'])
                        <a href="{{ $footer['footer_app_store_url'] }}" target="_blank" rel="noopener" class="bg-gray-900 text-white px-4 py-2 rounded-lg flex items-center gap-2 hover:bg-gray-800 transition max-w-[160px]">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/3/3c/Download_on_the_App_Store_Badge.svg" alt="Download on the App Store" loading="lazy" class="h-6" />
                        </a>
                    @endif
                    @if ($footer['footer_play_store_url'])
                        <a href="{{ $footer['footer_play_store_url'] }}" target="_blank" rel="noopener" class="bg-gray-900 text-white px-4 py-2 rounded-lg flex items-center gap-2 hover:bg-gray-800 transition max-w-[160px]">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/7/78/Google_Play_Store_badge_EN.svg" alt="Get it on Google Play" loading="lazy" class="h-6" />
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="container mx-auto px-6 mt-12 pt-6 border-t border-gray-200 text-center text-sm text-gray-500">
        {{ $footer['copyright'] }}
        @if (\App\Support\Consent::enabled())
            <span class="mx-2 text-gray-300">·</span>
            <button type="button" data-cc="show-preferencesModal" class="hover:text-teal-600 transition underline-offset-2 hover:underline">Cookie settings</button>
        @endif
    </div>
</footer>
