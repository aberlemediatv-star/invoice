<?php

namespace App\Http\Controllers\Integrations;

use App\Models\BuchhaltungsbutlerConnection;
use App\Models\Invoice;
use App\Services\BuchhaltungsButler\BuchhaltungsButlerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class BuchhaltungsButlerController extends Controller
{
    private const CONNECTIONS_TABLE = 'buchhaltungsbutler_connections';

    public function index(Request $request): View
    {
        $company = $request->user()->currentCompany;
        abort_unless($company, 403);

        if (! Schema::hasTable(self::CONNECTIONS_TABLE)) {
            return view('integrations.buchhaltungsbutler', [
                'connection' => null,
                'recentInvoices' => collect(),
                'isAdmin' => $request->user()?->hasAnyRole(['admin', 'super-admin']),
                'migrationRequired' => true,
            ]);
        }

        $connection = BuchhaltungsbutlerConnection::query()
            ->where('company_id', $company->id)
            ->first();

        $recentInvoices = $connection
            ? Invoice::query()
                ->where('company_id', $company->id)
                ->orderByDesc('issued_at')
                ->limit(20)
                ->get()
            : collect();

        $isAdmin = $request->user()?->hasAnyRole(['admin', 'super-admin']);

        return view('integrations.buchhaltungsbutler', [
            'connection' => $connection,
            'recentInvoices' => $recentInvoices,
            'isAdmin' => $isAdmin,
            'migrationRequired' => false,
        ]);
    }

    public function saveConnection(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['admin', 'super-admin']), 403);

        if (! Schema::hasTable(self::CONNECTIONS_TABLE)) {
            return redirect()->route('integrations.buchhaltungsbutler.index')
                ->with('error', __('BuchhaltungsButler database migration required. Run :command in the project root, then reload.', ['command' => 'php artisan migrate']));
        }

        $company = $request->user()->currentCompany;
        abort_unless($company, 403);

        $request->validate([
            'bb_api_client' => ['required', 'string', 'max:512'],
            'bb_api_secret' => ['required', 'string', 'max:2048'],
            'bb_api_key' => ['required', 'string', 'max:2048'],
        ]);

        BuchhaltungsbutlerConnection::query()->updateOrCreate(
            ['company_id' => $company->id],
            [
                'api_client' => trim((string) $request->input('bb_api_client')),
                'api_secret' => trim((string) $request->input('bb_api_secret')),
                'api_key' => trim((string) $request->input('bb_api_key')),
                'metadata' => ['saved_at' => now()->toIso8601String()],
            ]
        );

        activity()
            ->causedBy($request->user())
            ->withProperties(['context' => 'buchhaltungsbutler_connection'])
            ->log('buchhaltungsbutler_connection_saved');

        return redirect()->route('integrations.buchhaltungsbutler.index')
            ->with('status', __('BuchhaltungsButler credentials saved.'));
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $company = $request->user()->currentCompany;
        abort_unless($company, 403);

        if (! Schema::hasTable(self::CONNECTIONS_TABLE)) {
            return redirect()->route('integrations.buchhaltungsbutler.index')
                ->with('error', __('BuchhaltungsButler database migration required. Run :command in the project root, then reload.', ['command' => 'php artisan migrate']));
        }

        BuchhaltungsbutlerConnection::query()
            ->where('company_id', $company->id)
            ->delete();

        return redirect()->route('integrations.buchhaltungsbutler.index')
            ->with('status', __('BuchhaltungsButler disconnected.'));
    }

    public function pushInvoice(Request $request, BuchhaltungsButlerService $bb, Invoice $invoice): RedirectResponse
    {
        $company = $request->user()->currentCompany;
        abort_unless($company, 403);
        abort_unless((int) $invoice->company_id === (int) $company->id, 403);

        if (! Schema::hasTable(self::CONNECTIONS_TABLE)) {
            return back()->with('error', __('BuchhaltungsButler database migration required. Run :command in the project root, then reload.', ['command' => 'php artisan migrate']));
        }

        $connection = BuchhaltungsbutlerConnection::query()
            ->where('company_id', $company->id)
            ->first();

        if (! $connection) {
            return back()->with('error', __('Connect BuchhaltungsButler first.'));
        }

        $existing = $invoice->metadata['bb_id_by_customer'] ?? null;
        if ($existing) {
            return back()->with('error', __('This invoice was already uploaded to BuchhaltungsButler (ID :id).', ['id' => $existing]));
        }

        try {
            $result = $bb->uploadReceipt($connection, $invoice);
        } catch (Throwable $e) {
            return back()->with('error', __('BuchhaltungsButler upload failed: :msg', ['msg' => $e->getMessage()]));
        }

        return back()->with('status', __('Invoice uploaded to BuchhaltungsButler (Beleg :id).', ['id' => $result['id_by_customer']]));
    }
}
