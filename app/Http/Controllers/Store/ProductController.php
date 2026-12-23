<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ShopSettings;
use App\Services\StructuredData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __invoke(Request $request, Product $product, ShopSettings $settings, StructuredData $data): View
    {
        $product->load(['category', 'activeVariants', 'images']);
        abort_unless($product->isVisible(), 404);
        $user = $request->user();
        $reviews = $product->approvedReviews()->with('user:id,name')->limit(20)->get();
        $rating = round((float) $product->approvedReviews()->reorder()->avg('rating'), 1);
        $reviewCount = $product->approvedReviews()->count();

        return view('store.product', [
            'product' => $product,
            // Search results link to one size with ?size=, so its price is the one shown first.
            'main' => $product->activeVariants->firstWhere('id', $request->integer('size')) ?? $product->mainVariant(),
            'reviews' => $reviews,
            'rating' => $rating,
            'reviewCount' => $reviewCount,
            'schema' => $data->product($product, $reviews, $rating, $reviewCount),
            'related' => Product::query()->forCards()->whereKeyNot($product->id)
                ->orderByRaw('category_id = ? desc', [$product->category_id])->orderBy('sort')->limit(4)->get(),
            'wished' => (bool) $user?->wishlist()->whereKey($product->id)->exists(),
            'canReview' => $user !== null && $user->hasReceived($product)
                && ! $user->reviews()->where('product_id', $product->id)->exists(),
            'settings' => $settings,
        ]);
    }
}
