<?php

namespace App\Services;

use App\Models\Business;
use App\Models\SourceMaterial;
use App\Services\Intake\PdfTextExtractor;
use App\Services\Intake\UrlFetcher;
use App\Services\Intake\WebSearcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Intake: takes what a business owner shares (name/city, links, files)
 * and turns it into stored facts + source materials.
 *
 * - Uploaded PDFs / price lists: text is extracted and stored.
 * - Public URLs (website, social links, Google Business): fetched
 *   server-side; blocks are recorded, never faked.
 * - A keyless web search runs for verification / same-name disambiguation.
 * - Phone / email found in extracted text fill empty business fields.
 */
class IntakeService
{
    public function __construct(
        protected PdfTextExtractor $pdf,
        protected UrlFetcher $fetcher,
        protected WebSearcher $searcher,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated intake input
     * @param  array<int, UploadedFile>  $files
     */
    public function process(Business $business, array $data, array $files = []): Business
    {
        // Social links
        foreach ($data['social_links'] ?? [] as $url) {
            $url = trim((string) $url);
            if ($url === '') {
                continue;
            }
            $result = $this->fetcher->fetch($url);
            $business->sourceMaterials()->create([
                'kind' => 'social_link',
                'label' => parse_url($url, PHP_URL_HOST) ?: 'Social link',
                'url' => $url,
                'raw_text' => $result['text'],
                'fetch_status' => $result['status'],
                'fetch_note' => $result['note'],
                'fetched_at' => now(),
            ]);
        }

        // Google Business listing
        if (! empty($data['google_business_url'])) {
            $url = trim($data['google_business_url']);
            $result = $this->fetcher->fetch($url);
            $business->sourceMaterials()->create([
                'kind' => 'google_business',
                'label' => 'Google Business listing',
                'url' => $url,
                'raw_text' => $result['text'],
                'fetch_status' => $result['status'],
                'fetch_note' => $result['note'],
                'fetched_at' => now(),
            ]);
        }

        // Uploaded files: PDFs and price lists (text or PDF), photos
        foreach ($files as $file) {
            $this->processUpload($business, $file);
        }

        // Web search for verification / disambiguation
        $results = $this->searcher->search($business->name.' '.$business->city);
        if ($results !== []) {
            $text = collect($results)->map(fn ($r) => $r['title'].' — '.$r['url'])->implode("\n");
            $business->sourceMaterials()->create([
                'kind' => 'web_search',
                'label' => 'Web search: '.$business->name.' '.$business->city,
                'raw_text' => $text,
                'fetch_status' => 'ok',
                'fetched_at' => now(),
            ]);
        }

        $this->fillMissingFacts($business);

        return $business->fresh();
    }

    protected function processUpload(Business $business, UploadedFile $file): void
    {
        $path = $file->store('uploads', 'local');
        $ext = strtolower($file->getClientOriginalExtension());
        $isPdf = $ext === 'pdf' || $file->getMimeType() === 'application/pdf';
        $isImage = str_starts_with((string) $file->getMimeType(), 'image/');

        $kind = $isPdf ? 'pdf' : ($isImage ? 'photo' : 'price_list');
        $text = null;
        $status = 'ok';
        $note = null;

        if ($isPdf) {
            $text = $this->pdf->extract(Storage::disk('local')->path($path));
            if ($text === '') {
                $status = 'unreachable';
                $note = 'No text could be extracted from this PDF (it may be scanned images).';
            }
        } elseif (! $isImage) {
            $text = trim((string) Storage::disk('local')->get($path));
        }

        $business->sourceMaterials()->create([
            'kind' => $kind,
            'label' => $file->getClientOriginalName(),
            'file_path' => $path,
            'raw_text' => $text,
            'fetch_status' => $status,
            'fetch_note' => $note,
            'fetched_at' => now(),
        ]);
    }

    /** Fill empty phone/email from extracted material text. Never overwrites owner input. */
    protected function fillMissingFacts(Business $business): void
    {
        $updates = [];
        $texts = $business->sourceMaterials()
            ->whereNotNull('raw_text')
            ->pluck('raw_text')
            ->implode("\n");

        if (empty($business->phone) && preg_match('/(?:\+91[\s-]?)?[6-9]\d{4}[\s-]?\d{5}/', $texts, $m)) {
            $updates['phone'] = trim($m[0]);
        }
        if (empty($business->email) && preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $texts, $m)) {
            $updates['email'] = trim($m[0]);
        }

        if ($updates !== []) {
            $business->update($updates);
        }
    }
}
