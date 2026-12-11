<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Marketplace;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MarketplaceConnection;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceSyncRun;
use App\Services\Audit\ActivityLogger;
use App\Services\Catalog\CatalogImporter;
use App\Services\Marketplaces\ConnectorException;
use App\Services\Marketplaces\ConnectorRegistry;
use App\Services\Marketplaces\MarketplaceSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Owner-only management of seller-account connections. Secrets are write-only: they are encrypted
 * on save and never rendered back into a page.
 */
class IntegrationController extends Controller
{
    public function __construct(private ConnectorRegistry $registry) {}

    public function index(): View
    {
        $cards = collect(Marketplace::cases())->map(fn (Marketplace $m) => [
            'marketplace' => $m,
            'connection' => MarketplaceConnection::for($m)->loadMissing('connectedBy:id,name'),
            'connector' => $this->registry->for($m),
            'mapped' => MarketplaceListing::where('marketplace', $m->value)->whereNotNull('seller_sku')->count(),
            'listings' => MarketplaceListing::where('marketplace', $m->value)->count(),
        ]);

        return view('admin.integrations.index', [
            'cards' => $cards,
            'runs' => MarketplaceSyncRun::with('user:id,name')->latest('id')->limit(15)->get(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function save(Request $request, string $marketplace, MarketplaceSync $sync): RedirectResponse
    {
        $m = Marketplace::from($marketplace);
        $connector = $this->registry->for($m);
        abort_unless($connector->hasApi(), 404);

        $connection = MarketplaceConnection::for($m);
        $rules = [];
        foreach ($connector->credentialFields() as $key => [$label, $secret]) {
            // Secrets may be left blank to keep the stored value.
            $rules["credentials.{$key}"] = [$secret && $connection->credential($key) ? 'nullable' : 'required', 'string', 'max:2000', 'regex:/^[\x21-\x7E]+$/'];
        }
        $data = $request->validate($rules, ['credentials.*.regex' => 'Paste the value exactly, without spaces.']);

        $credentials = $connection->credentials ?? [];
        foreach ($data['credentials'] as $key => $value) {
            if ($value !== null && $value !== '') {
                $credentials[$key] = trim($value);
            }
        }

        $connection->fill(['credentials' => $credentials, 'connected_by' => $request->user()->id])->save();
        ActivityLogger::log('marketplace_credentials_saved', $connection, ['fields' => array_keys($data['credentials'])]);

        $result = $sync->test($connection->fresh(), $request->user());

        return redirect()->route('admin.integrations.index')->with($result->ok ? 'success' : 'error', $m->label().': '.$result->message);
    }

    public function test(Request $request, string $marketplace, MarketplaceSync $sync): RedirectResponse
    {
        $m = Marketplace::from($marketplace);
        $result = $sync->test(MarketplaceConnection::for($m), $request->user());

        return back()->with($result->ok ? 'success' : 'error', $m->label().': '.$result->message);
    }

    public function sync(Request $request, string $marketplace, MarketplaceSync $sync): RedirectResponse
    {
        $m = Marketplace::from($marketplace);
        $run = $sync->syncPrices(MarketplaceConnection::for($m), 'manual', $request->user());

        $message = $run->status === 'failed'
            ? "{$m->label()} sync failed: {$run->error}"
            : "{$m->label()} sync finished: {$run->checked} checked, {$run->updated} updated".($run->failed ? ", {$run->failed} not found" : '').'.';

        return back()->with($run->status === 'failed' ? 'error' : 'success', $message);
    }

    public function fetch(Request $request, string $marketplace, MarketplaceSync $sync, CatalogImporter $importer): RedirectResponse
    {
        $m = Marketplace::from($marketplace);
        $data = $request->validate(['category' => ['nullable', 'integer', 'exists:categories,id']]);

        try {
            $import = $sync->fetchListings(MarketplaceConnection::for($m), $importer, $request->user(), $data['category'] ?? null);
        } catch (ConnectorException|\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.imports.show', $import)->with('success', "{$import->total_rows} listings fetched from {$m->label()}. Review them before importing.");
    }

    public function manual(Request $request, string $marketplace): RedirectResponse
    {
        $m = Marketplace::from($marketplace);
        $connection = MarketplaceConnection::for($m);
        $connection->fill(['status' => 'manual', 'connected_by' => $request->user()->id, 'last_error' => null])->save();

        return back()->with('success', "{$m->label()} is in manual mode. Keep prices current on each product, or import a CSV export.");
    }

    public function disconnect(Request $request, string $marketplace): RedirectResponse
    {
        $m = Marketplace::from($marketplace);
        $connection = MarketplaceConnection::for($m);
        if ($connection->exists) {
            $connection->forceFill(['credentials' => null, 'status' => 'not_connected', 'account_id' => null, 'scopes' => null, 'last_error' => null])->save();
            ActivityLogger::log('marketplace_disconnected', $connection);
        }

        return back()->with('success', "{$m->label()} disconnected and stored credentials deleted. Remember to also revoke the app in the marketplace's seller portal.");
    }
}
