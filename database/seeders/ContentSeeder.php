<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/** First banners, and the information pages in database/data/pages/*.md. */
class ContentSeeder extends Seeder
{
    private const PAGES = [
        'about' => ['About us', 'What Tanzim Agro World sells, where the products come from and how to contact us.'],
        'delivery' => ['Delivery information', 'Where we deliver, how your order reaches you and how to track it.'],
        'returns' => ['Returns and refunds', 'What to do if a product arrives damaged or wrong, and how you get your money back.'],
        'privacy' => ['Privacy policy', 'What information we keep, why we keep it and who we share it with.'],
        'terms' => ['Terms', 'The rules for orders, prices, payment and cancelling.'],
    ];

    public function run(): void
    {
        if (Banner::query()->doesntExist()) {
            foreach ([
                ['title' => 'Raw honey from the Sundarbans', 'subtitle' => 'Straight from the honey collectors, never boiled, no syrup', 'button_text' => 'See honey', 'url' => '/category/honey', 'art' => 'jar', 'placement' => 'hero'],
                ['title' => 'Wood-pressed mustard oil', 'subtitle' => 'As sharp and fragrant as it used to be', 'button_text' => 'See mustard oil', 'url' => '/category/mustard-oil', 'art' => 'bottle', 'placement' => 'hero'],
                ['title' => 'Himsagar mango from Satkhira', 'subtitle' => 'No carbide or formalin', 'button_text' => 'See mango', 'url' => '/category/mango', 'art' => 'mango', 'placement' => 'side'],
                ['title' => 'Fresh chui jhal', 'subtitle' => 'The real taste of Khulna and Satkhira in your meat', 'button_text' => 'See chui jhal', 'url' => '/category/chui-jhal', 'art' => 'stem', 'placement' => 'side'],
            ] as $sort => $banner) {
                Banner::query()->create($banner + ['sort' => $sort]);
            }
        }

        foreach (array_keys(self::PAGES) as $sort => $slug) {
            [$title, $description] = self::PAGES[$slug];
            Page::query()->firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'meta_description' => $description,
                'body' => File::get(database_path("data/pages/{$slug}.md")),
                'is_published' => true,
                'sort' => $sort,
            ]);
        }
    }
}
