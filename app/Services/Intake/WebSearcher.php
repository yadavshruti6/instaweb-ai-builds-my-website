<?php

namespace App\Services\Intake;

use Illuminate\Support\Facades\Http;

/**
 * Keyless web search via Bing's HTML results page.
 * Used to verify a business (e.g. disambiguate several businesses with
 * the same name) from public listings. Returns simple result rows.
 *
 * Note: DuckDuckGo's HTML endpoint was tried first but returns a bot-check
 * ("anomaly") page from this server, so Bing is the search backend.
 */
class WebSearcher
{
    /**
     * @return array<int, array{title: string, url: string, snippet: string}>
     */
    public function search(string $query, int $limit = 8): array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/120.0 Safari/537.36',
            ])->timeout(15)->get('https://www.bing.com/search', ['q' => $query]);
        } catch (\Throwable) {
            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $html = $response->body();
        $results = [];

        if (preg_match_all('/<li class="b_algo"[^>]*>(.*?)<\/li>/s', $html, $blocks)) {
            foreach ($blocks[1] as $block) {
                if (! preg_match('/<h2><a[^>]*href="([^"]+)"[^>]*>(.*?)<\/a>/s', $block, $m)) {
                    continue;
                }
                $url = $this->unwrapBingRedirect(html_entity_decode($m[1]));
                if ($url === '') {
                    continue;
                }
                $snippet = '';
                if (preg_match('/<div class="b_caption"[^>]*>.*?<p[^>]*>(.*?)<\/p>/s', $block, $s)) {
                    $snippet = trim(strip_tags(html_entity_decode($s[1])));
                }
                $results[] = [
                    'title' => trim(strip_tags(html_entity_decode($m[2]))),
                    'url' => $url,
                    'snippet' => $snippet,
                ];
                if (count($results) >= $limit) {
                    break;
                }
            }
        }

        return $results;
    }

    /**
     * Bing wraps result links as /ck/a?...&u=<base64("a1" + real URL)>.
     * Unwrap to the real destination.
     */
    protected function unwrapBingRedirect(string $url): string
    {
        if (! str_contains($url, '/ck/a?')) {
            return $url;
        }
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $qs);
        $encoded = $qs['u'] ?? '';
        if ($encoded === '' || ! str_starts_with($encoded, 'a1')) {
            return '';
        }
        // The value is a literal "a1" prefix followed by base64 of the real URL.
        $decoded = base64_decode(strtr(substr($encoded, 2), '-_', '+/'));
        if (! is_string($decoded) || ! str_starts_with($decoded, 'http')) {
            return '';
        }

        return $decoded;
    }
}
