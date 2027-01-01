<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Profile\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Customers\Actions\UpdateOwnAccount;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\PanelSite\Features\Account\Profile\Data\ProfileData;
use Vevey\PanelSite\Features\Account\Profile\Http\Requests\ShowProfileRequest;
use Vevey\PanelSite\Features\Account\Profile\Http\Requests\UpdateProfileRequest;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;

final readonly class ProfileController
{
    use FlashesToast;

    public function edit(ShowProfileRequest $request): Response
    {
        return Inertia::render('profile/edit', ['profile' => ProfileData::fromModel(CurrentCustomer::getOrFail())]);
    }

    public function update(UpdateProfileRequest $request, UpdateOwnAccount $update): RedirectResponse
    {
        try {
            $update->handle($request->toDto());
        } catch (ContactAlreadyInUse) {
            return back()->withErrors(['phone' => __('panel-site::account.phone_taken')]);
        }

        return $this->back(__('panel-site::account.saved'));
    }
}
