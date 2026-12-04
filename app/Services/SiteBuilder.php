<?php

namespace App\Services;

use App\Models\Business;
use App\Models\GeneratedSite;
use App\Models\Section;
use App\Services\Generation\SiteGeneratorFactory;
use Illuminate\Support\Str;

/**
 * Orchestrates generate / regenerate / publish for a business's site.
 */
class SiteBuilder
{
    public function __construct(
        protected SiteGeneratorFactory $factory,
    ) {}

    public function generate(Business $business): GeneratedSite
    {
        $generator = $this->factory->make();
        $note = null;
        $used = $generator->name();

        try {
            $sections = $generator->generate($business);
        } catch (\Throwable $e) {
            // Gemini failed — fall back to the template generator, never block.
            $used = 'template';
            $note = 'Gemini generation failed ('.$e->getMessage().'); fell back to the template generator.';
            $sections = $this->factory->template()->generate($business);
        }

        $slug = $this->uniqueSlug($business);
        $site = GeneratedSite::create([
            'business_id' => $business->id,
            'slug' => $slug,
            'generator' => $used,
            'status' => 'draft',
            'title' => $business->name.' — '.$business->city,
            'tagline' => $business->description
                ? mb_strimwidth($business->description, 0, 140, '…')
                : null,
            'generation_note' => $note ?? 'Generated with the '.$used.' generator from verified sources only.',
        ]);

        $this->storeSections($site, $sections);

        return $site;
    }

    public function regenerateSection(GeneratedSite $site, string $key): ?Section
    {
        $generator = $this->factory->make();
        try {
            $data = $generator->regenerateSection($site->business, $key);
        } catch (\Throwable) {
            $data = $this->factory->template()->regenerateSection($site->business, $key);
        }

        if ($data === null) {
            return null;
        }

        $section = $site->sections()->where('key', $key)->first();
        if ($section) {
            $section->update([
                'title' => $data['title'],
                'body' => $data['body'],
                'source_refs' => $data['source_refs'] ?? [],
                'verified' => $data['verified'] ?? true,
            ]);

            return $section->fresh();
        }

        return $site->sections()->create([
            'key' => $data['key'],
            'title' => $data['title'],
            'body' => $data['body'],
            'source_refs' => $data['source_refs'] ?? [],
            'verified' => $data['verified'] ?? true,
            'sort_order' => $data['sort_order'] ?? 99,
        ]);
    }

    public function publish(GeneratedSite $site): GeneratedSite
    {
        $site->update(['status' => 'published', 'published_at' => now()]);

        return $site->fresh();
    }

    public function unpublish(GeneratedSite $site): GeneratedSite
    {
        $site->update(['status' => 'draft', 'published_at' => null]);

        return $site->fresh();
    }

    protected function storeSections(GeneratedSite $site, array $sections): void
    {
        foreach ($sections as $data) {
            $site->sections()->create([
                'key' => $data['key'],
                'title' => $data['title'],
                'body' => $data['body'],
                'source_refs' => $data['source_refs'] ?? [],
                'verified' => $data['verified'] ?? true,
                'sort_order' => $data['sort_order'] ?? 0,
            ]);
        }
    }

    protected function uniqueSlug(Business $business): string
    {
        $base = Str::slug($business->name.' '.$business->city);
        $slug = $base;
        $i = 2;
        while (GeneratedSite::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
