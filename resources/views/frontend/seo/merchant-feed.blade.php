{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">
<channel>
    <title>{{ $siteName }}</title>
    <link>{{ url('/') }}</link>
    <description>{{ $siteName }} product feed</description>
@foreach ($items as $item)
    <item>
        <g:id>{{ $item['id'] }}</g:id>
        <g:title>{{ $item['title'] }}</g:title>
        <g:description>{{ $item['description'] }}</g:description>
        <g:link>{{ $item['link'] }}</g:link>
        <g:image_link>{{ $item['image'] }}</g:image_link>
@foreach ($item['additional'] as $image)
        <g:additional_image_link>{{ $image }}</g:additional_image_link>
@endforeach
        <g:availability>{{ $item['availability'] }}</g:availability>
        <g:price>{{ $item['price'] }}</g:price>
@if ($item['sale_price'])
        <g:sale_price>{{ $item['sale_price'] }}</g:sale_price>
@endif
        <g:condition>new</g:condition>
@if ($item['brand'])
        <g:brand>{{ $item['brand'] }}</g:brand>
@endif
        <g:identifier_exists>no</g:identifier_exists>
@if ($item['type'])
        <g:product_type>{{ $item['type'] }}</g:product_type>
@endif
@if ($item['weight'])
        <g:shipping_weight>{{ $item['weight'] }}</g:shipping_weight>
@endif
        <g:shipping><g:country>{{ $country }}</g:country></g:shipping>
    </item>
@endforeach
</channel>
</rss>
