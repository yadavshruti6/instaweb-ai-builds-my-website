@extends('layouts.app')

@section('title', 'Add a business')

@section('content')
<h1>Add a business</h1>
<p class="muted">Share whatever the business owner has. Anything you leave blank stays unverified — the website will say “To be confirmed with the owner” instead of inventing it.</p>

<form method="POST" action="{{ route('businesses.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="grid2">
        <div>
            <label for="name">Business name *</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required>
        </div>
        <div>
            <label for="city">City *</label>
            <input type="text" id="city" name="city" value="{{ old('city') }}" required>
        </div>
        <div>
            <label for="category">Category (e.g. Cafe, Salon, Clinic)</label>
            <input type="text" id="category" name="category" value="{{ old('category') }}">
        </div>
        <div>
            <label for="website">Website URL</label>
            <input type="url" id="website" name="website" value="{{ old('website') }}" placeholder="https://…">
        </div>
        <div>
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone') }}">
        </div>
        <div>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}">
        </div>
    </div>

    <label for="address">Address</label>
    <input type="text" id="address" name="address" value="{{ old('address') }}">

    <label for="hours">Opening hours (e.g. Mon–Sun, 8:00 AM – 11:00 PM)</label>
    <input type="text" id="hours" name="hours" value="{{ old('hours') }}">

    <label for="description">About the business</label>
    <textarea id="description" name="description">{{ old('description') }}</textarea>

    <label for="services_text">Services / price list (one per line — e.g. “Haircut — ₹1,549 (45 min)”)</label>
    <textarea id="services_text" name="services_text" placeholder="Haircut — ₹1,549 (45 min)&#10;Hair Wash — ₹761 (30 min)">{{ old('services_text') }}</textarea>

    <h2>Links &amp; files</h2>
    <label for="google_business_url">Google Business listing URL</label>
    <input type="url" id="google_business_url" name="google_business_url" value="{{ old('google_business_url') }}" placeholder="https://maps.google.com/… or the business listing URL">

    <label for="google_business_text">Google Business listing (paste text if the link cannot be fetched)</label>
    <textarea id="google_business_text" name="google_business_text">{{ old('google_business_text') }}</textarea>

    <label for="social_links">Social media links (one per line)</label>
    <textarea id="social_links" name="social_links_text" placeholder="https://instagram.com/…&#10;https://facebook.com/…"></textarea>
    <p class="muted">Tip: Instagram and Facebook usually block automated fetching — the app records that as “source blocked” and keeps the link as a reference instead of failing.</p>

    <label for="files">Files — PDF, price list, photos (you can select several)</label>
    <input type="file" id="files" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.txt,.csv">

    <p style="margin-top:22px;"><button class="btn" type="submit">Save business &amp; collect sources</button></p>
</form>
@endsection
