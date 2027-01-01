<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Home\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Vevey\PanelSite\Features\Catalog\Home\Data\PartyColorData;
use Vevey\PanelSite\Features\Catalog\Home\Http\Requests\ShowHomeRequest;
use Vevey\PanelSite\Features\Catalog\Home\Queries\PartyColorsQuery;
use Vevey\PanelSite\Shared\Queries\ProductCards;

/**
 * The store is entered by the color of the party.
 */
final readonly class HomeController
{
    /** One large product and four beside it. */
    private const int PRODUCTS = 5;

    public function __invoke(ShowHomeRequest $request, PartyColorsQuery $colors, ProductCards $products): Response
    {
        $available = $colors->get();
        $color = $request->color($available);
        $cards = $color instanceof PartyColorData
            ? $products->forParty($color->slug, self::PRODUCTS)
            : $products->withoutColor(self::PRODUCTS);
        $shown = array_column($cards, 'id');

        return Inertia::render('home/index', [
            'colors' => $available,
            'color' => $color,
            'products' => $cards,
            'offer' => array_find(
                $products->withoutColor(1, $shown),
                static fn ($card): bool => $card->isAvailable && $card->oldPriceCents !== null,
            ),
        ]);
    }
}
