<?php

namespace App\Http\Controllers\Integrations;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class IntegrationsHubController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('integrations.index', [
            'hasCurrentCompany' => (bool) $user->currentCompany,
            'isAdmin' => $user->hasAnyRole(['admin', 'super-admin']),
        ]);
    }
}
