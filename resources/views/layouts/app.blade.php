<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'AI Builds My Website') — InstaWeb Labs</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="top">
    <div class="inner">
        <a class="brand" href="{{ route('home') }}">✨ AI Builds My Website</a>
        <nav>
            <a href="{{ route('home') }}">My businesses</a>
            <a href="{{ route('businesses.create') }}">+ New business</a>
        </nav>
    </div>
</header>
<main class="container">
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash" style="background:#fee2e2;border-color:#fecaca;">
            <ul style="margin:0;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>
<footer class="foot">
    AI Builds My Website — take-home assignment for InstaWeb Labs (Websites.co.in) · Built with Laravel + MySQL · Facts are only shown when verified from a source.
</footer>
</body>
</html>
