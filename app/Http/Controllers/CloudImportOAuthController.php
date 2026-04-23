<?php

namespace App\Http\Controllers;

use App\Jobs\ExportInvoicesToCloudJob;
use App\Jobs\SyncCloudImportConnectionJob;
use App\Models\CloudImportConnection;
use App\Services\CloudImport\CloudOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CloudImportOAuthController extends Controller
{
    protected array $allowedProviders = [
        'dropbox',
        'google_drive',
        'onedrive',
        'box',
    ];

    public function index(): View
    {
        return view('pages.cloud-import');
    }

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, $this->allowedProviders, true), 404);

        $user = $request->user();
        abort_unless($user->current_company_id, Response::HTTP_CONFLICT);

        $clientId = config("cloud_import.client_ids.$provider");
        if (! $clientId) {
            $label = config("cloud_import.providers.$provider.label", $provider);

            return redirect()->route('cloud-import.index')
                ->with('error', __(':provider is not configured. Enter Client ID and Secret under Admin: API keys.', ['provider' => $label]));
        }

        $oauth = app(CloudOAuthService::class);

        try {
            $url = $oauth->redirectUrl($provider, $user, $user->current_company_id);
        } catch (Throwable $e) {
            return redirect()->route('cloud-import.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->away($url);
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, $this->allowedProviders, true), 404);

        if ($request->query('error')) {
            return redirect()->route('cloud-import.index')
                ->with('error', (string) $request->query('error_description', $request->query('error')));
        }

        try {
            app(CloudOAuthService::class)->handleCallback(
                $provider,
                (string) $request->query('code'),
                (string) $request->query('state')
            );
        } catch (Throwable $e) {
            return redirect()->route('cloud-import.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('cloud-import.index')
            ->with('status', __('Cloud storage connected.'));
    }

    public function sync(Request $request, CloudImportConnection $connection): RedirectResponse
    {
        $this->authorizeConnection($request, $connection);

        SyncCloudImportConnectionJob::dispatch($connection->id);

        return redirect()->route('cloud-import.index')
            ->with('status', __('Import queued. It will run in the background.'));
    }

    public function export(Request $request, CloudImportConnection $connection): RedirectResponse
    {
        $this->authorizeConnection($request, $connection);

        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        ExportInvoicesToCloudJob::dispatch(
            $connection->id,
            $data['from'] ?? null,
            $data['to'] ?? null
        );

        return redirect()->route('cloud-import.index')
            ->with('status', __('Export queued. Invoice PDFs and a manifest CSV are uploaded to the :folder folder.', [
                'folder' => config('cloud_import.export_folder_name'),
            ]));
    }

    public function destroy(Request $request, CloudImportConnection $connection): RedirectResponse
    {
        $this->authorizeConnection($request, $connection);
        $connection->delete();

        return redirect()->route('cloud-import.index')
            ->with('status', __('Connection removed.'));
    }

    protected function authorizeConnection(Request $request, CloudImportConnection $connection): void
    {
        $user = $request->user();

        $sameCompany = (int) $user->current_company_id === (int) $connection->company_id;
        $ownsConnection = (int) $connection->user_id === (int) $user->id;
        $isAdmin = (bool) $user->hasAnyRole(['admin', 'super-admin']);

        abort_unless($sameCompany && ($ownsConnection || $isAdmin), Response::HTTP_FORBIDDEN);
    }
}
