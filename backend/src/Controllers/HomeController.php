<?php

namespace App\Controllers;

use App\Request;
use App\Response;
use App\Services\BannerService;
use App\Services\BestsellerService;
use App\Services\DealsService;
use App\Services\FeaturedProductsService;

/**
 * Each homepage block has its own endpoint and its own service, so blocks load
 * independently: if one fails, the others still render.
 */
class HomeController
{
    public function __construct(
        private BannerService $banners,
        private BestsellerService $bestsellers,
        private DealsService $deals,
        private FeaturedProductsService $featured,
    ) {
    }

    public function banners(Request $request): Response
    {
        return Response::json(['items' => $this->banners->getActiveBanners()]);
    }

    public function bestsellers(Request $request): Response
    {
        return Response::json(['items' => $this->bestsellers->getBestsellers()]);
    }

    public function deals(Request $request): Response
    {
        return Response::json(['items' => $this->deals->getDeals()]);
    }

    public function featured(Request $request): Response
    {
        return Response::json(['items' => $this->featured->getFeatured()]);
    }
}
