<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Attributes\Queries;

use App\Data\Support\PageData;
use App\Support\SearchText;
use App\Support\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Vevey\Catalog\Models\Attribute;
use Vevey\PanelAdmin\Features\Catalog\Attributes\Data\AttributeRowData;

final readonly class AttributeListQuery
{
    public function page(Request $request): PageData
    {
        $attributes = QueryBuilder::for(Attribute::query()->with(['values' => static fn (HasMany $values) => $values->orderBy('value')]), $request)
            ->allowedFilters(AllowedFilter::callback('search', static fn (Builder $query, mixed $value) => $query->whereLike('name', SearchText::pattern(TableQuery::text($value)))))
            ->allowedSorts('name')
            ->defaultSort('name')
            ->orderBy('id')
            ->paginate(TableQuery::perPage($request->query()), page: TableQuery::page($request->query()));

        return PageData::of($attributes, AttributeRowData::fromModel(...));
    }
}
