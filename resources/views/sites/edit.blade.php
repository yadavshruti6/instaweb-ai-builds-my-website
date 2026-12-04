@extends('layouts.app')

@section('title', 'Edit site — '.$site->title)

@section('content')
<h1>Edit website</h1>
<p class="muted">{{ $site->business->name }} · {{ $site->business->city }}</p>

<p>
    <span class="badge {{ $site->status }}">{{ ucfirst($site->status) }}</span>
    <span class="badge {{ $site->generator }}">{{ $site->generator === 'gemini' ? 'Gemini AI' : 'Template generator' }}</span>
    <span class="muted">{{ $site->generation_note }}</span>
</p>

<p>
    @if ($site->isPublished())
        <a class="btn" href="{{ $site->publicUrl() }}" target="_blank" rel="noopener">View public site ↗</a>
        <form class="inline" method="POST" action="{{ route('sites.unpublish', $site) }}">
            @csrf
            <button class="btn secondary" type="submit">Unpublish</button>
        </form>
    @else
        <form class="inline" method="POST" action="{{ route('sites.publish', $site) }}">
            @csrf
            <button class="btn" type="submit">Publish to public URL</button>
        </form>
        <span class="muted">Public URL will be <code>/sites/{{ $site->slug }}</code></span>
    @endif
</p>

@foreach ($site->sections as $section)
    <div class="card">
        <h3>{{ $section->title }} <span class="muted">({{ $section->key }})</span>
            @unless($section->verified) <span class="badge draft">unverified</span> @endunless
        </h3>
        <div>{!! $section->body !!}</div>
        @if(!empty($section->source_refs))
            <p class="src">Sources:
                @foreach($section->source_refs as $ref)
                    <a href="{{ $ref['url'] }}" target="_blank" rel="noopener">{{ $ref['label'] }}</a>@if(!$loop->last), @endif
                @endforeach
            </p>
        @endif
        <details>
            <summary>Edit this section</summary>
            <form method="POST" action="{{ route('sites.sections.update', [$site, $section]) }}">
                @csrf
                @method('PATCH')
                <label>Title</label>
                <input type="text" name="title" value="{{ $section->title }}" required>
                <label>Content (simple HTML allowed: p, ul, li, strong, a, table)</label>
                <textarea name="body" rows="6">{{ $section->body }}</textarea>
                <label><input type="checkbox" name="verified" value="1" @checked($section->verified)> Facts in this section are verified from a source</label>
                <p><button class="btn" type="submit">Save section</button></p>
            </form>
            <form method="POST" action="{{ route('sites.sections.regenerate', [$site, $section]) }}">
                @csrf
                <button class="btn secondary" type="submit">Regenerate this section</button>
            </form>
        </details>
    </div>
@endforeach
@endsection
