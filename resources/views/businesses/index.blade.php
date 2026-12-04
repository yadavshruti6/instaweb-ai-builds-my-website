@extends('layouts.app')

@section('title', 'My businesses')

@section('content')
<h1>AI Builds My Website</h1>
<p class="muted">Share what a business has — name, city, links, files — and the app turns it into a ready-to-publish website. Every fact is traced to a source; anything unverified shows as “To be confirmed with the owner”.</p>

<p><a class="btn" href="{{ route('businesses.create') }}">+ Add a business</a></p>

@if ($businesses->isEmpty())
    <div class="card">
        <h3>No businesses yet</h3>
        <p class="muted">Add your first business to build its website. Or run <code>php artisan db:seed --class=DemoBusinessSeeder</code> to load the two demo businesses.</p>
    </div>
@else
    @foreach ($businesses as $business)
        <div class="card">
            <h3><a href="{{ route('businesses.show', $business) }}">{{ $business->name }}</a> <span class="muted">— {{ $business->city }}</span></h3>
            <p class="muted">
                {{ $business->category ?? 'Business' }}
                · {{ $business->sourceMaterials->count() }} source(s) collected
                · {{ $business->generatedSites->count() }} site(s) generated
            </p>
            @foreach ($business->generatedSites as $site)
                <p>
                    <span class="badge {{ $site->status }}">{{ ucfirst($site->status) }}</span>
                    <span class="badge {{ $site->generator }}">{{ $site->generator === 'gemini' ? 'Gemini AI' : 'Template generator' }}</span>
                    <a href="{{ route('sites.edit', $site) }}">Edit site</a>
                    @if ($site->isPublished())
                        · <a href="{{ $site->publicUrl() }}" target="_blank" rel="noopener">View public site ↗</a>
                    @endif
                </p>
            @endforeach
            <form class="inline" method="POST" action="{{ route('businesses.generate', $business) }}">
                @csrf
                <button class="btn secondary" type="submit">Generate website</button>
            </form>
        </div>
    @endforeach
@endif
@endsection
