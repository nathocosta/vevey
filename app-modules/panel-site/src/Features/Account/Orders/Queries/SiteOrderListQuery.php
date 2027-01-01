<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Orders\Queries;

use App\Data\Support\PageData;
use App\Support\TableQuery;
use Illuminate\Http\Request;
use Vevey\PanelSite\Features\Account\Orders\Data\SiteOrderRowData;
use Vevey\PanelSite\Shared\Support\CustomerOrders;

final readonly class SiteOrderListQuery
{
    private const int PER_PAGE = 10;

    public function __construct(private CustomerOrders $orders) {}

    public function page(Request $request): PageData
    {
        $page = $this->orders->query()
            ->with('items')
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, page: TableQuery::page($request->query()));

        return PageData::of($page, SiteOrderRowData::fromModel(...));
    }
}
