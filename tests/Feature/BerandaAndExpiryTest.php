<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\Reservation;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaAndExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_inputs_have_generous_left_padding_for_icons(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('id="email"', false);
        $response->assertSee('id="password"', false);
        $response->assertSee('padding-left: 2.75rem;', false);
    }

    public function test_futsal_1_and_futsal_2_render_distinct_valid_images_on_beranda(): void
    {
        Field::create([
            'name' => 'Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Lapangan futsal lantai Interlock Vinyl standar FIFA',
        ]);

        Field::create([
            'name' => 'Futsal 2',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Lapangan futsal rumput sintetis premium',
        ]);

        $this->assertFileExists(public_path('images/futsal-arena.jpg'));
        $this->assertFileExists(public_path('images/futsal-sintetis.jpg'));

        $response = $this->get('/beranda');
        $response->assertOk();
        $response->assertSee('images/futsal-arena.jpg');
        $response->assertSee('images/futsal-sintetis.jpg');
    }

    public function test_about_page_renders_all_three_field_specifications_with_same_images_as_beranda(): void
    {
        Field::create([
            'name' => 'Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Lapangan futsal lantai Interlock Vinyl standar FIFA',
        ]);

        Field::create([
            'name' => 'Futsal 2',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Lapangan futsal rumput sintetis premium',
        ]);

        Field::create([
            'name' => 'Badminton 1',
            'type' => 'badminton',
            'capacity' => 4,
            'price_per_hour' => 80000,
            'status' => 'available',
            'description' => 'Lapangan badminton Karpet Vinyl Standar BWF',
        ]);

        $this->assertFileExists(public_path('images/futsal-arena.jpg'));
        $this->assertFileExists(public_path('images/futsal-sintetis.jpg'));
        $this->assertFileExists(public_path('images/badminton-arena.jpg'));

        $berandaResponse = $this->get('/beranda');
        $berandaResponse->assertOk();
        $berandaResponse->assertSee('images/futsal-arena.jpg');
        $berandaResponse->assertSee('images/futsal-sintetis.jpg');
        $berandaResponse->assertSee('images/badminton-arena.jpg');

        $aboutResponse = $this->get('/');
        $aboutResponse->assertOk();
        $aboutResponse->assertSee('about-spec-grid');
        $aboutResponse->assertSee('Lapangan Futsal 1');
        $aboutResponse->assertSee('Interlock Vinyl FIFA');
        $aboutResponse->assertSee('Lapangan Futsal 2');
        $aboutResponse->assertSee('Rumput Sintetis Premium');
        $aboutResponse->assertSee('Lapangan Badminton');
        $aboutResponse->assertSee('Karpet Vinyl Standar BWF');
        $aboutResponse->assertSee('images/futsal-arena.jpg');
        $aboutResponse->assertSee('images/futsal-sintetis.jpg');
        $aboutResponse->assertSee('images/badminton-arena.jpg');
    }

    public function test_beranda_and_schedule_auto_expire_unpaid_reservations_older_than_10_minutes(): void
    {
        $field = Field::create([
            'name' => 'Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Interlock Vinyl',
        ]);

        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

        $staleReservation = Reservation::create([
            'user_id' => null,
            'field_id' => $field->id,
            'reservation_date' => $tomorrow,
            'start_time' => '18:00:00',
            'end_time' => '19:00:00',
            'duration_hours' => 1,
            'total_price' => 150000,
            'status' => 'pending',
            'wa_confirmed_at' => null,
            'booking_code' => 'RSV-STALE-01',
            'customer_name' => 'Pemesan Lama',
            'customer_phone' => '081298765432',
        ]);

        // Backdate created_at beyond 10 minutes
        Reservation::whereKey($staleReservation->id)->update([
            'created_at' => now()->subMinutes(11),
        ]);

        $staleTransaction = Transaction::create([
            'user_id' => null,
            'reservation_id' => $staleReservation->id,
            'transaction_code' => 'TRX-STALE-01',
            'amount' => 150000,
            'payment_method' => 'transfer',
            'status' => 'pending',
            'description' => 'Sewa Futsal 1',
        ]);

        // Loading /beranda must expire the stale 10-minute reservation
        $this->get('/beranda')->assertOk();

        $this->assertSame('cancelled', $staleReservation->fresh()->status);
        $this->assertSame('cancelled', $staleTransaction->fresh()->status);

        // Create a second stale draft and verify /reservations/schedule also expires it & frees the slot
        $staleReservation2 = Reservation::create([
            'user_id' => null,
            'field_id' => $field->id,
            'reservation_date' => $tomorrow,
            'start_time' => '19:00:00',
            'end_time' => '20:00:00',
            'duration_hours' => 1,
            'total_price' => 150000,
            'status' => 'pending',
            'wa_confirmed_at' => null,
            'booking_code' => 'RSV-STALE-02',
            'customer_name' => 'Pemesan Lama 2',
            'customer_phone' => '081298765433',
        ]);

        Reservation::whereKey($staleReservation2->id)->update([
            'created_at' => now()->subMinutes(11),
        ]);

        $scheduleRes = $this->getJson("/reservations/schedule?field_id={$field->id}&date={$tomorrow}");
        $scheduleRes->assertOk();

        $this->assertSame('cancelled', $staleReservation2->fresh()->status);

        $slots = collect($scheduleRes->json('slots'));
        $slot19 = $slots->firstWhere('start', '19:00');
        $this->assertNotNull($slot19);
        $this->assertSame('available', $slot19['status']);
    }

    public function test_public_pages_include_cta_rule_footer_placeholder_and_bottom_clearance(): void
    {
        $about = $this->get('/');
        $about->assertOk();
        $about->assertSee('Lihat Jadwal &amp; Booking Sekarang', false);
        $about->assertSee('10 menit', false);
        $about->assertSee('08:00 - 23:00 WIB');
        $about->assertSee('0813-8466-5386');
        $about->assertSee('Jati Padang');
        $about->assertSee('pb-20', false);

        $beranda = $this->get('/beranda');
        $beranda->assertOk();
        $beranda->assertSee('pb-20', false);
        $beranda->assertSee('Cek Status Pesanan');

        $check = $this->get('/cek-pesanan');
        $check->assertOk();
        $check->assertSee('placeholder="Cari Kode Booking, Nama, atau No. WhatsApp..."', false);
    }

    public function test_booking_success_message_countdown_and_masked_slot_customer_names(): void
    {
        $field = Field::create([
            'name' => 'Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Interlock Vinyl',
        ]);

        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

        // 1. Public booking returns typo-free success message and 10-minute countdown on show page
        $storeRes = $this->post('/reservations', [
            'field_id' => $field->id,
            'reservation_date' => $tomorrow,
            'start_time' => '18:00',
            'end_time' => '19:00',
            'customer_name' => 'Arip',
            'customer_phone' => '081298765432',
        ]);

        $storeRes->assertRedirect();
        $storeRes->assertSessionHas('success');
        $successMsg = session('success');
        $this->assertStringContainsString('Silakan selesaikan pembayaran.', $successMsg);
        $this->assertStringNotContainsString('selesaiakan', $successMsg);

        $reservation = Reservation::firstOrFail();
        $showRes = $this->get(route('reservations.show', ['reservation' => $reservation->id, 'code' => $reservation->booking_code]));
        $showRes->assertOk();
        $showRes->assertSee('id="paymentCountdown"', false);
        $showRes->assertSee('Tahan Slot Sementara (10 Menit):', false);
        $showRes->assertSee($reservation->payment_deadline->toIso8601String(), false);

        // 2. Confirmed occupied (red) slot and multi-word pending slot mask customer names publicly
        $reservation->update(['status' => 'confirmed']);

        Reservation::create([
            'user_id' => null,
            'field_id' => $field->id,
            'reservation_date' => $tomorrow,
            'start_time' => '20:00:00',
            'end_time' => '21:00:00',
            'duration_hours' => 1,
            'total_price' => 150000,
            'status' => 'pending',
            'wa_confirmed_at' => null,
            'booking_code' => 'RSV-MASK-02',
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081299998888',
        ]);

        $scheduleRes = $this->getJson("/reservations/schedule?field_id={$field->id}&date={$tomorrow}");
        $scheduleRes->assertOk();

        $slots = collect($scheduleRes->json('slots'));
        $slot18 = $slots->firstWhere('start', '18:00');
        $slot20 = $slots->firstWhere('start', '20:00');

        $this->assertSame('booked', $slot18['status']);
        $this->assertSame('Ar**', $slot18['customer_name']);
        $this->assertSame('pending', $slot20['status']);
        $this->assertSame('Bu** Sa*****', $slot20['customer_name']);

        $intervals = collect($scheduleRes->json('booked_intervals'));
        $this->assertSame('Ar**', $intervals->firstWhere('start', '18:00')['customer_name']);
        $this->assertSame('Bu** Sa*****', $intervals->firstWhere('start', '20:00')['customer_name']);
    }

    public function test_chat_admin_is_static_in_footer_hidden_on_login_and_checkout_flow_complete(): void
    {
        $field = Field::create([
            'name' => 'Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Interlock Vinyl',
        ]);

        // 1. Beranda has static Chat Admin inside footer without floating classes and capsule rounded-full back button
        $beranda = $this->get('/beranda');
        $beranda->assertOk();
        $beranda->assertSee('Chat Admin');
        $beranda->assertSee('Bantuan WhatsApp Admin');
        $beranda->assertSee('Portal Admin');
        $beranda->assertSee('back-btn-std', false);
        $beranda->assertSee('rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-none', false);
        $beranda->assertSee('Kembali ke Tentang Kami');
        $beranda->assertDontSee('floating-whatsapp', false);
        $beranda->assertDontSee('fixed bottom-5 right-5 z-50', false);
        $beranda->assertDontSee('&larr;', false);

        // 2. Login page hides Chat Admin, uses clean top-of-card Kueku-style back link without bottom card footer
        $login = $this->get('/login');
        $login->assertOk();
        $login->assertDontSee('Chat Admin');
        $login->assertDontSee('class="group back-btn-std', false);
        $login->assertDontSee('Kembali ke Beranda');
        $login->assertDontSee('Bukan admin?');
        $login->assertDontSee('login-card-footer', false);
        $login->assertSee('login-back-link', false);
        $login->assertSee('text-sm font-medium text-emerald-700 hover:text-emerald-800', false);
        $login->assertSee('Kembali ke Pemesanan Lapangan');
        $login->assertSee('py-12 my-10', false);
        $login->assertSee('p-8 sm:p-10', false);
        $login->assertSee('space-y-5', false);
        $login->assertSee('mb-6', false);
        $login->assertSee('mt-6', false);

        // 2b. Check order page also uses aligned capsule back button
        $check = $this->get(route('reservations.check'));
        $check->assertOk();
        $check->assertSee('back-btn-std', false);
        $check->assertSee('Kembali ke Daftar Lapangan');

        // 3. Checkout page (after clicking Pilih Jadwal) renders standardized back button, date, slot grid, inputs, and WhatsApp-only payment info
        $checkout = $this->get(route('reservations.create', ['field_id' => $field->id]));
        $checkout->assertOk();
        $checkout->assertSee('back-btn-std', false);
        $checkout->assertSee('Kembali ke Daftar Lapangan');
        $checkout->assertSee('dateScrollContainer', false);
        $checkout->assertSee('slotGridContainer', false);
        $checkout->assertSee('name="customer_name"', false);
        $checkout->assertSee('name="customer_phone"', false);
        $checkout->assertSee('Konfirmasi &amp; Pembayaran via WhatsApp Admin (0813-8466-5386)', false);
        $checkout->assertSee('Tahan Slot 10 Menit', false);
        $checkout->assertDontSee('Informasi Rekening &amp; QRIS Tujuan Pembayaran', false);
        $checkout->assertDontSee('QRIS All Payment', false);

        // 4. Checkout submission without bank/QRIS input defaults to whatsapp -> show page -> confirm-wa flow works
        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();
        $store = $this->post('/reservations', [
            'field_id' => $field->id,
            'reservation_date' => $tomorrow,
            'start_time' => '19:00',
            'end_time' => '21:00',
            'customer_name' => 'Citra Lestari',
            'customer_phone' => '081234567899',
        ]);

        $reservation = Reservation::firstOrFail();
        $this->assertStringStartsWith('RSV-', $reservation->booking_code);
        $this->assertSame('whatsapp', $reservation->payment_method);
        $this->assertSame('whatsapp', $reservation->transaction?->payment_method);
        $store->assertRedirect(route('reservations.show', [
            'reservation' => $reservation->id,
            'code' => $reservation->booking_code,
        ]));

        $show = $this->get(route('reservations.show', [
            'reservation' => $reservation->id,
            'code' => $reservation->booking_code,
        ]));
        $show->assertOk();
        $show->assertSee($reservation->booking_code);
        $show->assertSee('id="paymentCountdown"', false);
        $show->assertSee('id="btnConfirmWa"', false);
        $show->assertDontSee('Informasi Rekening &amp; QRIS Tujuan Pembayaran', false);

        $waConfirm = $this->postJson(route('reservations.confirm-wa', $reservation->booking_code));
        $waConfirm->assertOk()->assertJsonPath('ok', true);
        $this->assertNotNull($reservation->fresh()->wa_confirmed_at);
    }
}
