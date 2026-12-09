<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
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

    public function test_admin_reschedule_with_confirmed_status_succeeds_and_syncs_transaction(): void
    {
        $admin = User::create([
            'name' => 'Admin Venue',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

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
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Futsal 2',
        ]);

        $oldDate = now('Asia/Jakarta')->addDays(2)->toDateString();
        $newDate = now('Asia/Jakarta')->addDays(3)->toDateString();

        $reservation = Reservation::create([
            'user_id' => $admin->id,
            'field_id' => $field1->id,
            'reservation_date' => $oldDate,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'duration_hours' => 1,
            'total_price' => 120000,
            'status' => 'cancelled',
            'booking_code' => 'RSV-RSC-001',
            'customer_name' => 'Rudi Hartono',
            'customer_phone' => '081234567891',
            'cancelled_at' => now('Asia/Jakarta'),
            'cancellation_reason' => 'Dibatalkan sementara',
        ]);

        $transaction = Transaction::create([
            'user_id' => $admin->id,
            'reservation_id' => $reservation->id,
            'transaction_code' => 'TRX-RSC-001',
            'amount' => 120000,
            'payment_method' => 'transfer',
            'status' => 'pending',
            'description' => 'Booking awal',
            'payment_date' => null,
        ]);

        $this->actingAs($admin);

        $response = $this->from(route('admin.dashboard'))
            ->put('/admin/reservations/' . $reservation->id . '/reschedule', [
                'customer_name' => 'Rudi Hartono',
                'customer_phone' => '081234567891',
                'field_id' => $field2->id,
                'reservation_date' => $newDate,
                'start_time' => '13:00',
                'duration_hours' => 2,
                'status' => 'confirmed',
                'notes' => 'Dipindah ke Futsal 2',
            ]);

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $freshRes = $reservation->fresh();
        $this->assertSame($field2->id, $freshRes->field_id);
        $this->assertSame($newDate, $freshRes->reservation_date->toDateString());
        $this->assertSame('13:00:00', $freshRes->start_time->format('H:i:s'));
        $this->assertSame('15:00:00', $freshRes->end_time->format('H:i:s'));
        $this->assertSame(2.0, (float) $freshRes->duration_hours);
        $this->assertSame(300000.0, (float) $freshRes->total_price);
        $this->assertSame('confirmed', $freshRes->status);
        $this->assertNull($freshRes->cancelled_at);
        $this->assertNull($freshRes->cancellation_reason);

        $freshTrx = $transaction->fresh();
        $this->assertSame('completed', $freshTrx->status);
        $this->assertSame(300000.0, (float) $freshTrx->amount);
        $this->assertNotNull($freshTrx->payment_date);
    }

    public function test_public_booking_rejects_past_slots_today_in_asia_jakarta_even_when_php_timezone_differs(): void
    {
        $field = Field::create([
            'name' => 'Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Futsal 1',
        ]);

        $prevTz = date_default_timezone_get();

        try {
            // 14:15 WIB -> 14:00 slot is already past/running
            Carbon::setTestNow(Carbon::create(2026, 12, 9, 14, 15, 0, 'Asia/Jakarta'));

            $scheduleRes = $this->getJson("/reservations/schedule?field_id={$field->id}&date=2026-12-09");
            $scheduleRes->assertOk();
            $slots = collect($scheduleRes->json('slots'));
            $this->assertSame('past', $slots->firstWhere('start', '14:00')['status']);
            $this->assertSame('available', $slots->firstWhere('start', '15:00')['status']);

            // Attempting to book elapsed 14:00 slot today (even with d-m-Y format) must fail
            $pastHourRes = $this->from(route('reservations.create'))
                ->post('/reservations', [
                    'field_id' => $field->id,
                    'reservation_date' => '09-12-2026',
                    'start_time' => '14:00',
                    'end_time' => '15:00',
                    'customer_name' => 'Budi Santoso',
                    'customer_phone' => '081298765432',
                ]);
            $pastHourRes->assertSessionHasErrors('start_time');
            $this->assertDatabaseCount('reservations', 0);

            // Exact slot start boundary (14:00:00 WIB) must also reject 14:00
            Carbon::setTestNow(Carbon::create(2026, 12, 9, 14, 0, 0, 'Asia/Jakarta'));
            $boundaryRes = $this->from(route('reservations.create'))
                ->post('/reservations', [
                    'field_id' => $field->id,
                    'reservation_date' => '2026-12-09',
                    'start_time' => '14:00',
                    'end_time' => '15:00',
                    'customer_name' => 'Budi Santoso',
                    'customer_phone' => '081298765432',
                ]);
            $boundaryRes->assertSessionHasErrors('start_time');

            // 00:30 WIB on 2026-12-09 (still 2026-12-08 17:30 UTC if PHP TZ is UTC):
            // 2026-12-08 is already yesterday in Asia/Jakarta and must be rejected
            date_default_timezone_set('UTC');
            Carbon::setTestNow(Carbon::create(2026, 12, 9, 0, 30, 0, 'Asia/Jakarta'));

            $yesterdayWibRes = $this->from(route('reservations.create'))
                ->post('/reservations', [
                    'field_id' => $field->id,
                    'reservation_date' => '2026-12-08',
                    'start_time' => '20:00',
                    'end_time' => '21:00',
                    'customer_name' => 'Budi Santoso',
                    'customer_phone' => '081298765432',
                ]);
            $yesterdayWibRes->assertSessionHasErrors('reservation_date');
        } finally {
            Carbon::setTestNow();
            date_default_timezone_set($prevTz);
        }
    }

    public function test_conflict_and_validation_errors_render_clean_alerts_in_public_manual_and_reschedule_uis(): void
    {
        $admin = User::create([
            'name' => 'Admin Venue',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $field = Field::create([
            'name' => 'Futsal Utama',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Utama',
        ]);

        $targetDate = now('Asia/Jakarta')->addDays(2)->toDateString();

        $existing = Reservation::create([
            'user_id' => $admin->id,
            'field_id' => $field->id,
            'reservation_date' => $targetDate,
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
            'duration_hours' => 2,
            'total_price' => 300000,
            'status' => 'confirmed',
            'booking_code' => 'RSV-LOCK-01',
            'customer_name' => 'Pemesan Tetap',
            'customer_phone' => '081211112222',
        ]);

        $movable = Reservation::create([
            'user_id' => $admin->id,
            'field_id' => $field->id,
            'reservation_date' => $targetDate,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_hours' => 1,
            'total_price' => 150000,
            'status' => 'pending',
            'booking_code' => 'RSV-MOVE-01',
            'customer_name' => 'Pemesan Pindah',
            'customer_phone' => '081233334444',
        ]);

        // 1. Public booking conflict renders clean alert on /reservations
        $publicConflict = $this->followingRedirects()
            ->from(route('reservations.create'))
            ->post('/reservations', [
                'field_id' => $field->id,
                'reservation_date' => $targetDate,
                'start_time' => '19:00',
                'end_time' => '20:00',
                'customer_name' => 'Tamu Bentrok',
                'customer_phone' => '081299998888',
            ]);
        $publicConflict->assertOk();
        $publicConflict->assertSee('Jadwal bentrok dengan pesanan yang sudah ada');

        // 2. Admin manual booking conflict renders clean alert on /admin/manual-booking
        $this->actingAs($admin);
        $manualConflict = $this->followingRedirects()
            ->from(route('admin.manual_booking'))
            ->post('/admin/manual-booking', [
                'customer_name' => 'Walkin Bentrok',
                'customer_phone' => '081277776666',
                'field_id' => $field->id,
                'reservation_date' => $targetDate,
                'start_time' => '18:30',
                'end_time' => '19:30',
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'repeat_weeks' => 1,
            ]);
        $manualConflict->assertOk();
        $manualConflict->assertSee('Gagal Menyimpan Booking Manual');
        $manualConflict->assertSee('Jadwal bentrok pada tanggal');

        // 3. Admin reschedule conflict renders clean alert on /admin/dashboard
        $rescheduleConflict = $this->followingRedirects()
            ->from(route('admin.dashboard'))
            ->put('/admin/reservations/' . $movable->id . '/reschedule', [
                'customer_name' => 'Pemesan Pindah',
                'customer_phone' => '081233334444',
                'field_id' => $field->id,
                'reservation_date' => $targetDate,
                'start_time' => '18:00',
                'duration_hours' => 1,
                'status' => 'confirmed',
            ]);
        $rescheduleConflict->assertOk();
        $rescheduleConflict->assertSee('Jadwal bentrok!');
        $rescheduleConflict->assertSee($existing->code);

        // 4. Invalid time format in reschedule renders clean validation alert (never 500)
        $rescheduleInvalidTime = $this->followingRedirects()
            ->from(route('admin.dashboard'))
            ->put('/admin/reservations/' . $movable->id . '/reschedule', [
                'customer_name' => 'Pemesan Pindah',
                'customer_phone' => '081233334444',
                'field_id' => $field->id,
                'reservation_date' => $targetDate,
                'start_time' => 'not-a-time',
                'duration_hours' => 1,
                'status' => 'confirmed',
            ]);
        $rescheduleInvalidTime->assertOk();
        $rescheduleInvalidTime->assertSee('Format jam mulai main tidak valid');
    }

    public function test_manual_booking_with_pending_payment_sets_wa_confirmed_redirects_to_show_and_survives_10_minute_draft_expiry(): void
    {
        $admin = User::create([
            'name' => 'Admin Venue',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $field = Field::create([
            'name' => 'Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Interlock Vinyl',
        ]);

        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

        $this->actingAs($admin);

        $response = $this->post('/admin/manual-booking', [
            'customer_name' => 'Pelanggan Kasir Pending',
            'customer_phone' => '081355556666',
            'field_id' => $field->id,
            'reservation_date' => $tomorrow,
            'start_time' => '16:00',
            'end_time' => '17:00',
            'payment_status' => 'pending',
            'payment_method' => 'cash',
            'repeat_weeks' => 1,
        ]);

        $reservation = Reservation::firstOrFail();

        $response->assertRedirect(route('reservations.show', [
            'reservation' => $reservation->id,
            'code' => $reservation->booking_code,
        ]));

        $this->assertSame('pending', $reservation->status);
        $this->assertSame('cash', $reservation->payment_method);
        $this->assertNotNull($reservation->wa_confirmed_at);

        // Even after 11 minutes, it must NOT expire as an unconfirmed 10-minute WA draft
        Reservation::whereKey($reservation->id)->update([
            'created_at' => now()->subMinutes(11),
        ]);

        $dashboard = $this->get('/admin/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee($reservation->booking_code);

        $this->assertSame('pending', $reservation->fresh()->status);
    }
}
