<?php

namespace App\Services\Generation;

use App\Models\Business;
use Illuminate\Support\Facades\Http;

/**
 * Google Gemini generator (Gemini 2.0 Flash via the REST API, key from
 * GEMINI_API_KEY in .env — never committed). The prompt carries ONLY the
 * verified facts collected at intake and instructs the model to return
 * JSON sections with a source for every claim. Anything the model cannot
 * source must come back verified=false so the site renders
 * "To be confirmed with the owner". Any API failure throws, and the
 * factory falls back to the template generator.
 */
class GeminiSiteGenerator implements SiteGeneratorInterface
{
    public function __construct(
        protected TemplateSiteGenerator $template,
        protected ?string $apiKey = null,
    ) {
        $this->apiKey = $apiKey ?? config('services.gemini.key');
    }

    public function name(): string
    {
        return 'gemini';
    }

    public function generate(Business $business): array
    {
        $sections = $this->callGemini($business, null);
        if ($sections === null) {
            throw new \RuntimeException('Gemini did not return usable sections.');
        }

        return $sections;
    }

    public function regenerateSection(Business $business, string $key): ?array
    {
        $sections = $this->callGemini($business, $key);

        return $sections[0] ?? null;
    }

    /** @return array<int, array>|null */
    protected function callGemini(Business $business, ?string $onlyKey): ?array
    {
        if (empty($this->apiKey)) {
            throw new \RuntimeException('GEMINI_API_KEY is not configured.');
        }

        $facts = $this->factsPayload($business);
        $keys = $onlyKey ? [$onlyKey] : ['hero', 'about', 'services', 'pricing', 'hours', 'contact'];

        $prompt = "You build a small business website from VERIFIED facts only.\n"
            ."Business facts (JSON):\n".json_encode($facts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n\n"
            ."Rules:\n"
            ."- NEVER invent facts. Do not invent phone numbers, addresses, prices, hours, services or claims.\n"
            ."- Only use facts present in the JSON above. If a fact is missing, set verified=false and use the exact body text: \"To be confirmed with the owner\".\n"
            ."- Write warm, professional copy in simple English.\n"
            ."- Return ONLY a JSON array (no markdown fences, no commentary) of section objects for these keys: ".implode(', ', $keys).".\n"
            ."- Each object: {\"key\": string, \"title\": string, \"body\": string (simple HTML: p, ul, li, table, strong, a), \"verified\": boolean}.\n"
            ."- Body HTML must not contain script tags or inline event handlers.";

        $response = Http::timeout(60)->post(
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key='.$this->apiKey,
            [
                'contents' => [[
                    'parts' => [['text' => $prompt]],
                ]],
                'generationConfig' => ['temperature' => 0.3],
            ]
        );

        if (! $response->successful()) {
            throw new \RuntimeException('Gemini API error: HTTP '.$response->status());
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        $text = trim($text);
        $text = preg_replace('/^```(?:json)?\s*/i', '', $text);
        $text = preg_replace('/\s*```$/', '', $text);

        $decoded = json_decode($text, true);
        if (! is_array($decoded)) {
            return null;
        }

        $sections = [];
        foreach ($decoded as $i => $s) {
            if (! is_array($s) || empty($s['key']) || empty($s['body'])) {
                continue;
            }
            if ($onlyKey && $s['key'] !== $onlyKey) {
                continue;
            }
            $sections[] = [
                'key' => $s['key'],
                'title' => $s['title'] ?? ucfirst($s['key']),
                'body' => $this->sanitizeHtml($s['body']),
                'source_refs' => $this->templateSourceRefs($business),
                'verified' => (bool) ($s['verified'] ?? true),
                'sort_order' => $i,
            ];
        }

        return $sections === [] ? null : $sections;
    }

    protected function factsPayload(Business $business): array
    {
        return [
            'name' => $business->name,
            'city' => $business->city,
            'category' => $business->category,
            'address' => $business->address,
            'phone' => $business->phone,
            'hours' => $business->hours,
            'website' => $business->website,
            'email' => $business->email,
            'description' => $business->description,
            'services' => $business->services,
            'sources' => $business->sourceMaterials->map(fn ($m) => [
                'kind' => $m->kind,
                'label' => $m->label,
                'url' => $m->url,
                'status' => $m->fetch_status,
                'text' => $m->raw_text ? mb_substr($m->raw_text, 0, 4000) : null,
            ])->values()->all(),
        ];
    }

    protected function templateSourceRefs(Business $business): array
    {
        $refs = [];
        if ($business->website) {
            $refs[] = ['label' => 'Business website', 'url' => $business->website];
        }
        if ($business->google_business_url) {
            $refs[] = ['label' => 'Google Business listing', 'url' => $business->google_business_url];
        }

        return $refs;
    }

    protected function sanitizeHtml(string $html): string
    {
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
        $html = preg_replace('/\son\w+="[^"]*"/i', '', $html);

        return strip_tags($html, '<p><ul><ol><li><strong><em><a><br><table><thead><tbody><tr><th><td><h2><h3><span><div>');
    }
}
