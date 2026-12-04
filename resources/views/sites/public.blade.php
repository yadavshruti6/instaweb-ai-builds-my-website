<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $site->business->name }} — {{ $site->business->city }}</title>
    <meta name="description" content="{{ $site->tagline ?? $site->business->name.' in '.$site->business->city }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@foreach ($site->sections->where('key', 'hero') as $section)
    <header class="site-hero">
        <h1>{{ $site->business->name }}</h1>
        {!! $section->body !!}
    </header>
@endforeach
<main class="container">
    @foreach ($site->sections->where('key', '!=', 'hero') as $section)
        <section class="site-section">
            <h2>{{ $section->title }}</h2>
            {!! $section->body !!}
            @if(!empty($section->source_refs))
                <p class="src">Sources:
                    @foreach($section->source_refs as $ref)
                        <a href="{{ $ref['url'] }}" target="_blank" rel="noopener">{{ $ref['label'] }}</a>@if(!$loop->last), @endif
                    @endforeach
                </p>
            @endif
        </section>
    @endforeach
</main>
<footer class="site-footer">
    {{ $site->business->name }} · {{ $site->business->city }}
    · Website built with AI Builds My Website (InstaWeb Labs demo)
</footer>
</body>
</html>
