@php
    use App\Support\Seo;

    $siteName = $siteSettings['site_name'] ?? config('app.name');
    // @section('x', $value) stores an escaped string; decode so {{ }} below escapes exactly once.
    $section = fn (string $name) => html_entity_decode(trim($__env->yieldContent($name)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $pageTitle = $section('title');
    $documentTitle = $section('document_title') ?: Seo::documentTitle($pageTitle !== '' ? $pageTitle : null);
    $metaDescription = $section('meta_description')
        ?: (Seo::get('seo_home_description') ?: ($siteSettings['site_tagline'] ?? 'The ultimate destination for seamless cross-border shopping from China to Bangladesh.'));
    $metaKeywords = $section('meta_keywords') ?: Seo::get('seo_default_keywords');
    $canonical = $section('canonical') ?: url()->current();
    $ogImage = $section('og_image') ?: Seo::defaultOgImage();
    $robots = Seo::robots($section('robots') ?: 'index, follow');
    $twitter = Seo::get('seo_twitter_handle');
    $twitter = $twitter ? '@' . ltrim($twitter, '@') : null;

    $gtm = Seo::trackingId('seo_gtm_id');
    $ga4 = Seo::trackingId('seo_ga4_id');
    $pixel = Seo::trackingId('seo_fb_pixel_id');
    $tiktok = Seo::trackingId('seo_tiktok_pixel_id');
    $clarity = Seo::trackingId('seo_clarity_id');
@endphp

<title>{{ $documentTitle }}</title>
<meta name="description" content="{{ \Illuminate\Support\Str::limit($metaDescription, 320, '') }}">
@if ($metaKeywords)
<meta name="keywords" content="{{ $metaKeywords }}">
@endif
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonical }}">
@foreach (Seo::verificationTags() as $name => $content)
<meta name="{{ $name }}" content="{{ $content }}">
@endforeach

<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:title" content="{{ $documentTitle }}">
<meta property="og:description" content="{{ \Illuminate\Support\Str::limit($metaDescription, 300, '') }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:alt" content="{{ $section('og_image_alt') ?: $pageTitle ?: $siteName }}">
<meta property="og:locale" content="{{ Seo::get('seo_og_locale', 'en_US') }}">
@if ($appId = Seo::get('seo_facebook_app_id'))
<meta property="fb:app_id" content="{{ $appId }}">
@endif

<meta name="twitter:card" content="summary_large_image">
@if ($twitter)
<meta name="twitter:site" content="{{ $twitter }}">
@endif
<meta name="twitter:title" content="{{ $documentTitle }}">
<meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit($metaDescription, 200, '') }}">
<meta name="twitter:image" content="{{ $ogImage }}">

<link rel="sitemap" type="application/xml" title="Sitemap" href="{{ route('sitemap') }}">

@stack('structured_data')

@php
    $tracking = \App\Support\Tracking::payload();
    $consent = \App\Support\Consent::class;
    $consentConfig = $consent::frontendConfig();
    // Scripts for a category the visitor hasn't accepted yet are rendered as text/plain;
    // vanilla-cookieconsent turns them on once they opt in (data-category).
    // Already-accepted scripts are rendered as normal scripts without data-category, so the library doesn't run them twice.
    $gate = fn (string $category) => $consent::has($category) ? '' : 'type="text/plain" data-category="' . $category . '"';
    $granted = fn (string $category) => $consent::has($category) ? 'granted' : 'denied';
@endphp
{{-- Google Consent Mode v2: must run before GTM / gtag.js. --}}
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('consent','default',{ad_storage:@js($granted('marketing')),ad_user_data:@js($granted('marketing')),ad_personalization:@js($granted('marketing')),analytics_storage:@js($granted('analytics')),functionality_storage:'granted',security_storage:'granted',wait_for_update:500});gtag('set','ads_data_redaction',@js($granted('marketing') === 'denied'));window.__consent=@json($consentConfig);@if ($tracking) window.__tracking=@json($tracking);@endif</script>
@if ($gtm)
<link rel="preconnect" href="https://www.googletagmanager.com">
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@js($gtm));</script>
@endif
@if ($ga4)
<script {!! $gate('analytics') !!} async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4 }}"></script>
<script {!! $gate('analytics') !!}>gtag('js',new Date());gtag('config',@js($ga4));</script>
@endif
@if ($pixel)
<script {!! $gate('marketing') !!}>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',@js($pixel));fbq('track','PageView');</script>
@endif
@if ($tiktok)
<script {!! $gate('marketing') !!}>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"];ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};ttq.load(@js($tiktok));ttq.page();}(window,document,'ttq');</script>
@endif
@if ($clarity)
<script {!! $gate('analytics') !!}>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,"clarity","script",@js($clarity));</script>
@endif
{!! $consent::gateHtml(Seo::get('seo_head_code'), Seo::get('seo_head_code_category', 'marketing')) !!}
