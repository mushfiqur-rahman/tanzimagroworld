<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Services\ShopAnswers;
use App\Services\ShopSettings;
use Illuminate\Http\Response;

/** Files for search engines and AI assistants, always built from the live catalogue. */
class SeoController extends Controller
{
    private const AI_CRAWLERS = ['OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'Claude-SearchBot', 'Claude-User', 'ClaudeBot', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended'];

    public function sitemap(): Response
    {
        return response()->view('seo.sitemap', [
            'categories' => Category::query()->active()->get(),
            'products' => Product::query()->forCards()->get(),
            'pages' => Page::query()->published()->get(),
        ])->header('Content-Type', 'application/xml');
    }

    /**
     * AI crawlers are named as well as "*", so nobody has to guess whether they
     * are welcome. They get the same rules, because a named crawler ignores "*".
     */
    public function robots(): Response
    {
        return $this->text(implode("\n", [
            'User-agent: *',
            ...array_map(fn (string $bot) => 'User-agent: '.$bot, self::AI_CRAWLERS),
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /order-received',
            '',
            'Sitemap: '.route('sitemap'),
            '',
        ]));
    }

    public function llms(ShopSettings $settings, ShopAnswers $answers): Response
    {
        $lines = ['# '.config('app.name'), '', '> '.__('Pure honey, mango, mustard oil and chui jhal from Satkhira, delivered all over Bangladesh with cash on delivery.'), '', '## '.__('Products and prices'), ''];
        foreach (Product::query()->forCards()->orderBy('sort')->get() as $product) {
            $prices = $product->activeVariants->map(fn ($v) => $v->localLabel().' '.taka($v->price))->implode(', ');
            $lines[] = "- [{$product->name}](".route('products.show', $product)."): {$prices}. {$product->summary}";
        }
        array_push($lines, '', '## '.__('Questions and answers'), '');
        foreach ($answers->byTopic()->flatten(1) as $item) {
            $lines[] = "- {$item['q']} {$item['a']}";
        }
        array_push($lines, '', '## '.__('Help'), '');
        $lines[] = '- ['.__('Questions and answers').']('.route('faq').')';
        foreach (Page::query()->published()->get() as $page) {
            $lines[] = "- [{$page->title}](".route('page', $page)."): {$page->meta_description}";
        }
        array_push($lines, '', '## '.__('Contact'), '',
            '- '.__('Phone').': +88'.$settings->get('contact.phone'),
            '- '.__('Address').': '.$settings->get('contact.address'));

        return $this->text(implode("\n", $lines));
    }

    private function text(string $body): Response
    {
        return response($body)->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
