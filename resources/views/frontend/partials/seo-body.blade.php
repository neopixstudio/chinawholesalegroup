@php($gtm = \App\Support\Seo::trackingId('seo_gtm_id'))
@if ($gtm)
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtm }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif
@if (($pixel = \App\Support\Seo::trackingId('seo_fb_pixel_id')) && \App\Support\Consent::has('marketing'))
<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id={{ $pixel }}&ev=PageView&noscript=1"></noscript>
@endif
{!! \App\Support\Consent::gateHtml(\App\Support\Seo::get('seo_body_code'), \App\Support\Seo::get('seo_body_code_category', 'marketing')) !!}
