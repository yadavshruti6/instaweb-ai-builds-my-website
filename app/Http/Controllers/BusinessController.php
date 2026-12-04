<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\IntakeService;
use App\Services\SiteBuilder;
use Illuminate\Http\Request;

class BusinessController extends Controller
{
    public function index()
    {
        $businesses = Business::with(['generatedSites', 'sourceMaterials'])
            ->latest()
            ->get();

        return view('businesses.index', compact('businesses'));
    }

    public function create()
    {
        return view('businesses.create');
    }

    public function store(Request $request, IntakeService $intake)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:50',
            'hours' => 'nullable|string|max:500',
            'website' => 'nullable|url|max:500',
            'email' => 'nullable|email|max:255',
            'description' => 'nullable|string|max:2000',
            'services_text' => 'nullable|string|max:10000',
            'google_business_url' => 'nullable|url|max:1000',
            'google_business_text' => 'nullable|string|max:5000',
            'social_links' => 'nullable|array',
            'social_links.*' => 'nullable|url|max:1000',
            'social_links_text' => 'nullable|string|max:5000',
            'files' => 'nullable|array',
            'files.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,webp,txt,csv',
        ]);

        // Social links may arrive as an array or as one-per-line textarea.
        $data['social_links'] = array_values(array_filter(array_merge(
            $data['social_links'] ?? [],
            preg_split('/\r\n|\r|\n/', $data['social_links_text'] ?? '') ?: []
        ), fn ($u) => trim((string) $u) !== ''));

        $business = Business::create([
            'name' => $data['name'],
            'city' => $data['city'],
            'category' => $data['category'] ?? null,
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'hours' => $data['hours'] ?? null,
            'website' => $data['website'] ?? null,
            'email' => $data['email'] ?? null,
            'description' => $data['description'] ?? null,
            'services' => $this->parseServicesText($data['services_text'] ?? null),
            'google_business_url' => $data['google_business_url'] ?? null,
            'google_business_text' => $data['google_business_text'] ?? null,
        ]);

        $intake->process($business, $data, $request->file('files', []));

        return redirect()->route('businesses.show', $business)
            ->with('status', 'Business added. Sources collected — now generate the website.');
    }

    public function show(Business $business)
    {
        $business->load(['sourceMaterials', 'generatedSites.sections']);

        return view('businesses.show', compact('business'));
    }

    public function generate(Business $business, SiteBuilder $builder)
    {
        $site = $builder->generate($business);

        return redirect()->route('sites.edit', $site)
            ->with('status', 'Website generated with the '.$site->generator.' generator. Review, edit and publish it below.');
    }

    /**
     * Parse a pasted price list / services list.
     * Accepted lines: "Haircut — ₹1,549 (45 min)" or "Haircut | 1549" or just "Haircut".
     */
    protected function parseServicesText(?string $text): ?array
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        $services = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $price = null;
            $duration = null;
            if (preg_match('/\(([^)]*(?:min|mins|hour|hr)[^)]*)\)\s*$/iu', $line, $m)) {
                $duration = trim($m[1]);
                $line = trim(mb_substr($line, 0, -mb_strlen($m[0])));
            }
            if (preg_match('/[₹Rs.]?\s*([\d,]+(?:\.\d{1,2})?)\s*$/u', $line, $m)) {
                $price = '₹'.number_format((float) str_replace(',', '', $m[1]), 2);
                $line = trim(mb_substr($line, 0, -mb_strlen($m[0])));
                $line = rtrim($line, " \t-–—:|");
            }
            $services[] = ['name' => $line, 'price' => $price, 'duration' => $duration, 'note' => null];
        }

        return $services === [] ? null : $services;
    }
}
