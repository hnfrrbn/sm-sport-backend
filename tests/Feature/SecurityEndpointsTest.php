<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomerWithTransaction(string $suffix): array
    {
        $user = User::create([
            'name' => 'Customer ' . $suffix,
            'email' => "customer-{$suffix}-" . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $field = Field::create([
            'name' => 'Lapangan ' . $suffix,
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 100000,
            'status' => 'available',
            'description' => 'Test field',
        ]);

        $reservation = Reservation::create([
            'user_id' => $user->id,
            'field_id' => $field->id,
            'status' => 'pending',
            'reservation_date' => now()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_hours' => 1,
            'total_price' => 100000,
            'booking_code' => 'RSV-' . strtoupper($suffix) . '-' . uniqid(),
        ]);

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'reservation_id' => $reservation->id,
            'transaction_code' => 'TRX-' . strtoupper($suffix) . '-' . uniqid(),
            'amount' => 100000,
            'payment_method' => 'QRIS',
            'status' => 'pending',
            'description' => 'Test transaction',
        ]);

        return [$user, $transaction];
    }

    public function test_demo_login_is_blocked_outside_local_and_testing(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->app->detectEnvironment(fn () => 'production');

        $response = $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->post('/demo-login/admin');
        $response->assertForbidden();
        $this->assertGuest();
    }

    public function test_mock_payment_pages_and_webhooks_require_authentication(): void
    {
        [, $transaction] = $this->createCustomerWithTransaction('guest');

        $this->get('/payments/qris/' . $transaction->id)->assertRedirect('/login');
        $this->get('/payments/va/' . $transaction->id)->assertRedirect('/login');
        $this->get('/payments/ewallet/' . $transaction->id)->assertRedirect('/login');

        $this->postJson('/payments/qris/webhook', [
            'transaction_code' => $transaction->transaction_code,
            'status' => 'PAID',
        ])->assertUnauthorized();

        $this->assertSame('pending', $transaction->fresh()->status);
    }

    public function test_user_cannot_access_or_mark_paid_another_users_transaction(): void
    {
        [$owner, $transaction] = $this->createCustomerWithTransaction('owner');
        [$otherUser] = $this->createCustomerWithTransaction('other');

        $this->actingAs($otherUser);

        $this->get('/payments/qris/' . $transaction->id)->assertForbidden();
        $this->get('/payments/va/' . $transaction->id)->assertForbidden();
        $this->get('/payments/ewallet/' . $transaction->id)->assertForbidden();
        $this->postJson('/payments/va/initiate/' . $transaction->id, ['bank' => 'bca'])->assertForbidden();

        $this->postJson('/payments/qris/webhook', [
            'transaction_code' => $transaction->transaction_code,
            'status' => 'PAID',
        ])->assertForbidden();

        $this->assertSame('pending', $transaction->fresh()->status);

        // Owner can access their own payment page
        $this->actingAs($owner);
        $this->get('/payments/qris/' . $transaction->id)->assertOk();
    }

    public function test_mock_webhooks_reject_get_requests_and_block_production(): void
    {
        [$owner, $transaction] = $this->createCustomerWithTransaction('prod');
        $this->actingAs($owner);

        // GET must not be allowed on webhook endpoints
        $this->get('/payments/qris/webhook')->assertMethodNotAllowed();
        $this->get('/payments/va/webhook')->assertMethodNotAllowed();
        $this->get('/payments/ewallet/webhook')->assertMethodNotAllowed();

        // Production environment must block mock webhooks even for authenticated owner
        $this->app->detectEnvironment(fn () => 'production');

        $withoutCsrf = $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $withoutCsrf->postJson('/payments/qris/webhook', [
            'transaction_code' => $transaction->transaction_code,
            'status' => 'PAID',
        ])->assertForbidden();

        $withoutCsrf->postJson('/payments/va/webhook', [
            'transaction_code' => $transaction->transaction_code,
            'status' => 'PAID',
        ])->assertForbidden();

        $withoutCsrf->postJson('/payments/ewallet/webhook', [
            'transaction_code' => $transaction->transaction_code,
            'status' => 'PAID',
        ])->assertForbidden();

        $this->assertSame('pending', $transaction->fresh()->status);
    }

    public function test_owner_can_simulate_mock_payment_in_testing_environment(): void
    {
        [$owner, $transaction] = $this->createCustomerWithTransaction('ok');
        $this->actingAs($owner);

        $this->postJson('/payments/qris/webhook', [
            'transaction_code' => $transaction->transaction_code,
            'status' => 'PAID',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->assertSame('paid', $transaction->fresh()->status);
    }
}
