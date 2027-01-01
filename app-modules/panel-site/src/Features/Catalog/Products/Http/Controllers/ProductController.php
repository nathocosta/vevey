<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Vevey\Catalog\Models\Product;
use Vevey\PanelSite\Features\Catalog\Products\Http\Requests\ListProductsRequest;
use Vevey\PanelSite\Features\Catalog\Products\Http\Requests\ShowProductRequest;
use Vevey\PanelSite\Features\Catalog\Products\Queries\ProductDetailQuery;
use Vevey\PanelSite\Features\Catalog\Products\Queries\ProductListQuery;
use Vevey\PanelSite\Shared\Queries\ProductCards;

final readonly class ProductController
{
    private const int PAIRS = 3;

    public function index(ListProductsRequest $request, ProductListQuery $products): Response
    {
        $category = $products->category($request);

        return Inertia::render('products/index', [
            'page' => $products->page($request),
            'category' => $category,
            'facets' => $products->facets($category),
        ]);
    }

    public function show(ShowProductRequest $request, Product $product, ProductDetailQuery $detail, ProductCards $cards): Response
    {
        $data = $detail->for($product);

        return Inertia::render('products/show', [
            'product' => $data,
            'pairs' => $data->color === null
                ? $cards->withoutColor(self::PAIRS, [$product->id])
                : $cards->forParty($data->color, self::PAIRS, [$product->id]),
        ]);
    }
}
