<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BannerResource;
use App\Models\Banner;

class BannerController extends Controller
{
    /**
     * Get the active banner for a page (e.g. "deals", "trending").
     */
    public function show(string $page): BannerResource
    {
        $banner = Banner::query()
            ->onPage($page)
            ->active()
            ->latest('id')
            ->firstOrFail();

        return new BannerResource($banner);
    }
}
