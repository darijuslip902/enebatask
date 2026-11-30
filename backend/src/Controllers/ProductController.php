<?php

namespace App\Controllers;

use App\Request;
use App\Response;
use App\Services\ProductService;

class ProductController
{
    public function __construct(private ProductService $products)
    {
    }

    /** GET /api/products?q=&platform=&region=&min_price=&max_price=&sort=&page= */
    public function index(Request $request): Response
    {
        return Response::json($this->products->list($request->query));
    }

    /** GET /api/products/filters */
    public function filters(Request $request): Response
    {
        return Response::json($this->products->filterOptions());
    }

    /** GET /api/products/{slug} */
    public function show(Request $request): Response
    {
        return Response::json($this->products->findBySlug($request->params['slug']));
    }

    /** GET /api/offers?ids=1,2,3 - fresh prices and stock for the cart */
    public function offers(Request $request): Response
    {
        $ids = explode(',', (string) ($request->query['ids'] ?? ''));
        return Response::json(['items' => $this->products->offersByIds($ids)]);
    }
}
