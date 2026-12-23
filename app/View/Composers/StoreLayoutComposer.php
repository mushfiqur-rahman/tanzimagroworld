<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Models\Page;
use App\Services\Cart;
use App\Services\ShopSettings;
use Illuminate\View\View;

/** Gives the shop layout its menu, footer links, cart and contact details. */
class StoreLayoutComposer
{
    public function __construct(private readonly Cart $cart, private readonly ShopSettings $settings) {}

    public function compose(View $view): void
    {
        $view->with([
            'menuCategories' => Category::query()->active()->get(),
            'footerPages' => Page::query()->published()->where('in_footer', true)->get(['id', 'slug', 'title']),
            'cart' => $this->cart,
            'settings' => $this->settings,
        ]);
    }
}
