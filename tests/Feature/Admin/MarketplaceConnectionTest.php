<?php

namespace Tests\Feature\Admin;

use App\Enums\Marketplace;
use App\Enums\Role;
use App\Models\CatalogImport;
use App\Models\MarketplaceConnection;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceSyncRun;
use App\Models\Product;
use App\Services\Marketplaces\MarketplaceSync;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class MarketplaceConnectionTest extends AdminTestCase
{
    private const AMAZON = 'https://sellingpartnerapi-eu.amazon.com';

    private const AMAZON_CREDS = ['seller_id' => 'A1SELLER', 'client_id' => 'amzn1.application-oa2-client.abc', 'client_secret' => 'SECRET-amz-123', 'refresh_token' => 'Atzr|REFRESH-xyz'];

    private function amazonToken(): void
    {
        Http::fake(['api.amazon.com/auth/o2/token' => Http::response(['access_token' => 'Atza|ACCESS', 'expires_in' => 3600])]);
    }

    private function connect(Marketplace $m, array $creds, string $status = 'connected'): MarketplaceConnection
    {
        return MarketplaceConnection::create(['marketplace' => $m->value, 'credentials' => $creds, 'status' => $status]);
    }

    private function participations(bool $india = true): array
    {
        return ['payload' => [['marketplace' => ['id' => $india ? 'A21TJRUUN4KGV' : 'A1F83G8C2ARO7P'], 'participation' => ['isParticipating' => true]]]];
    }

    private function listingItem(string $sku, float $price, int $qty = 5, string $asin = 'B0ASIN1'): array
    {
        return [
            'sku' => $sku,
            'summaries' => [['asin' => $asin, 'itemName' => "Item {$sku}", 'status' => ['BUYABLE', 'DISCOVERABLE']]],
            'offers' => [['offerType' => 'B2C', 'price' => ['amount' => $price, 'currencyCode' => 'INR']]],
            'fulfillmentAvailability' => [['fulfillmentChannelCode' => 'DEFAULT', 'quantity' => $qty]],
        ];
    }

    public function test_only_users_with_settings_permission_can_manage_connections(): void
    {
        foreach ([Role::Manager, Role::Editor, Role::Analyst] as $role) {
            $this->admin($role);
            $this->get(route('admin.integrations.index'))->assertForbidden();
            $this->put(route('admin.integrations.save', 'amazon'), ['credentials' => self::AMAZON_CREDS])->assertForbidden();
        }
        $this->assertSame(0, MarketplaceConnection::count());
    }

    public function test_saving_amazon_credentials_encrypts_them_tests_access_and_never_renders_secrets(): void
    {
        $this->admin();
        $this->amazonToken();
        Http::fake([self::AMAZON.'/sellers/v1/marketplaceParticipations' => Http::response($this->participations())]);

        $this->put(route('admin.integrations.save', 'amazon'), ['credentials' => self::AMAZON_CREDS])
            ->assertRedirect(route('admin.integrations.index'))->assertSessionHas('success');

        $connection = MarketplaceConnection::firstOrFail();
        $this->assertSame('connected', $connection->status);
        $this->assertSame('A1SELLER', $connection->account_id);
        $raw = DB::table('marketplace_connections')->value('credentials');
        $this->assertStringNotContainsString('SECRET-amz-123', $raw);
        $this->assertStringNotContainsString('REFRESH-xyz', $raw);
        $this->assertSame('SECRET-amz-123', $connection->credential('client_secret'));

        Http::assertSent(fn ($r) => $r->url() === self::AMAZON.'/sellers/v1/marketplaceParticipations' && $r->header('x-amz-access-token') === ['Atza|ACCESS']);
        // Cached token is encrypted at rest.
        $this->assertStringNotContainsString('Atza|ACCESS', serialize(Cache::get('mp-token:amazon:'.md5(self::AMAZON_CREDS['client_id'].$connection->updated_at))));

        $page = $this->get(route('admin.integrations.index'))->assertOk()->assertSee('Connected')->getContent();
        foreach (['SECRET-amz-123', 'REFRESH-xyz'] as $secret) {
            $this->assertStringNotContainsString($secret, $page);
        }
        $this->assertSame(1, MarketplaceSyncRun::where('type', 'test')->where('status', 'success')->count());
    }

    public function test_blank_secret_keeps_the_stored_value(): void
    {
        $this->admin();
        $this->amazonToken();
        Http::fake([self::AMAZON.'/*' => Http::response($this->participations())]);
        $this->connect(Marketplace::Amazon, self::AMAZON_CREDS);

        $this->put(route('admin.integrations.save', 'amazon'), ['credentials' => ['seller_id' => 'A2NEW', 'client_id' => self::AMAZON_CREDS['client_id'], 'client_secret' => '', 'refresh_token' => '']])->assertSessionHasNoErrors();

        $c = MarketplaceConnection::firstOrFail();
        $this->assertSame('A2NEW', $c->credential('seller_id'));
        $this->assertSame('SECRET-amz-123', $c->credential('client_secret'));
    }

    public function test_revoked_refresh_token_marks_the_connection_expired(): void
    {
        $this->admin();
        Http::fake(['api.amazon.com/auth/o2/token' => Http::response(['error' => 'invalid_grant'], 400)]);
        $this->connect(Marketplace::Amazon, self::AMAZON_CREDS);

        $this->post(route('admin.integrations.test', 'amazon'))->assertSessionHas('error', fn ($m) => str_contains($m, 'refresh token'));
        $this->assertSame('expired', MarketplaceConnection::first()->status);
    }

    public function test_account_without_amazon_in_is_an_error(): void
    {
        $this->admin();
        $this->amazonToken();
        Http::fake([self::AMAZON.'/*' => Http::response($this->participations(false))]);
        $this->connect(Marketplace::Amazon, self::AMAZON_CREDS);

        $this->post(route('admin.integrations.test', 'amazon'))->assertSessionHas('error');
        $this->assertSame('error', MarketplaceConnection::first()->status);
    }

    public function test_amazon_price_sync_updates_only_the_marketplace_listing_and_logs_the_run(): void
    {
        $owner = $this->admin();
        $this->amazonToken();
        $product = Product::factory()->withOffers(['amazon' => 999, 'flipkart' => 849])->create(['name' => 'Keep This Name']);
        $listing = $product->listings->first(fn ($l) => $l->marketplace === Marketplace::Amazon);
        $listing->load('product')->update(['seller_sku' => 'JB-K-1', 'external_id' => null]);
        $missing = MarketplaceListing::create(['product_id' => Product::factory()->create()->id, 'marketplace' => 'amazon', 'url' => 'https://www.amazon.in/dp/B0GONE', 'price' => 500, 'in_stock' => true, 'seller_sku' => 'JB-GONE']);
        Http::fake([
            self::AMAZON.'/listings/2021-08-01/items/A1SELLER/JB-K-1*' => Http::response($this->listingItem('JB-K-1', 899, 0)),
            self::AMAZON.'/listings/2021-08-01/items/A1SELLER/JB-GONE*' => Http::response(['errors' => [['message' => 'Not found']]], 404),
        ]);
        $this->connect(Marketplace::Amazon, self::AMAZON_CREDS);

        $this->post(route('admin.integrations.sync', 'amazon'))->assertSessionHas('success', fn ($m) => str_contains($m, '2 checked, 1 updated, 1 not found'));

        $listing->refresh();
        $this->assertEquals(899, $listing->price);
        $this->assertFalse($listing->in_stock);       // zero quantity
        $this->assertSame('B0ASIN1', $listing->external_id);
        $this->assertNotNull($listing->last_checked_at);
        $this->assertSame('Keep This Name', $product->fresh()->name);
        $this->assertEquals(849, $product->listings()->where('marketplace', 'flipkart')->value('price'));
        $this->assertEquals(500, $missing->fresh()->price);

        $run = MarketplaceSyncRun::where('type', 'prices')->firstOrFail();
        $this->assertSame(['partial', 2, 1, 1, $owner->id], [$run->status, $run->checked, $run->updated, $run->failed, $run->user_id]);
        $this->assertSame('not_found', collect($run->details)->firstWhere('sku', 'JB-GONE')['result']);
        $this->get(route('admin.integrations.index'))->assertOk()->assertSee('Partial');
    }

    public function test_sync_is_refused_when_not_connected_or_already_running(): void
    {
        $this->admin();
        Http::fake();
        $connection = $this->connect(Marketplace::Amazon, self::AMAZON_CREDS, 'error');

        $run = app(MarketplaceSync::class)->syncPrices($connection);
        $this->assertSame('failed', $run->status);
        $this->assertStringContainsString('Not connected', $run->error);

        $connection->update(['status' => 'connected']);
        $lock = Cache::lock('marketplace-sync:amazon', 60);
        $lock->get();
        $run = app(MarketplaceSync::class)->syncPrices($connection->fresh());
        $this->assertStringContainsString('already running', $run->error);
        $lock->release();
        Http::assertNothingSent();
    }

    public function test_amazon_listings_fetch_paginates_into_the_import_review_queue(): void
    {
        $this->admin();
        $this->amazonToken();
        $existing = Product::factory()->create(['sku' => 'JB-K-1']);
        Http::fake([
            self::AMAZON.'/listings/2021-08-01/items/A1SELLER?*pageToken=P2*' => Http::response(['items' => [$this->listingItem('JB-K-2', 1099, 2, 'B0ASIN2')]]),
            self::AMAZON.'/listings/2021-08-01/items/A1SELLER?*' => Http::response(['items' => [$this->listingItem('JB-K-1', 899)], 'pagination' => ['nextToken' => 'P2']]),
        ]);
        $this->connect(Marketplace::Amazon, self::AMAZON_CREDS);

        $this->post(route('admin.integrations.fetch', 'amazon'))->assertRedirect();

        $import = CatalogImport::firstOrFail();
        $rows = $import->rows()->orderBy('row_number')->get();
        $this->assertSame(['existing', 'invalid'], $rows->pluck('match_status')->all()); // new needs a category
        $this->assertSame($existing->id, $rows[0]->product_id);
        $this->assertSame('https://www.amazon.in/dp/B0ASIN1', $rows[0]->data['offers']['amazon']['url']);
        $this->assertSame(0, Product::where('sku', 'JB-K-2')->count());
    }

    public function test_flipkart_connects_with_client_credentials_and_syncs_by_sku(): void
    {
        $this->admin();
        $product = Product::factory()->withOffers(['flipkart' => 849])->create();
        $product->listings()->first()->update(['seller_sku' => 'FK-1']);
        Http::fake([
            'api.flipkart.net/oauth-service/*' => Http::response(['access_token' => 'fk-token', 'expires_in' => 3600]),
            'api.flipkart.net/sellers/listings/v3/FK-1' => Http::response(['available' => ['FK-1' => [
                'product_id' => 'KTAFSN123', 'listing_status' => 'ACTIVE',
                'price' => ['mrp' => 1599, 'selling_price' => 799],
                'locations' => [['id' => 'LOC1', 'inventory' => 3]],
            ]]]),
        ]);

        $this->put(route('admin.integrations.save', 'flipkart'), ['credentials' => ['app_id' => 'fk-app-1', 'app_secret' => 'fk-secret']])->assertSessionHas('success');
        $this->assertSame('connected', MarketplaceConnection::first()->status);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'oauth-service') && $r->hasHeader('Authorization', 'Basic '.base64_encode('fk-app-1:fk-secret')));

        $this->post(route('admin.integrations.sync', 'flipkart'))->assertSessionHas('success');
        $listing = $product->listings()->first();
        $this->assertEquals([799, 1599, true, 'KTAFSN123'], [(float) $listing->price, (float) $listing->mrp, $listing->in_stock, $listing->external_id]);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/sellers/listings/v3/') && $r->hasHeader('Authorization', 'Bearer fk-token'));
    }

    public function test_meesho_is_manual_only_and_disconnect_deletes_credentials(): void
    {
        $this->admin();
        Http::fake();

        $this->put('/admin/integrations/meesho', ['credentials' => ['x' => 'y']])->assertMethodNotAllowed(); // no API to configure
        $this->post(route('admin.integrations.manual', 'meesho'))->assertSessionHas('success');
        $this->assertSame('manual', MarketplaceConnection::first()->status);

        $this->connect(Marketplace::Flipkart, ['app_id' => 'a', 'app_secret' => 'b']);
        $this->delete(route('admin.integrations.disconnect', 'flipkart'))->assertSessionHas('success');
        $c = MarketplaceConnection::where('marketplace', 'flipkart')->first();
        $this->assertSame('not_connected', $c->status);
        $this->assertNull($c->credentials);
        Http::assertNothingSent();
    }

    public function test_scheduled_command_syncs_connected_marketplaces(): void
    {
        $this->amazonToken();
        Http::fake([self::AMAZON.'/*' => Http::response(['items' => []])]);
        $this->connect(Marketplace::Amazon, self::AMAZON_CREDS);

        $this->artisan('marketplaces:sync')->assertSuccessful();
        $this->assertSame(1, MarketplaceSyncRun::where(['type' => 'prices', 'trigger' => 'schedule'])->count());
    }
}
