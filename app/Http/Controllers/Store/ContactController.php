<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\ShopSettings;
use App\Services\StructuredData;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __invoke(ShopSettings $settings, StructuredData $data): View
    {
        return view('store.contact', ['contact' => $settings->get('contact'), 'settings' => $settings, 'schema' => $data->shop()]);
    }
}
