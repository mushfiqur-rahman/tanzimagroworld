<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductImageController extends Controller
{
    private const MAX = 10;

    public function __construct(private readonly ImageStore $images) {}

    public function store(Request $request, Product $product): RedirectResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'max:'.max(0, self::MAX - $product->images()->count())],
            'images.*' => ImageStore::RULES,
        ], ['images.max' => 'A product can have up to '.self::MAX.' photos.']);

        $sort = (int) $product->images()->max('sort');
        foreach ($request->file('images') as $file) {
            $product->images()->create(['path' => $this->images->put($file, 'products'), 'alt' => $product->name, 'sort' => ++$sort]);
        }
        ActivityLog::record('product.images', $product->name);

        return back()->with('success', 'Photos added.');
    }

    /** Shows this photo first. */
    public function main(Product $product, int $image): RedirectResponse
    {
        $photo = $product->images()->findOrFail($image);
        $photo->update(['sort' => (int) $product->images()->min('sort') - 1]);

        return back()->with('success', 'Main photo changed.');
    }

    public function destroy(Product $product, int $image): RedirectResponse
    {
        $photo = $product->images()->findOrFail($image);
        $photo->delete();
        $this->images->delete($photo->path);

        return back()->with('success', 'Photo deleted.');
    }
}
