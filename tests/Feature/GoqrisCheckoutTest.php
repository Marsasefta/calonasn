<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\Tryout;
use App\Models\User;
use App\Notifications\AdminPaymentNotification;
use App\Notifications\PaymentSuccessNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoqrisCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('database.connections.sqlite.url', null);

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['goqris-trial.checkout_enabled' => true, 'goqris-trial.key' => 'test-key',
            'goqris-trial.project' => 'Test Merchant', 'goqris-trial.secret' => 'test-secret']);
        Http::preventStrayRequests();
        Notification::fake();
        $this->app->make(\Illuminate\Contracts\Bus\Dispatcher::class)->withoutDispatchingAfterResponses();
    }

    public function test_checkout_uses_provider_amount_and_signed_callback_settles_once(): void
    {
        Http::fake(['https://api.goqris.web.id/order' => fn ($request) => Http::response(['data' => [
            'trx_id' => 'TEST-TRX', 'ref_id' => $request['ref_id'], 'amount' => $request['amount'],
            'total_amount' => 13123, 'payment_status' => 'pending',
            'payment_detail' => ['qr_string' => 'test-qr'],
            'expires_at' => now()->addHour()->utc()->toIso8601String(),
        ]])]);
        $user = $this->checkout();
        $invoice = Transaction::sole();
        $this->assertSame(13123, (int) $invoice->total_amount);
        $this->assertSame('test-qr', $invoice->goqris_qr);
        $this->get(route('payment.qris', $invoice->invoice_number))->assertOk();

        $data = [
            'trx_id' => 'TEST-TRX', 'ref_id' => $invoice->invoice_number,
            'project_name' => 'Test Merchant', 'amount' => 13100,
            'total_amount' => 13123, 'currency' => 'IDR', 'payment_status' => 'paid',
        ];
        $this->sendPaidEvent($data, false)->assertUnauthorized();
        $this->sendPaidEvent(array_replace($data, ['total_amount' => 13122]))->assertUnprocessable();
        $this->assertSame('pending', $invoice->fresh()->status);

        $this->sendPaidEvent($data)->assertNoContent();
        $firstUpdate = $invoice->fresh()->updated_at;
        $this->travel(2)->seconds();
        $this->sendPaidEvent($data)->assertNoContent();
        $this->assertEquals($firstUpdate, $invoice->fresh()->updated_at);
        $this->assertSame('success', $invoice->fresh()->status);
        $this->assertFalse((bool) $user->fresh()->is_premium);
        Notification::assertSentToTimes($user, PaymentSuccessNotification::class, 1);
        Notification::assertSentOnDemandTimes(AdminPaymentNotification::class, 1);
        Notification::assertSentOnDemand(AdminPaymentNotification::class, function ($notification, $channels, $notifiable) use ($invoice) {
            return $notifiable->routeNotificationFor('mail') === AdminPaymentNotification::recipients()
                && $notification->toMail($notifiable)->subject === '[Auto-ACC GoQRIS] Pembayaran Lunas: Invoice #'.$invoice->invoice_number;
        });
        $this->get(route('payment.qris', $invoice->invoice_number))
            ->assertRedirect(route('payment.success', ['invoice' => $invoice->invoice_number]));
    }

    public function test_confirmed_quota_rejection_keeps_manual_qris(): void
    {
        Http::fake(['https://api.goqris.web.id/order' => Http::response(['error_code' => 'DAILY_QUOTA_EXCEEDED'], 429)]);
        $user = $this->checkout();
        $invoice = Transaction::sole();
        $this->assertSame(Transaction::GOQRIS_MANUAL_FALLBACK, $invoice->payment_method);
        $this->assertNull($invoice->goqris_project);
        $this->get(route('payment.qris', $invoice->invoice_number))->assertOk()->assertSee('payment_proof');
        $this->post(route('checkout.process'), ['tryout_id' => $invoice->tryout_id])->assertRedirect();
        $this->assertSame(Transaction::GOQRIS_MANUAL_FALLBACK, $invoice->fresh()->payment_method);
        Storage::fake('public');
        $this->mock(\App\Services\PaymentProofVerifierService::class, function ($mock) {
            $mock->shouldReceive('verify')->once()->andReturn([
                'auto_approve' => true, 'proof_hash' => null, 'proof_reference' => null,
                'ai_verification_status' => 'approved', 'ai_notes' => null,
            ]);
        });
        $this->post(route('payment.upload', $invoice->invoice_number), ['payment_proof' => $this->proofImage()])
            ->assertRedirect(route('payment.pending', ['invoice' => $invoice->invoice_number]));
        $this->assertSame('success', $invoice->fresh()->status);
        $this->assertSame('tryout', $user->fresh()->package_status);
        $this->assertFalse((bool) $user->fresh()->is_premium);
    }

    public function test_paid_goqris_invoices_preserve_entitlements_for_all_three_packages(): void
    {
        foreach ([1, 2, 3] as $id) {
            Tryout::create(['title' => 'Paket '.$id, 'price' => 13100]);
        }
        Http::fake(['https://api.goqris.web.id/order' => fn ($request) => Http::response(['data' => [
            'trx_id' => 'GO-'.$request['ref_id'], 'ref_id' => $request['ref_id'], 'amount' => $request['amount'],
            'total_amount' => 13123, 'payment_status' => 'pending', 'payment_detail' => ['qr_string' => 'test-qr'],
            'expires_at' => now()->addHour()->toIso8601String(),
        ]])]);
        $mandiri = User::factory()->create();
        $lengkap = User::factory()->create();
        $access = app(\App\Http\Controllers\UjianController::class);

        $this->actingAs($mandiri)->post(route('checkout.process'), ['tryout_id' => 3])
            ->assertRedirect(route('user.pilih-paket'));
        $this->assertDatabaseCount('transactions', 0);

        foreach ([1 => $mandiri, 2 => $lengkap, 3 => $mandiri] as $package => $user) {
            $this->actingAs($user)->post(route('checkout.process'), ['tryout_id' => $package])->assertRedirect();
            $invoice = Transaction::where('user_id', $user->id)->where('tryout_id', $package)->sole();
            $this->sendPaidEvent([
                'trx_id' => $invoice->goqris_trx_id, 'ref_id' => $invoice->invoice_number,
                'project_name' => 'Test Merchant', 'amount' => 13100, 'total_amount' => 13123,
                'currency' => 'IDR', 'payment_status' => 'paid',
            ])->assertNoContent();

            $this->assertSame($package === 1 ? 'tryout' : 'lengkap', $user->fresh()->package_status);
            $this->assertFalse((bool) $user->fresh()->is_premium);
            $this->assertSame($package !== 1, $access->checkUserAccess(1)['is_unlimited']);
            $this->assertSame($package === 1 ? 'locked' : 'unlocked', $access->checkUserAccess(2)['status']);
        }
    }

    public function test_uncertain_provider_response_does_not_offer_manual_qr_or_reissue(): void
    {
        Http::fake(['https://api.goqris.web.id/order' => Http::response([], 503)]);
        $this->checkout();
        $invoice = Transaction::sole();
        $this->assertSame('goqris', $invoice->payment_method);
        $this->get(route('payment.qris', $invoice->invoice_number))->assertOk()
            ->assertSee('Penerbitan QRIS belum terkonfirmasi')->assertDontSee('id="qris-fallback-img"', false);
        $this->post(route('checkout.process'), ['tryout_id' => $invoice->tryout_id])->assertRedirect();
        Http::assertSentCount(1);
    }

    public function test_only_admin_can_reconcile_an_uncertain_invoice_after_confirmation(): void
    {
        Http::fake(['https://api.goqris.web.id/order' => Http::response([], 503)]);
        $user = $this->checkout();
        $invoice = Transaction::sole();
        $route = route('admin.transactions.reconcile-goqris', $invoice->id);
        $this->post($route, ['confirmed' => '1'])->assertRedirect('/dashboard');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post($route, ['confirmed' => '1'])->assertSessionHas('error');
        $this->travel(2)->minutes();
        $this->post($route)->assertSessionHasErrors('confirmed');
        $this->post($route, ['confirmed' => '1'])->assertSessionHas('success');
        $this->assertSame(Transaction::GOQRIS_MANUAL_FALLBACK, $invoice->fresh()->payment_method);
        $this->post($route, ['confirmed' => '1'])->assertSessionHas('error');
        $this->post(route('admin.transactions.update-status', $invoice->id), ['status' => 'success'])->assertRedirect();
        $this->assertSame('success', $invoice->fresh()->status);
        $this->assertSame('tryout', $user->fresh()->package_status);
        $this->assertFalse((bool) $user->fresh()->is_premium);
        Http::assertSentCount(1);
    }

    public function test_expired_goqris_invoice_can_receive_proof_and_late_callback(): void
    {
        Http::fake(['https://api.goqris.web.id/order' => fn ($request) => Http::response(['data' => [
            'trx_id' => 'LATE-TRX', 'ref_id' => $request['ref_id'], 'amount' => $request['amount'],
            'total_amount' => 13123, 'payment_status' => 'pending',
            'payment_detail' => ['qr_string' => 'test-qr'],
            'expires_at' => now()->subMinute()->toIso8601String(),
        ]])]);
        $this->checkout();
        $invoice = Transaction::sole();
        $this->assertSame(0, Transaction::deleteExpiredPendingPayments());
        Storage::fake('public');
        $this->mock(\App\Services\PaymentProofVerifierService::class, function ($mock) {
            $mock->shouldReceive('verify')->once()->andReturn([
                'auto_approve' => false, 'proof_hash' => null, 'proof_reference' => null,
                'ai_verification_status' => 'manual', 'ai_notes' => null,
            ]);
        });
        $this->post(route('payment.upload', $invoice->invoice_number), ['payment_proof' => $this->proofImage()])
            ->assertRedirect(route('payment.pending', ['invoice' => $invoice->invoice_number]));
        Storage::disk('public')->assertExists($invoice->fresh()->payment_proof);

        $this->sendPaidEvent([
            'trx_id' => 'LATE-TRX', 'ref_id' => $invoice->invoice_number, 'project_name' => 'Test Merchant',
            'amount' => 13100, 'total_amount' => 13123, 'currency' => 'IDR', 'payment_status' => 'paid',
        ])->assertNoContent();
        $this->assertSame('success', $invoice->fresh()->status);
    }

    private function checkout(): User
    {
        $user = User::factory()->create();
        $tryout = Tryout::create(['title' => 'Mandiri', 'price' => 13100]);
        $this->actingAs($user)->post(route('checkout.process'), ['tryout_id' => $tryout->id])->assertRedirect();

        return $user;
    }

    private function proofImage(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('proof.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lRoAAAAASUVORK5CYII='
        ));
    }

    private function sendPaidEvent(array $data, bool $signed = true)
    {
        $body = json_encode(['id' => 'test-delivery', 'event' => 'payment.paid', 'version' => '1', 'data' => $data]);
        return $this->call('POST', '/uji-qris-api/callback', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_GOQRIS_EVENT' => 'payment.paid',
            'HTTP_X_GOQRIS_DELIVERY' => 'test-delivery',
            'HTTP_X_GOQRIS_SIGNATURE' => $signed ? 'sha256='.hash_hmac('sha256', $body, 'test-secret') : 'invalid',
        ], $body);
    }
}
