<?php

namespace App\Services\Intake;

use Illuminate\Support\Facades\Http;

/**
 * Fetches a public URL server-side. Social sites and Google often block
 * scraping — a block is recorded as a fact ("source blocked/unreachable"),
 * never treated as a fatal error and never faked as content.
 */
class UrlFetcher
{
    /**
     * @return array{status: string, http_status: ?int, text: ?string, note: ?string}
     *         status is one of: ok | blocked | unreachable
     */
    public function fetch(string $url): array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36 InstaWebLabs-AI-Builds-My-Website/1.0',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            ])->timeout(15)->get($url);
        } catch (\Throwable $e) {
            return [
                'status' => 'unreachable',
                'http_status' => null,
                'text' => null,
                'note' => 'Fetch failed: '.$e->getMessage(),
            ];
        }

        $code = $response->status();

        if ($code === 403 || $code === 429 || $code === 401) {
            return [
                'status' => 'blocked',
                'http_status' => $code,
                'text' => null,
                'note' => "Source returned HTTP {$code} — the site blocks automated fetching. Content was not read.",
            ];
        }

        if (! $response->successful()) {
            return [
                'status' => 'unreachable',
                'http_status' => $code,
                'text' => null,
                'note' => "Source returned HTTP {$code}.",
            ];
        }

        // Strip scripts/styles first: pages like Instagram ship their whole
        // JS app + JSON in <script> tags, which would swamp the visible text.
        $body = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $response->body());
        $text = trim(strip_tags($body ?? ''));
        $text = preg_replace('/\s+/', ' ', $text ?? '');

        // Login walls (Instagram, Facebook, …) return HTTP 200 with a
        // "log in" page instead of content. Record that as blocked.
        if (mb_strlen($text) < 800 && preg_match('/log ?in/i', $text ?? '')) {
            return [
                'status' => 'blocked',
                'http_status' => $code,
                'text' => null,
                'note' => 'Source returned a login wall instead of public content — the site blocks automated fetching.',
            ];
        }

        return [
            'status' => 'ok',
            'http_status' => $code,
            'text' => mb_substr($text, 0, 20000),
            'note' => null,
        ];
    }
}
