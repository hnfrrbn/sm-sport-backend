<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminExportPdfTest extends TestCase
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

    private function createCustomer(): User
    {
        return User::create([
            'name' => 'Pelanggan Biasa',
            'email' => 'customer-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'status' => 'active',
        ]);
    }

    public function test_guest_and_non_admin_cannot_access_pdf_export(): void
    {
        $this->get(route('admin.export_pdf'))->assertRedirect('/login');

        $customer = $this->createCustomer();
        $this->actingAs($customer);
        $this->get(route('admin.export_pdf'))->assertForbidden();
    }

    public function test_admin_dashboard_shows_export_pdf_button_and_modal(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $response = $this->get(route('admin.dashboard'));
        $response->assertOk();
        $response->assertSee('Export PDF');
        $response->assertSee(route('admin.export_pdf'), false);
        $response->assertSee('id="exportPdfModal"', false);
    }

    public function test_admin_can_download_and_preview_financial_pdf_report(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer();

        $field = Field::create([
            'name' => 'Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Interlock Vinyl',
        ]);

        $targetDate = '2026-12-08';

        $paidRes = Reservation::create([
            'user_id' => $customer->id,
            'field_id' => $field->id,
            'reservation_date' => $targetDate,
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
            'duration_hours' => 2,
            'total_price' => 300000,
            'status' => 'confirmed',
            'booking_code' => 'RSV-PDF-001',
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
        ]);

        Transaction::create([
            'user_id' => $customer->id,
            'reservation_id' => $paidRes->id,
            'transaction_code' => 'TRX-PDF-001',
            'amount' => 300000,
            'payment_method' => 'qris',
            'status' => 'paid',
            'description' => 'Pembayaran Futsal 1',
            'payment_date' => now(),
        ]);

        // Unpaid & out-of-range bookings should not break rendering
        Reservation::create([
            'user_id' => $customer->id,
            'field_id' => $field->id,
            'reservation_date' => $targetDate,
            'start_time' => '20:00:00',
            'end_time' => '21:00:00',
            'duration_hours' => 1,
            'total_price' => 150000,
            'status' => 'pending',
            'booking_code' => 'RSV-PDF-PEND',
            'customer_name' => 'Belum Bayar',
            'customer_phone' => '081200000000',
        ]);

        Reservation::create([
            'user_id' => $customer->id,
            'field_id' => $field->id,
            'reservation_date' => '2026-11-01',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_hours' => 1,
            'total_price' => 150000,
            'status' => 'confirmed',
            'booking_code' => 'RSV-PDF-OLD',
            'customer_name' => 'Bulan Lalu',
            'customer_phone' => '081200000001',
        ]);

        $this->actingAs($admin);

        // 1. Download PDF (attachment)
        $downloadRes = $this->get(route('admin.export_pdf', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]));

        $downloadRes->assertOk();
        $downloadRes->assertHeader('content-type', 'application/pdf');
        $disposition = (string) $downloadRes->headers->get('content-disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('Laporan_Keuangan_SM_Sport_2026-12-01_sd_2026-12-31.pdf', $disposition);
        $this->assertStringStartsWith('%PDF-', $downloadRes->getContent());

        // 2. Preview PDF inline
        $inlineRes = $this->get(route('admin.export_pdf', [
            'start_date' => '2026-12-08',
            'end_date' => '2026-12-08',
            'inline' => '1',
        ]));

        $inlineRes->assertOk();
        $inlineRes->assertHeader('content-type', 'application/pdf');
        $inlineDisp = (string) $inlineRes->headers->get('content-disposition');
        $this->assertStringContainsString('inline', $inlineDisp);
        $this->assertStringStartsWith('%PDF-', $inlineRes->getContent());
    }

    public function test_export_pdf_handles_empty_period_and_rejects_inverted_date_range(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        // Empty period still generates valid PDF
        $emptyRes = $this->get(route('admin.export_pdf', [
            'start_date' => '2025-01-01',
            'end_date' => '2025-01-31',
        ]));
        $emptyRes->assertOk();
        $emptyRes->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $emptyRes->getContent());

        // Inverted date range returns back with flash error
        $invalidRes = $this->from(route('admin.dashboard'))->get(route('admin.export_pdf', [
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-10',
        ]));
        $invalidRes->assertRedirect(route('admin.dashboard'));
        $invalidRes->assertSessionHas('error');
    }

    public function test_export_pdf_filters_paid_bookings_in_range_and_computes_accurate_totals(): void
    {
        $admin = $this->createAdmin();
        $field = Field::create([
            'name' => 'Badminton 1',
            'type' => 'badminton',
            'capacity' => 4,
            'price_per_hour' => 70000,
            'status' => 'available',
            'description' => 'Karpet Vinyl',
        ]);

        Reservation::create([
            'user_id' => $admin->id,
            'field_id' => $field->id,
            'reservation_date' => '2026-12-09',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'duration_hours' => 2,
            'total_price' => 140000,
            'status' => 'confirmed',
            'booking_code' => 'WLK-INC-01',
            'customer_name' => 'andi pratama',
            'customer_phone' => '081211112222',
            'payment_method' => 'cash',
        ]);

        Reservation::create([
            'user_id' => $admin->id,
            'field_id' => $field->id,
            'reservation_date' => '2026-12-09',
            'start_time' => '12:00:00',
            'end_time' => '13:00:00',
            'duration_hours' => 1,
            'total_price' => 70000,
            'status' => 'cancelled',
            'booking_code' => 'WLK-EXC-01',
            'customer_name' => 'Dibatalkan',
            'customer_phone' => '081233334444',
        ]);

        Reservation::create([
            'user_id' => $admin->id,
            'field_id' => $field->id,
            'reservation_date' => '2026-12-09',
            'start_time' => '14:00:00',
            'end_time' => '15:00:00',
            'duration_hours' => 1,
            'total_price' => 70000,
            'status' => 'pending',
            'booking_code' => 'WLK-PEND-01',
            'customer_name' => 'Menunggu Bayar',
            'customer_phone' => '081255556666',
        ]);

        Reservation::create([
            'user_id' => $admin->id,
            'field_id' => $field->id,
            'reservation_date' => '2026-11-28',
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'duration_hours' => 1,
            'total_price' => 70000,
            'status' => 'paid',
            'booking_code' => 'WLK-OUT-01',
            'customer_name' => 'Luar Periode',
            'customer_phone' => '081277778888',
        ]);

        $capturedData = null;
        \Illuminate\Support\Facades\View::composer('admin.reports.financial_pdf', function ($view) use (&$capturedData) {
            $capturedData = $view->getData();
        });

        $this->actingAs($admin);

        $response = $this->get(route('admin.export_pdf', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]));

        $response->assertOk();
        $this->assertNotNull($capturedData);
        $this->assertSame(1, $capturedData['totalBookings']);
        $this->assertSame(2.0, $capturedData['totalHours']);
        $this->assertSame(140000.0, $capturedData['totalRevenue']);
        $this->assertCount(1, $capturedData['rows']);
        $this->assertSame('WLK-INC-01', $capturedData['rows'][0]['booking_code']);
        $this->assertSame('Andi Pratama', $capturedData['rows'][0]['customer_name']);
        $this->assertSame('CASH', $capturedData['rows'][0]['payment_method']);

        $html = view('admin.reports.financial_pdf', $capturedData)->render();
        $this->assertStringContainsString('WLK-INC-01', $html);
        $this->assertStringContainsString('Rp 140.000', $html);
        $this->assertStringNotContainsString('WLK-EXC-01', $html);
        $this->assertStringNotContainsString('WLK-PEND-01', $html);
        $this->assertStringNotContainsString('WLK-OUT-01', $html);
    }
}
