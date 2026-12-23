<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Services\ShopAnswers;
use App\Services\ShopSettings;
use App\Services\StructuredData;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(ShopSettings $settings, StructuredData $data, ShopAnswers $answers): View
    {
        $banners = Banner::query()->active()->get()->groupBy('placement');

        return view('store.home', [
            'heroBanners' => $banners->get('hero', collect()),
            'sideBanner' => $banners->get('side', collect())->first(),
            'wideBanner' => $banners->get('wide', collect())->first(),
            'categories' => Category::query()->active()->get(),
            'topSelling' => Product::query()->forCards()->bestSelling()->limit(4)->get(),
            // One row per category. One or two products look lost in a row, and "Just for you" shows them anyway.
            'shelves' => Category::query()->active()
                ->with(['products' => fn ($q) => $q->forCards()->orderBy('sort')->limit(12)])
                ->get()->filter(fn (Category $c) => $c->products->count() >= 3)->values(),
            'combos' => Product::query()->forCards()->where('is_combo', true)->orderBy('sort')->limit(12)->get(),
            'forYou' => JustForYouController::products(1),
            'settings' => $settings,
            'testimonials' => Review::query()->approved()->whereHas('product', fn ($q) => $q->visible())
                ->with(['user:id,name', 'product'])->latest()->latest('id')->limit(12)->get(),
            'answers' => $answers->all(),
            'data' => $data,
        ]);
    }
}
