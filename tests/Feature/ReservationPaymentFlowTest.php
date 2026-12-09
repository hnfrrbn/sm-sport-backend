<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ReservationPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_transaction_endpoint_returns_transaction_for_own_reservation(): void
    {
        $user = User::create([
            'name' => 'Test Customer',
            'email' => 'customer-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $field = Field::create([
            'name' => 'Lapangan A',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 120000,
            'status' => 'available',
            'description' => 'Lapangan test',
        ]);

        $reservation = Reservation::create([
            'user_id' => $user->id,
            'field_id' => $field->id,
            'status' => 'pending',
            'reservation_date' => now()->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'duration_hours' => 2,
            'total_price' => 240000,
        ]);

        $this->actingAs($user);

        $response = $this->postJson('/reservations/' . $reservation->id . '/transaction', []);

        $response->assertOk();
        $response->assertJsonPath('ok', true);
        $this->assertNotNull($response->json('transaction_id'));
        $this->assertDatabaseHas('transactions', [
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_guest_and_other_user_cannot_create_transaction_or_upload_proof_without_matching_code(): void
    {
        $owner = User::create([
            'name' => 'Owner User',
            'email' => 'owner-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $otherUser = User::create([
            'name' => 'Other User',
            'email' => 'other-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $field = Field::create([
            'name' => 'Lapangan B',
            'type' => 'badminton',
            'capacity' => 4,
            'price_per_hour' => 80000,
            'status' => 'available',
            'description' => 'Lapangan test',
        ]);

        $guestResNoCode = Reservation::create([
            'user_id' => null,
            'field_id' => $field->id,
            'status' => 'pending',
            'reservation_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_hours' => 1,
            'total_price' => 80000,
            'booking_code' => null,
        ]);

        $ownerRes = Reservation::create([
            'user_id' => $owner->id,
            'field_id' => $field->id,
            'status' => 'pending',
            'reservation_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'start_time' => '12:00:00',
            'end_time' => '13:00:00',
            'duration_hours' => 1,
            'total_price' => 80000,
            'booking_code' => 'RSV-AUTH-001',
        ]);

        // Unauthenticated guest without code is blocked
        $this->postJson('/reservations/' . $ownerRes->id . '/transaction', [])->assertForbidden();
        $this->post('/reservations/' . $ownerRes->id . '/upload-proof', [
            'payment_proof' => UploadedFile::fake()->image('proof.jpg'),
        ])->assertForbidden();

        // Empty booking_code reservation must reject guest even with empty code query
        $this->postJson('/reservations/' . $guestResNoCode->id . '/transaction?code=', [])->assertForbidden();

        // Another logged-in user is blocked
        $this->actingAs($otherUser);
        $this->postJson('/reservations/' . $ownerRes->id . '/transaction', [])->assertForbidden();
        $this->post('/reservations/' . $ownerRes->id . '/upload-proof', [
            'payment_proof' => UploadedFile::fake()->image('proof.jpg'),
        ])->assertForbidden();

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_guest_with_matching_booking_code_can_create_transaction_and_upload_proof(): void
    {
        $field = Field::create([
            'name' => 'Lapangan C',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Lapangan test',
        ]);

        $reservation = Reservation::create([
            'user_id' => null,
            'field_id' => $field->id,
            'status' => 'pending',
            'reservation_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '15:00:00',
            'duration_hours' => 1,
            'total_price' => 150000,
            'booking_code' => 'RSV-GUEST-77',
            'customer_name' => 'Tamu Sah',
            'customer_phone' => '081234567890',
        ]);

        $trxRes = $this->postJson('/reservations/' . $reservation->id . '/transaction', [
            'code' => 'rsv-guest-77',
            'payment_method' => 'transfer',
        ]);
        $trxRes->assertOk()->assertJsonPath('ok', true);

        $uploadRes = $this->withSession(['last_booking_code' => 'RSV-GUEST-77'])
            ->post('/reservations/' . $reservation->id . '/upload-proof', [
                'payment_proof' => UploadedFile::fake()->image('bukti.jpg'),
            ]);

        $uploadRes->assertRedirect(route('reservations.show', [
            'reservation' => $reservation->id,
            'code' => 'RSV-GUEST-77',
        ]));

        $trx = $reservation->fresh()->transaction;
        $this->assertNotNull($trx);
        $this->assertNotNull($trx->payment_proof);

        $savedPath = public_path($trx->payment_proof);
        $this->assertFileExists($savedPath);
        @unlink($savedPath);
    }
}
