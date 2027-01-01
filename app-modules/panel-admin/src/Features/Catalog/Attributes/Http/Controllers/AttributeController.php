<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Attributes\Http\Controllers;

use App\Data\Support\PageData;
use App\Http\Controllers\Concerns\FlashesToast;
use App\Models\User;
use DomainException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Catalog\Actions\CreateAttribute;
use Vevey\Catalog\Actions\DeleteAttribute;
use Vevey\Catalog\Actions\UpdateAttribute;
use Vevey\Catalog\Exceptions\AttributeValuesInUse;
use Vevey\Catalog\Models\Attribute;
use Vevey\PanelAdmin\Features\Catalog\Attributes\Http\Requests\CreateAttributeRequest;
use Vevey\PanelAdmin\Features\Catalog\Attributes\Http\Requests\DeleteAttributeRequest;
use Vevey\PanelAdmin\Features\Catalog\Attributes\Http\Requests\ListAttributesRequest;
use Vevey\PanelAdmin\Features\Catalog\Attributes\Http\Requests\UpdateAttributeRequest;
use Vevey\PanelAdmin\Features\Catalog\Attributes\Queries\AttributeListQuery;
use Vevey\PanelAdmin\Features\Catalog\Support\CatalogRefusal;

/**
 * An attribute (Cor, Tipo) and its values (Azul, Rosa) in one form: a new attribute is a row in the panel, no migration
 * (ADR 6).
 */
final readonly class AttributeController
{
    use FlashesToast;

    public function index(ListAttributesRequest $request, AttributeListQuery $attributes, #[CurrentUser] User $user): Response
    {
        return Inertia::render('attributes/index', [
            'page' => fn (): PageData => $attributes->page($request),
            'can' => fn (): array => [
                'create' => $user->can('create', Attribute::class),
                'update' => $user->can('update', Attribute::class),
                'delete' => $user->can('delete', Attribute::class),
            ],
        ]);
    }

    public function store(CreateAttributeRequest $request, CreateAttribute $create): RedirectResponse
    {
        try {
            $create->handle($request->toDto());
        } catch (DomainException $domainException) {
            return back()->withErrors(CatalogRefusal::errors($domainException));
        }

        return $this->back(__('panel-admin::catalog.attributes.created'));
    }

    public function update(UpdateAttributeRequest $request, Attribute $attribute, UpdateAttribute $update): RedirectResponse
    {
        try {
            $update->handle($attribute->id, $request->toDto());
        } catch (DomainException $domainException) {
            return back()->withErrors(CatalogRefusal::errors($domainException));
        }

        return $this->back(__('panel-admin::catalog.attributes.saved'));
    }

    public function destroy(DeleteAttributeRequest $request, Attribute $attribute, DeleteAttribute $delete): RedirectResponse
    {
        try {
            $delete->handle($attribute->id);
        } catch (AttributeValuesInUse $attributeValuesInUse) {
            return $this->refused(__('panel-admin::actions.deletion_blocked'), CatalogRefusal::attributeInUse($attributeValuesInUse));
        }

        return $this->back(__('panel-admin::catalog.attributes.deleted'));
    }
}
