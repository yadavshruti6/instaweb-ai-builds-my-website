<?php

namespace App\Services\Generation;

use App\Models\Business;

/**
 * Deterministic, no-AI generator. Builds a real, good-looking site using
 * ONLY the facts stored on the business + its source materials.
 * Used when no GEMINI_API_KEY is configured (or Gemini fails), and as the
 * reference implementation for the golden rule: missing facts render as
 * "To be confirmed with the owner" — never invented.
 */
class TemplateSiteGenerator implements SiteGeneratorInterface
{
    public function name(): string
    {
        return 'template';
    }

    public function generate(Business $business): array
    {
        $sections = [];
        foreach (['hero', 'about', 'services', 'pricing', 'hours', 'contact'] as $i => $key) {
            $section = $this->buildSection($business, $key);
            if ($section !== null) {
                $section['sort_order'] = $i;
                $sections[] = $section;
            }
        }

        return $sections;
    }

    public function regenerateSection(Business $business, string $key): ?array
    {
        return $this->buildSection($business, $key);
    }

    protected function buildSection(Business $business, string $key): ?array
    {
        return match ($key) {
            'hero' => $this->hero($business),
            'about' => $this->about($business),
            'services' => $this->services($business),
            'pricing' => $this->pricing($business),
            'hours' => $this->hours($business),
            'contact' => $this->contact($business),
            default => null,
        };
    }

    /** Sources attached to a section: the business's own website / Google listing / social links. */
    protected function sourceRefs(Business $business): array
    {
        $refs = [];
        if ($business->website) {
            $refs[] = ['label' => 'Business website', 'url' => $business->website];
        }
        if ($business->google_business_url) {
            $refs[] = ['label' => 'Google Business listing', 'url' => $business->google_business_url];
        }
        foreach ($business->sourceMaterials()->where('kind', 'social_link')->get() as $m) {
            if ($m->url) {
                $refs[] = ['label' => $m->label ?: 'Social profile', 'url' => $m->url];
            }
        }

        return $refs;
    }

    protected function toConfirm(string $what): string
    {
        return '<p class="tbc">'.e($what).': <strong>To be confirmed with the owner</strong></p>';
    }

    protected function hero(Business $business): array
    {
        $tagline = $business->description
            ? e(mb_strimwidth($business->description, 0, 160, '…'))
            : e(($business->category ?? 'Business').' in '.$business->city);
        $body = '<p class="hero-tagline">'.$tagline.'</p>'
            .'<p class="hero-city">'.e($business->city).'</p>';

        return [
            'key' => 'hero',
            'title' => $business->name,
            'body' => $body,
            'source_refs' => $this->sourceRefs($business),
            'verified' => true,
            'sort_order' => 0,
        ];
    }

    protected function about(Business $business): array
    {
        if ($business->description) {
            $body = '<p>'.nl2br(e($business->description)).'</p>';
            $verified = true;
        } else {
            $body = $this->toConfirm('About this business');
            $verified = false;
        }

        return [
            'key' => 'about',
            'title' => 'About us',
            'body' => $body,
            'source_refs' => $this->sourceRefs($business),
            'verified' => $verified,
            'sort_order' => 1,
        ];
    }

    protected function services(Business $business): array
    {
        $services = $business->services ?? [];
        if (empty($services)) {
            return [
                'key' => 'services',
                'title' => 'Our services',
                'body' => $this->toConfirm('Services offered'),
                'source_refs' => $this->sourceRefs($business),
                'verified' => false,
                'sort_order' => 2,
            ];
        }

        $items = '';
        foreach ($services as $s) {
            $items .= '<li><strong>'.e($s['name'] ?? 'Service').'</strong>'
                .(! empty($s['note']) ? ' — '.e($s['note']) : '')
                .(! empty($s['duration']) ? ' <span class="muted">('.e($s['duration']).')</span>' : '')
                .'</li>';
        }

        return [
            'key' => 'services',
            'title' => 'Our services',
            'body' => '<ul class="service-list">'.$items.'</ul>',
            'source_refs' => $this->sourceRefs($business),
            'verified' => true,
            'sort_order' => 2,
        ];
    }

    protected function pricing(Business $business): array
    {
        $services = array_filter($business->services ?? [], fn ($s) => ! empty($s['price']));
        if (empty($services)) {
            return [
                'key' => 'pricing',
                'title' => 'Prices',
                'body' => $this->toConfirm('Prices'),
                'source_refs' => $this->sourceRefs($business),
                'verified' => false,
                'sort_order' => 3,
            ];
        }

        $rows = '';
        foreach ($services as $s) {
            $rows .= '<tr><td>'.e($s['name'] ?? 'Item').'</td><td>'.e($s['price']).'</td></tr>';
        }

        return [
            'key' => 'pricing',
            'title' => 'Prices',
            'body' => '<table class="price-table"><thead><tr><th>Service</th><th>Price</th></tr></thead><tbody>'.$rows.'</tbody></table>'
                .'<p class="muted">Prices as listed on the business website — please confirm with the owner before visiting.</p>',
            'source_refs' => $this->sourceRefs($business),
            'verified' => true,
            'sort_order' => 3,
        ];
    }

    protected function hours(Business $business): array
    {
        if ($business->hours) {
            $body = '<p>'.nl2br(e($business->hours)).'</p>';
            $verified = true;
        } else {
            $body = $this->toConfirm('Opening hours');
            $verified = false;
        }

        return [
            'key' => 'hours',
            'title' => 'Opening hours',
            'body' => $body,
            'source_refs' => $this->sourceRefs($business),
            'verified' => $verified,
            'sort_order' => 4,
        ];
    }

    protected function contact(Business $business): array
    {
        $body = '<ul class="contact-list">';
        $body .= $business->address
            ? '<li><strong>Address:</strong> '.e($business->address).'</li>'
            : '<li><strong>Address:</strong> To be confirmed with the owner</li>';
        $body .= $business->phone
            ? '<li><strong>Phone:</strong> <a href="tel:'.e(preg_replace('/\s+/', '', $business->phone)).'">'.e($business->phone).'</a></li>'
            : '<li><strong>Phone:</strong> To be confirmed with the owner</li>';
        $body .= $business->email
            ? '<li><strong>Email:</strong> <a href="mailto:'.e($business->email).'">'.e($business->email).'</a></li>'
            : '';
        $body .= $business->website
            ? '<li><strong>Website:</strong> <a href="'.e($business->website).'" target="_blank" rel="noopener">'.e($business->website).'</a></li>'
            : '';
        $body .= '</ul>';

        $verified = (bool) ($business->address || $business->phone);

        return [
            'key' => 'contact',
            'title' => 'Visit us',
            'body' => $body,
            'source_refs' => $this->sourceRefs($business),
            'verified' => $verified,
            'sort_order' => 5,
        ];
    }
}
