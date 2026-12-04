<?php

namespace App\Http\Controllers;

use App\Models\GeneratedSite;
use App\Models\Section;
use App\Services\SiteBuilder;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    /** Editor for a generated site (draft or published). */
    public function edit(GeneratedSite $site)
    {
        $site->load(['business', 'sections']);

        return view('sites.edit', compact('site'));
    }

    /** Edit one section's content. */
    public function updateSection(Request $request, GeneratedSite $site, Section $section)
    {
        abort_unless($section->generated_site_id === $site->id, 404);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:50000',
            'verified' => 'nullable|boolean',
        ]);

        $section->update([
            'title' => $data['title'],
            'body' => strip_tags($data['body'], '<p><ul><ol><li><strong><em><a><br><table><thead><tbody><tr><th><td><h2><h3><span><div>'),
            'verified' => (bool) ($data['verified'] ?? false),
        ]);

        return redirect()->route('sites.edit', $site)
            ->with('status', 'Section "'.$section->title.'" updated.');
    }

    /** Regenerate a single section from the current facts. */
    public function regenerateSection(GeneratedSite $site, Section $section, SiteBuilder $builder)
    {
        abort_unless($section->generated_site_id === $site->id, 404);

        $updated = $builder->regenerateSection($site, $section->key);

        return redirect()->route('sites.edit', $site)
            ->with('status', $updated
                ? 'Section "'.$updated->title.'" regenerated from the latest facts.'
                : 'Could not regenerate that section.');
    }

    public function publish(GeneratedSite $site, SiteBuilder $builder)
    {
        $builder->publish($site);

        return redirect()->route('sites.edit', $site)
            ->with('status', 'Published! Public URL: '.$site->fresh()->publicUrl());
    }

    public function unpublish(GeneratedSite $site, SiteBuilder $builder)
    {
        $builder->unpublish($site);

        return redirect()->route('sites.edit', $site)
            ->with('status', 'Site unpublished — it is a draft again.');
    }

    /** Public published page at /sites/{slug}. Drafts return 404. */
    public function show(string $slug)
    {
        $site = GeneratedSite::with(['business', 'sections'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return view('sites.public', compact('site'));
    }
}
