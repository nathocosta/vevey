<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Bell\Http\Requests;

use App\Models\User;
use Illuminate\Auth\Access\Response as AccessResponse;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Notifications\DatabaseNotification;

final class ReadNotificationRequest extends FormRequest
{
    public function authorize(#[RouteParameter('notification')] DatabaseNotification $notification, #[CurrentUser] User $user): AccessResponse
    {
        return $user->is($notification->notifiable) ? AccessResponse::allow() : AccessResponse::denyAsNotFound();
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
