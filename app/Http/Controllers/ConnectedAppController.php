<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ConnectedAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConnectedAppController extends Controller
{
    public function destroy(Request $request, string $clientId, ConnectedAppService $connectedApps): RedirectResponse
    {
        $connectedApps->disconnect($request->user(), $clientId);

        return to_route('profile.edit')->with('success', __('messages.app_disconnected'));
    }
}
