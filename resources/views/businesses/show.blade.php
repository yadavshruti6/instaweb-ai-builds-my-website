@extends('layouts.app')

@section('title', $business->name.' — '.$business->city)

@section('content')
<h1>{{ $business->name }}</h1>
<p class="muted">{{ $business->category ?? 'Business' }} · {{ $business->city }}</p>

<div class="card">
    <h3>Facts on file</h3>
    <table>
        <tr><th>Address</th><td>{{ $business->address ?? '— not provided' }}</td></tr>
        <tr><th>Phone</th><td>{{ $business->phone ?? '— not provided' }}</td></tr>
        <tr><th>Hours</th><td>{{ $business->hours ?? '— not provided' }}</td></tr>
        <tr><th>Website</th><td>@if($business->website)<a href="{{ $business->website }}" target="_blank" rel="noopener">{{ $business->website }}</a>@else — not provided @endif</td></tr>
        <tr><th>Email</th><td>{{ $business->email ?? '— not provided' }}</td></tr>
        <tr><th>About</th><td>{{ $business->description ?? '— not provided' }}</td></tr>
        <tr><th>Services</th><td>
            @if(!empty($business->services))
                <ul>@foreach($business->services as $s)<li>{{ $s['name'] }}@if(!empty($s['price'])) — {{ $s['price'] }}@endif @if(!empty($s['duration'])) ({{ $s['duration'] }})@endif</li>@endforeach</ul>
            @else — not provided @endif
        </td></tr>
    </table>
</div>

<div class="card">
    <h3>Generated websites</h3>
    @forelse ($business->generatedSites as $site)
        <p>
            <span class="badge {{ $site->status }}">{{ ucfirst($site->status) }}</span>
            <span class="badge {{ $site->generator }}">{{ $site->generator === 'gemini' ? 'Gemini AI' : 'Template generator' }}</span>
            <strong>{{ $site->title }}</strong>
            <a href="{{ route('sites.edit', $site) }}">Edit</a>
            @if ($site->isPublished())
                · <a href="{{ $site->publicUrl() }}" target="_blank" rel="noopener">View public site ↗</a>
            @endif
            <br><span class="muted">{{ $site->generation_note }}</span>
        </p>
    @empty
        <p class="muted">No website generated yet.</p>
    @endforelse
    <form method="POST" action="{{ route('businesses.generate', $business) }}">
        @csrf
        <button class="btn" type="submit">Generate website</button>
    </form>
</div>

<div class="card">
    <h3>Source materials ({{ $business->sourceMaterials->count() }})</h3>
    @forelse ($business->sourceMaterials as $m)
        <p>
            <strong>{{ ucfirst(str_replace('_', ' ', $m->kind)) }}</strong>
            — {{ $m->label ?? '' }}
            @if($m->url) <a href="{{ $m->url }}" target="_blank" rel="noopener">{{ Str::limit($m->url, 60) }}</a> @endif
            @if($m->file_path) <span class="muted">file: {{ $m->file_path }}</span> @endif
            <br>
            <span class="badge">{{ $m->fetch_status }}</span>
            @if($m->fetch_note) <span class="muted">{{ $m->fetch_note }}</span> @endif
            @if($m->raw_text) <br><span class="muted">{{ Str::limit($m->raw_text, 200) }}</span> @endif
        </p>
    @empty
        <p class="muted">No sources collected yet.</p>
    @endforelse
</div>
@endsection
