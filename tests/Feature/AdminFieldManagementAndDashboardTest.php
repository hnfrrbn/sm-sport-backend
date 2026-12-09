<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Field;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFieldManagementAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Venue',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    public function test_guest_and_customer_cannot_manage_fields(): void
    {
        $field = Field::create([
            'name' => 'Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Interlock Vinyl',
        ]);

        $customer = User::create([
            'name' => 'Pelanggan Biasa',
            'email' => 'cust-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'status' => 'active',
        ]);

        $this->get(route('admin.fields.index'))->assertRedirect(route('login'));
        $this->put(route('admin.fields.update', $field), [
            'name' => 'Hacked',
            'price_per_hour' => 1000,
            'status' => 'maintenance',
        ])->assertRedirect(route('login'));

        $this->actingAs($customer);
        $this->get(route('admin.fields.index'))->assertStatus(403);
        $this->put(route('admin.fields.update', $field), [
            'name' => 'Hacked',
            'price_per_hour' => 1000,
            'status' => 'maintenance',
        ])->assertStatus(403);
    }

    public function test_admin_can_update_field_from_dashboard_modal_and_fields_page_and_logs_activity(): void
    {
        $admin = $this->createAdmin();

        $field = Field::create([
            'name' => 'Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Interlock Vinyl FIFA',
        ]);

        $this->actingAs($admin);

        // 1. Dashboard renders Manage Fields & Activity Log modals
        $dashRes = $this->get(route('admin.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('Kelola Lapangan');
        $dashRes->assertSee('id="manageFieldsModal"', false);
        $dashRes->assertSee('Log Aktivitas');
        $dashRes->assertSee('id="activityLogModal"', false);

        // 2. Update from Dashboard modal (redirect_to=dashboard)
        $updateFromModal = $this->put(route('admin.fields.update', $field), [
            'name' => 'Futsal 1 FIFA',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 175000,
            'status' => 'maintenance',
            'description' => 'Sedang perawatan lantai',
            'redirect_to' => 'dashboard',
        ]);

        $updateFromModal->assertRedirect(route('admin.dashboard'));
        $updateFromModal->assertSessionHas('success');

        $freshField = $field->fresh();
        $this->assertSame('Futsal 1 FIFA', $freshField->name);
        $this->assertSame(175000.0, (float) $freshField->price_per_hour);
        $this->assertSame('maintenance', $freshField->status);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'update',
            'model_type' => 'Field',
            'model_id' => $field->id,
        ]);

        // Maintenance field cannot be booked on public booking endpoint
        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();
        $bookAttempt = $this->post('/reservations', [
            'field_id' => $field->id,
            'reservation_date' => $tomorrow,
            'start_time' => '18:00',
            'end_time' => '19:00',
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081298765432',
        ]);
        $bookAttempt->assertSessionHasErrors('field_id');

        // 3. Partial update (name, price_per_hour, status) via admin.fields.update back to available
        $updateFromPage = $this->put(route('admin.fields.update', $field), [
            'name' => 'Futsal 1 Reborn',
            'price_per_hour' => 160000,
            'status' => 'available',
        ]);
        $updateFromPage->assertRedirect(route('admin.fields.index'));

        $freshField->refresh();
        $this->assertSame('Futsal 1 Reborn', $freshField->name);
        $this->assertSame(160000.0, (float) $freshField->price_per_hour);
        $this->assertSame('available', $freshField->status);

        // 4. Activity Log modal shows at most 20 latest entries
        for ($i = 1; $i <= 24; $i++) {
            ActivityLog::log($admin, 'update', 'Field', $field->id, "Bulk log entry #{$i}");
        }

        $dashAfterLogs = $this->get(route('admin.dashboard'));
        $dashAfterLogs->assertOk();
        $dashAfterLogs->assertSee('Bulk log entry #24');
        $dashAfterLogs->assertSee('Bulk log entry #5');
        $dashAfterLogs->assertDontSee('Bulk log entry #4');
    }

    public function test_admin_dashboard_renders_wa_links_indonesian_expiry_clickable_slots_and_tooltips(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 11, 30, 0, 'Asia/Jakarta'));

        try {
            $admin = $this->createAdmin();

            $field = Field::create([
                'name' => 'Futsal 1',
                'type' => 'futsal',
                'capacity' => 10,
                'price_per_hour' => 150000,
                'status' => 'available',
                'description' => 'Interlock Vinyl',
            ]);

            $today = '2026-12-09';

            // Confirmed (red slot) reservation
            $confirmed = Reservation::create([
                'user_id' => null,
                'field_id' => $field->id,
                'reservation_date' => $today,
                'start_time' => '18:00:00',
                'end_time' => '20:00:00',
                'duration_hours' => 2,
                'total_price' => 300000,
                'status' => 'confirmed',
                'booking_code' => 'RSV-RED-01',
                'customer_name' => 'Arip',
                'customer_phone' => '081298765432',
            ]);

            // Pending WA-confirmed (orange slot + pending table) reservation
            $pending = Reservation::create([
                'user_id' => null,
                'field_id' => $field->id,
                'reservation_date' => $today,
                'start_time' => '20:00:00',
                'end_time' => '21:00:00',
                'duration_hours' => 1,
                'total_price' => 150000,
                'status' => 'pending',
                'wa_confirmed_at' => Carbon::create(2026, 12, 9, 11, 28, 0, 'Asia/Jakarta'),
                'booking_code' => 'RSV-ORG-02',
                'customer_name' => 'Budi Santoso',
                'customer_phone' => '081311112222',
            ]);

            $this->actingAs($admin);

            $response = $this->get(route('admin.dashboard', ['schedule_date' => $today]));
            $response->assertOk();

            // 1. Phone numbers converted to https://wa.me/62... with template text
            $response->assertSee('https://wa.me/6281298765432?text=', false);
            $response->assertSee('https://wa.me/6281311112222?text=', false);
            $response->assertSee(rawurlencode('RSV-ORG-02'), false);
            $response->assertSee(rawurlencode('Futsal 1'), false);
            $response->assertSee(rawurlencode('Rp 150.000'), false);

            // 2. Indonesian confirmation timestamp and 10-minute expiry ("Hangus pukul 11:38 WIB")
            $response->assertSee('09 Des 2026, 11:28 WIB');
            $response->assertSee('Hangus pukul 11:38 WIB');

            // 3. Red and Orange visual slots directly open Edit & Reschedule modal
            $response->assertSee('slot-booked-confirmed', false);
            $response->assertSee('slot-booked-pending', false);
            $response->assertSee('onclick="openRescheduleModal(this)"', false);
            $response->assertSee('data-code="RSV-RED-01"', false);
            $response->assertSee('data-code="RSV-ORG-02"', false);
            $response->assertSee('data-start="18:00"', false);
            $response->assertSee('data-duration="2"', false);

            // 4. Clear tooltip title attributes on action buttons
            $response->assertSee('title="Tandai Lunas"', false);
            $response->assertSee('title="Edit / Reschedule"', false);
            $response->assertSee('title="Batalkan Pesanan"', false);
            $response->assertSee('title="Cetak Struk PDF"', false);
            $response->assertSee('title="Hapus Reservasi"', false);
        } finally {
            Carbon::setTestNow();
        }
    }
}
