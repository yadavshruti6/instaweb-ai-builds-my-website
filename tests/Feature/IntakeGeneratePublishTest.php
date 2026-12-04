<?php

namespace Tests\Feature;

use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IntakeGeneratePublishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        // No real network in tests: every URL fetch / search returns an empty 200.
        Http::fake(['*' => Http::response('', 200)]);
    }

    public function test_intake_generate_edit_regenerate_publish_flow(): void
    {
        // 1. Intake: business + links + a price-list file, no phone (unverified).
        $response = $this->post('/businesses', [
            'name' => 'Test Cafe',
            'city' => 'Pune',
            'category' => 'Cafe',
            'address' => '1 MG Road, Pune',
            'hours' => 'Monday – Sunday: 9:00 AM – 10:00 PM',
            'website' => 'https://example.com/test-cafe',
            'description' => 'A small neighbourhood cafe.',
            'services_text' => "Filter Coffee — ₹120\nMasala Chai — ₹90 (10 min)",
            'google_business_url' => 'https://example.com/test-cafe/listing',
            'social_links' => ['https://instagram.com/testcafe'],
            'files' => [
                UploadedFile::fake()->createWithContent('price-list.txt', "Cold Coffee — ₹150\nSandwich — ₹180"),
            ],
        ]);

        $response->assertRedirect();
        $business = Business::firstOrFail();
        $this->assertSame('Test Cafe', $business->name);
        $this->assertCount(2, $business->services); // parsed from services_text
        $this->assertSame('₹120.00', $business->services[0]['price']);
        $this->assertNotEmpty($business->sourceMaterials); // links + file + search recorded

        // 2. Generate: template generator (no Gemini key in tests).
        $response = $this->post(route('businesses.generate', $business));
        $response->assertRedirect();
        $site = $business->fresh()->generatedSites()->firstOrFail();
        $this->assertSame('template', $site->generator);
        $this->assertSame('draft', $site->status);
        $this->assertSame('test-cafe-pune', $site->slug);
        $this->assertCount(6, $site->sections);

        // Golden rule: no phone was provided, so contact must NOT invent one.
        $contact = $site->sections()->where('key', 'contact')->firstOrFail();
        $this->assertStringContainsString('To be confirmed with the owner', $contact->body);
        $this->assertStringNotContainsString('+91', $contact->body);

        // 3. Public URL of a draft is 404.
        $this->get('/sites/'.$site->slug)->assertNotFound();

        // 4. Edit a section.
        $about = $site->sections()->where('key', 'about')->firstOrFail();
        $this->patch(route('sites.sections.update', [$site, $about]), [
            'title' => 'About our cafe',
            'body' => '<p>Edited about text.</p>',
            'verified' => '1',
        ])->assertRedirect();
        $this->assertSame('Edited about text.', strip_tags($about->fresh()->body));

        // 5. Regenerate a single section (restores generated content).
        $this->post(route('sites.sections.regenerate', [$site, $about]))->assertRedirect();
        $this->assertStringContainsString('neighbourhood cafe', $about->fresh()->body);

        // 6. Publish and verify the public page.
        $this->post(route('sites.publish', $site))->assertRedirect();
        $this->assertSame('published', $site->fresh()->status);

        $public = $this->get('/sites/'.$site->slug);
        $public->assertOk();
        $public->assertSee('Test Cafe');
        $public->assertSee('1 MG Road, Pune');
        $public->assertSee('Filter Coffee');
        $public->assertSee('To be confirmed with the owner'); // phone still unverified
    }

    public function test_demo_seeder_builds_two_published_sites(): void
    {
        $this->seed(\Database\Seeders\DemoBusinessSeeder::class);

        $this->assertSame(2, Business::count());
        $this->assertSame(2, \App\Models\GeneratedSite::where('status', 'published')->count());

        $blueTokai = Business::where('name', 'Blue Tokai Coffee Roasters')->firstOrFail();
        $site = $blueTokai->generatedSites()->where('status', 'published')->firstOrFail();
        $this->get('/sites/'.$site->slug)->assertOk()->assertSee('Blue Tokai Coffee Roasters')
            ->assertSee('+91 97177 65218');

        $enrich = Business::where('name', 'Enrich Salon')->firstOrFail();
        $site2 = $enrich->generatedSites()->where('status', 'published')->firstOrFail();
        $this->get('/sites/'.$site2->slug)->assertOk()->assertSee('Enrich Salon')
            ->assertSee('₹1,548.75');
    }
}
