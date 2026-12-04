<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Services\SiteBuilder;
use Illuminate\Database\Seeder;

/**
 * Demo businesses for the InstaWeb Labs take-home.
 *
 * EVERY fact below was verified on 4 Dec 2026 from the public source
 * listed next to it. Nothing is invented. Prices are shown exactly as
 * published; where a price was not published, the pricing section renders
 * "To be confirmed with the owner".
 *
 * 1) Blue Tokai Coffee Roasters — Koramangala 5th Block, Bengaluru (cafe)
 *    Source: https://stores.bluetokaicoffee.com/blue-tokai-coffee-roasters-koramangala-5th-block-cafe-koramangala-bengaluru-447663/Home
 *    Edge case: a second Blue Tokai in Koramangala 8th Block has a
 *    DIFFERENT phone (+91 93199 70404). This demo pins the 5th Block branch.
 *
 * 2) Enrich Salon — Vile Parle West, S V Road, Mumbai (salon)
 *    Source: https://www.enrichbeauty.com/stores/mumbai/vile-parle-w-s-v-road
 *    Edge case: Enrich has 100+ branches with the same name; this demo
 *    pins the Vile Parle West branch only.
 */
class DemoBusinessSeeder extends Seeder
{
    public function run(): void
    {
        $builder = app(SiteBuilder::class);

        $blueTokai = Business::updateOrCreate(
            ['name' => 'Blue Tokai Coffee Roasters', 'city' => 'Bengaluru'],
            [
                'category' => 'Cafe',
                'address' => 'No 136, 1st Floor, 1st Cross Road, 5th Block, KHB Colony, Koramangala, Bengaluru 560034',
                'phone' => '+91 97177 65218',
                'hours' => 'Monday – Sunday: 8:00 AM – 11:00 PM',
                'website' => 'https://stores.bluetokaicoffee.com/blue-tokai-coffee-roasters-koramangala-5th-block-cafe-koramangala-bengaluru-447663/Home',
                'description' => 'One of India’s premier specialty coffee brands, sourcing high-quality Arabica beans directly from sustainable farms across the country.',
                'services' => [
                    ['name' => 'Vietnamese style iced coffee', 'price' => null, 'duration' => null, 'note' => null],
                    ['name' => 'Spanish latte', 'price' => null, 'duration' => null, 'note' => null],
                    ['name' => 'Dirty matcha', 'price' => null, 'duration' => null, 'note' => null],
                    ['name' => 'Vanilla bean latte', 'price' => null, 'duration' => null, 'note' => null],
                    ['name' => 'Cinnamon pancakes', 'price' => null, 'duration' => null, 'note' => null],
                ],
                'google_business_url' => 'https://stores.bluetokaicoffee.com/blue-tokai-coffee-roasters-koramangala-5th-block-cafe-koramangala-bengaluru-447663/Home',
            ]
        );
        $this->seedMaterials($blueTokai, [
            ['kind' => 'website', 'label' => 'Blue Tokai store page — Koramangala 5th Block', 'url' => $blueTokai->website],
            ['kind' => 'google_business', 'label' => 'Google Business listing (via store locator)', 'url' => $blueTokai->google_business_url],
            ['kind' => 'social_link', 'label' => 'Instagram — @bluetokaicoffee', 'url' => 'https://www.instagram.com/bluetokaicoffee/'],
        ]);
        $this->generateAndPublish($builder, $blueTokai);

        $enrich = Business::updateOrCreate(
            ['name' => 'Enrich Salon', 'city' => 'Mumbai'],
            [
                'category' => 'Salon',
                'address' => 'Shop No. 1 & 2, Ground & First Floor, New Shanker Niwas, S V Road, Vile Parle West, Mumbai 400056',
                'phone' => '+91 88793 93000',
                'hours' => 'Monday – Sunday: 10:00 AM – 10:00 PM',
                'website' => 'https://www.enrichbeauty.com/stores/mumbai/vile-parle-w-s-v-road',
                'email' => 'customercare@enrichbeauty.com',
                'description' => 'Hair and beauty salon in Vile Parle West, Mumbai — rated 4.6 out of 5 from 4,931 Google reviews.',
                'services' => [
                    ['name' => 'Haircut', 'price' => 'From ₹1,548.75', 'duration' => '45 min', 'note' => 'Includes a consultation and a Classic Blow Dry; Graduate / Senior / Expert'],
                    ['name' => 'Fringe Cut', 'price' => '₹761.25', 'duration' => '20 min', 'note' => 'Includes a Classic Blow Dry'],
                    ['name' => 'Special Haircut', 'price' => '₹1,286.25', 'duration' => '45 min', 'note' => 'For students, senior citizens, medical staff and defence personnel'],
                    ['name' => 'Hair Wash', 'price' => 'From ₹761.25', 'duration' => '30 min', 'note' => 'Classic, Advanced or Luxury shampoo wash, by hair length'],
                    ['name' => 'Head Massage', 'price' => '₹1,417.50', 'duration' => '45 min', 'note' => 'Traditional Indian head massage'],
                ],
                'google_business_url' => 'https://www.enrichbeauty.com/stores/mumbai/vile-parle-w-s-v-road',
            ]
        );
        $this->seedMaterials($enrich, [
            ['kind' => 'website', 'label' => 'Enrich salon page — Vile Parle West', 'url' => $enrich->website],
            ['kind' => 'google_business', 'label' => 'Google Business listing (via enrichbeauty.com)', 'url' => $enrich->google_business_url],
        ]);
        $this->generateAndPublish($builder, $enrich);
    }

    protected function seedMaterials(Business $business, array $materials): void
    {
        foreach ($materials as $m) {
            $business->sourceMaterials()->updateOrCreate(
                ['kind' => $m['kind'], 'url' => $m['url']],
                array_merge($m, ['fetch_status' => 'ok', 'fetched_at' => now()])
            );
        }
    }

    protected function generateAndPublish(SiteBuilder $builder, Business $business): void
    {
        $existing = $business->generatedSites()->where('status', 'published')->first();
        if ($existing) {
            return; // idempotent: never duplicate a published demo site
        }
        $site = $builder->generate($business);
        $builder->publish($site);
    }
}
