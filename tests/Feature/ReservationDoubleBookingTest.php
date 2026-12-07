<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationDoubleBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_booking_rejects_overlapping_slot_on_same_field_and_allows_different_field(): void
    {
        $field1 = Field::create([
            'name' => 'Lapangan Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 120000,
            'status' => 'available',
            'description' => 'Futsal 1',
        ]);

        $field2 = Field::create([
            'name' => 'Lapangan Futsal 2',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 120000,
            'status' => 'available',
            'description' => 'Futsal 2',
        ]);

        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

        // First booking succeeds
        $first = $this->post('/reservations', [
            'field_id' => $field1->id,
            'reservation_date' => $tomorrow,
            'start_time' => '18:00',
            'end_time' => '20:00',
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081298765432',
        ]);
        $first->assertSessionHasNoErrors();
        $first->assertRedirect();
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseCount('transactions', 1);

        // Overlapping booking on same field fails
        $overlap = $this->post('/reservations', [
            'field_id' => $field1->id,
            'reservation_date' => $tomorrow,
            'start_time' => '19:00',
            'end_time' => '21:00',
            'customer_name' => 'Andi Wijaya',
            'customer_phone' => '082198765432',
        ]);
        $overlap->assertSessionHasErrors('time_conflict');
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseCount('transactions', 1);

        // Same time on different field succeeds
        $otherField = $this->post('/reservations', [
            'field_id' => $field2->id,
            'reservation_date' => $tomorrow,
            'start_time' => '18:00',
            'end_time' => '20:00',
            'customer_name' => 'Andi Wijaya',
            'customer_phone' => '082198765432',
        ]);
        $otherField->assertSessionHasNoErrors();
        $otherField->assertRedirect();
        $this->assertDatabaseCount('reservations', 2);
        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_manual_booking_multi_week_does_not_create_partial_reservations_on_conflict(): void
    {
        $admin = User::create([
            'name' => 'Admin Venue',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $field = Field::create([
            'name' => 'Lapangan Badminton A',
            'type' => 'badminton',
            'capacity' => 4,
            'price_per_hour' => 80000,
            'status' => 'available',
            'description' => 'Badminton A',
        ]);

        $week1Date = now('Asia/Jakarta')->addDay()->toDateString();
        $week2Date = now('Asia/Jakarta')->addDay()->addWeek()->toDateString();

        // Pre-existing booking on week 2
        Reservation::create([
            'user_id' => $admin->id,
            'field_id' => $field->id,
            'reservation_date' => $week2Date,
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'duration_hours' => 2,
            'total_price' => 160000,
            'status' => 'confirmed',
            'booking_code' => 'RSV-EXIST-001',
            'customer_name' => 'Pelanggan Lama',
            'customer_phone' => '081333444555',
        ]);

        $this->actingAs($admin);

        $response = $this->post('/admin/manual-booking', [
            'customer_name' => 'Member Baru',
            'customer_phone' => '081987654321',
            'field_id' => $field->id,
            'reservation_date' => $week1Date,
            'start_time' => '14:00',
            'end_time' => '16:00',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'repeat_weeks' => 2,
        ]);

        $response->assertSessionHasErrors('time_conflict');
        // Week 1 must NOT be created when week 2 conflicts
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_admin_reschedule_rejects_conflicting_target_slot(): void
    {
        $admin = User::create([
            'name' => 'Admin Venue',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $field = Field::create([
            'name' => 'Lapangan Futsal Utama',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Utama',
        ]);

        $date = now('Asia/Jakarta')->addDays(2)->toDateString();

        $res1 = Reservation::create([
            'user_id' => $admin->id,
            'field_id' => $field->id,
            'reservation_date' => $date,
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'duration_hours' => 2,
            'total_price' => 300000,
            'status' => 'confirmed',
            'booking_code' => 'RSV-001',
            'customer_name' => 'Pemesan Satu',
            'customer_phone' => '081200000001',
        ]);

        $res2 = Reservation::create([
            'user_id' => $admin->id,
            'field_id' => $field->id,
            'reservation_date' => $date,
            'start_time' => '15:00:00',
            'end_time' => '17:00:00',
            'duration_hours' => 2,
            'total_price' => 300000,
            'status' => 'confirmed',
            'booking_code' => 'RSV-002',
            'customer_name' => 'Pemesan Dua',
            'customer_phone' => '081200000002',
        ]);

        $this->actingAs($admin);

        // Try moving res1 into res2's slot
        $response = $this->put('/admin/reservations/' . $res1->id . '/reschedule', [
            'customer_name' => 'Pemesan Satu',
            'customer_phone' => '081200000001',
            'field_id' => $field->id,
            'reservation_date' => $date,
            'start_time' => '15:30',
            'duration_hours' => 2,
            'status' => 'confirmed',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame('10:00:00', $res1->fresh()->start_time->format('H:i:s'));
    }
}
