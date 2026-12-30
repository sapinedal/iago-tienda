{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<url><loc>{{ url('/') }}</loc></url>
@foreach ($productos as $p)
<url><loc>{{ route('joya', $p->slug) }}</loc><lastmod>{{ $p->updated_at->toDateString() }}</lastmod></url>
@endforeach
</urlset>
