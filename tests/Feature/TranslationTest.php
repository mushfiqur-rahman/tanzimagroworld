<?php

namespace Tests\Feature;

use App\Http\Controllers\Store\CatalogController;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    public function test_every_shop_text_has_a_bangla_version(): void
    {
        $bangla = File::json(lang_path('bn.json'));
        $files = [...File::allFiles(resource_path('views')), ...File::allFiles(app_path())];
        $texts = array_values(CatalogController::SORTS);

        foreach ($files as $file) {
            $source = $file->getContents();
            preg_match_all("/\\b__\\(\\s*'((?:[^'\\\\]|\\\\.)+)'/", $source, $found);
            array_push($texts, ...array_map('stripslashes', $found[1]));
            // Enum labels: __(match ($this) { ... => 'Text' })
            if (preg_match('/__\(match \(\$this\) \{(.*?)\}\)/s', $source, $match)) {
                preg_match_all("/=> '([^']+)'/", $match[1], $labels);
                array_push($texts, ...$labels[1]);
            }
        }
        $missing = array_values(array_diff(array_unique($texts), array_keys($bangla)));

        $this->assertSame([], $missing, 'Add these to lang/bn.json.');
    }

    public function test_the_shop_is_in_english_without_bangla_text(): void
    {
        $this->seed(DatabaseSeeder::class);
        $urls = ['/', '/products', '/cart', '/track', '/login', '/register', '/llms.txt',
            ...Category::query()->pluck('slug')->map(fn ($s) => "/category/{$s}"),
            ...Product::query()->pluck('slug')->map(fn ($s) => "/products/{$s}"),
            ...Page::query()->pluck('slug')->map(fn ($s) => "/page/{$s}")];
        foreach ($urls as $url) {
            // Search engines may read the Bangla name, and the taka sign is a Bangla character.
            $html = preg_replace('/<script\b.*?<\/script>|৳/su', '', $this->get($url)->assertOk()->getContent());
            $this->assertDoesNotMatchRegularExpression('/\p{Bengali}/u', $html, "{$url} shows Bangla.");
        }
        $this->get('/')->assertSee('<html lang="en">', false)->assertDontSee('/language/');
        $this->post('/language/bn')->assertNotFound();
    }

    public function test_visitors_can_switch_language_when_the_shop_offers_two(): void
    {
        config(['shop.locales' => ['en' => 'English', 'bn' => 'বাংলা']]);
        $this->from('/cart')->post('/language/bn')->assertRedirect('/cart');
        $this->get('/cart')->assertSee('আপনার কার্ট')->assertSee('lang="bn"', false);
        $this->post('/language/xx')->assertNotFound();
    }
}
