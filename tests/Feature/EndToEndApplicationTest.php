<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Field;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class EndToEndApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'customer', ?string $email = null): User
    {
        return User::create([
            'name' => $role === 'admin' ? 'Admin Sport Center' : 'Budi Penyewa',
            'email' => $email ?? $role . '-' . uniqid() . '@example.com',
            'password' => Hash::make('Password123!'),
            'phone' => '081344556677',
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function createField(array $overrides = []): Field
    {
        return Field::create(array_merge([
            'name' => 'Lapangan Futsal 1',
            'type' => 'futsal',
            'capacity' => 10,
            'price_per_hour' => 150000,
            'status' => 'available',
            'description' => 'Interlock Vinyl Premium',
        ], $overrides));
    }

    public function test_public_pages_storage_symlink_and_field_images_are_valid_without_broken_links(): void
    {
        $futsal1 = $this->createField(['name' => 'Lapangan Futsal 1', 'type' => 'futsal']);
        $futsal2 = $this->createField(['name' => 'Lapangan Futsal 2', 'type' => 'futsal', 'description' => 'Rumput Sintetis']);
        $badminton = $this->createField(['name' => 'Lapangan Badminton', 'type' => 'badminton', 'capacity' => 4, 'price_per_hour' => 75000]);

        // 1. Symlink / junction public/storage must resolve cleanly
        $storageLink = public_path('storage');
        $this->assertTrue(file_exists($storageLink) && is_dir($storageLink), 'public/storage directory/symlink must exist');

        // 2. Halaman Tentang Kami (/) & Beranda (/beranda) return HTTP 200
        $aboutResponse = $this->get('/');
        $aboutResponse->assertOk();
        $berandaResponse = $this->get('/beranda');
        $berandaResponse->assertOk();

        // 3. Extract static & field image paths rendered on / and /beranda and verify files exist on disk
        $expectedImages = [
            'images/futsal-arena.jpg',
            'images/futsal-sintetis.jpg',
            'images/badminton-arena.jpg',
            $futsal1->photo_url,
            $futsal2->photo_url,
            $badminton->photo_url,
        ];

        foreach (array_unique($expectedImages) as $relativePath) {
            $fullPath = public_path($relativePath);
            $this->assertFileExists($fullPath, "Asset image {$relativePath} must exist under public/");
            $this->assertGreaterThan(0, filesize($fullPath), "Asset image {$relativePath} must be non-empty");
        }

        $aboutResponse->assertSee('images/futsal-arena.jpg');
        $aboutResponse->assertSee('images/futsal-sintetis.jpg');
        $aboutResponse->assertSee('images/badminton-arena.jpg');
        $berandaResponse->assertSee($futsal1->name);
        $berandaResponse->assertSee($badminton->name);
    }

    public function test_customer_booking_whatsapp_flow_rejects_overlap_and_past_schedule(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 10:00:00', 'Asia/Jakarta'));

        try {
            $field = $this->createField();
            $tomorrow = '2026-12-21';

            // 1. Valid WhatsApp Admin booking succeeds with 10-minute hold
            $response = $this->post(route('reservations.store'), [
                'field_id' => $field->id,
                'reservation_date' => $tomorrow,
                'start_time' => '18:00',
                'end_time' => '20:00',
                'customer_name' => 'Andi Wijaya',
                'customer_phone' => '081344556677',
                'notes' => 'Bawa rompi',
            ]);

            $reservation = Reservation::first();
            $this->assertNotNull($reservation);
            $this->assertSame('whatsapp', $reservation->payment_method);
            $this->assertSame('pending', $reservation->status);
            $this->assertStringStartsWith('RSV-', $reservation->code);

            $response->assertRedirect(route('reservations.show', [
                'reservation' => $reservation->id,
                'code' => $reservation->code,
            ]));

            // Checkout show page contains booking code, 10-minute countdown timer, and WA link
            $showResponse = $this->get(route('reservations.show', [
                'reservation' => $reservation->id,
                'code' => $reservation->code,
            ]));
            $showResponse->assertOk();
            $showResponse->assertSee($reservation->code);
            $showResponse->assertSee('id="paymentCountdown"', false);
            $showResponse->assertSee('https://wa.me/6281384665386', false);

            // 2. Overlapping booking attempt on same field & time is rejected
            $overlapResponse = $this->from('/reservations')->post(route('reservations.store'), [
                'field_id' => $field->id,
                'reservation_date' => $tomorrow,
                'start_time' => '19:00',
                'end_time' => '21:00',
                'customer_name' => 'Siti Aminah',
                'customer_phone' => '081566778899',
            ]);
            $overlapResponse->assertSessionHasErrors('time_conflict');
            $this->assertDatabaseCount('reservations', 1);

            // 3. Past date and past hour today are rejected
            $pastDateResponse = $this->from('/reservations')->post(route('reservations.store'), [
                'field_id' => $field->id,
                'reservation_date' => '2026-12-19',
                'start_time' => '18:00',
                'end_time' => '19:00',
                'customer_name' => 'Siti Aminah',
                'customer_phone' => '081566778899',
            ]);
            $pastDateResponse->assertSessionHasErrors('reservation_date');

            $pastHourResponse = $this->from('/reservations')->post(route('reservations.store'), [
                'field_id' => $field->id,
                'reservation_date' => '2026-12-20',
                'start_time' => '09:00',
                'end_time' => '10:00',
                'customer_name' => 'Siti Aminah',
                'customer_phone' => '081566778899',
            ]);
            $pastHourResponse->assertSessionHasErrors('start_time');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_check_order_upload_proof_rejects_non_images_and_renders_valid_pdf_and_ticket(): void
    {
        $customer = $this->createUser('customer');
        $otherUser = $this->createUser('customer');
        $field = $this->createField();

        $reservation = Reservation::create([
            'user_id' => $customer->id,
            'field_id' => $field->id,
            'reservation_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'start_time' => '15:00:00',
            'end_time' => '17:00:00',
            'duration_hours' => 2,
            'total_price' => 300000,
            'status' => 'pending',
            'payment_method' => 'whatsapp',
            'booking_code' => 'RSV-E2E99',
            'customer_name' => $customer->name,
            'customer_phone' => '081234567890',
        ]);

        $transaction = Transaction::create([
            'user_id' => $customer->id,
            'reservation_id' => $reservation->id,
            'transaction_code' => 'TRX-E2E99',
            'amount' => 300000,
            'payment_method' => 'whatsapp',
            'status' => 'pending',
            'description' => 'Sewa ' . $field->name,
        ]);

        // 1. Cek Status Pesanan by RSV code works
        $checkResponse = $this->get(route('reservations.check', ['q' => 'RSV-E2E99']));
        $checkResponse->assertOk();
        $checkResponse->assertSee('RSV-E2E99');
        $checkResponse->assertSee($field->name);

        // 2. Upload proof rejects PDF, TXT, and non-image spoofed as JPG
        $this->actingAs($customer);
        $uploadedFiles = [];

        try {
            $pdfUpload = $this->post(route('reservations.upload_proof', $reservation) . '?code=RSV-E2E99', [
                'payment_proof' => UploadedFile::fake()->create('nota.pdf', 50, 'application/pdf'),
            ]);
            $pdfUpload->assertSessionHasErrors('payment_proof');

            $txtSpoofUpload = $this->post(route('transactions.upload_proof', $transaction), [
                'payment_proof' => UploadedFile::fake()->createWithContent('fake.jpg', 'not-a-real-image'),
            ]);
            $txtSpoofUpload->assertSessionHasErrors('payment_proof');

            // 3. Valid PNG image succeeds on Reservation endpoint
            $validPng = $this->post(route('reservations.upload_proof', $reservation) . '?code=RSV-E2E99', [
                'payment_proof' => UploadedFile::fake()->image('bukti-bayar.png', 200, 200),
            ]);
            $validPng->assertRedirect();
            $validPng->assertSessionHasNoErrors();

            $transaction->refresh();
            $this->assertNotNull($transaction->payment_proof);
            $uploadedFiles[] = public_path($transaction->payment_proof);
            $this->assertFileExists(public_path($transaction->payment_proof));

            // 4. Valid JPG and WEBP images succeed on Transaction & Reservation endpoints
            $validJpg = $this->post(route('transactions.upload_proof', $transaction), [
                'payment_proof' => UploadedFile::fake()->image('bukti-bayar.jpg', 200, 200),
            ]);
            $validJpg->assertRedirect();
            $validJpg->assertSessionHasNoErrors();

            $transaction->refresh();
            $uploadedFiles[] = public_path($transaction->payment_proof);
            $this->assertFileExists(public_path($transaction->payment_proof));

            $webpImg = imagecreatetruecolor(10, 10);
            ob_start();
            imagewebp($webpImg);
            $webpBytes = (string) ob_get_clean();
            imagedestroy($webpImg);

            $validWebp = $this->post(route('reservations.upload_proof', $reservation) . '?code=RSV-E2E99', [
                'payment_proof' => UploadedFile::fake()->createWithContent('bukti-bayar.webp', $webpBytes),
            ]);
            $validWebp->assertRedirect();
            $validWebp->assertSessionHasNoErrors();

            $transaction->refresh();
            $uploadedFiles[] = public_path($transaction->payment_proof);
            $this->assertFileExists(public_path($transaction->payment_proof));
            $this->assertStringEndsWith('.webp', $transaction->payment_proof);

            // 5. Invoice PDF isolation (IDOR blocked) & clean DomPDF download
            $this->actingAs($otherUser)
                ->get(route('transactions.pdf', $transaction))
                ->assertForbidden();

            $pdfResponse = $this->actingAs($customer)->get(route('transactions.pdf', $transaction));
            $pdfResponse->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

            // 6. Confirm reservation & verify ticket receipt renders cleanly
            $reservation->update(['status' => 'confirmed']);
            $ticketResponse = $this->get(route('reservations.ticket', $reservation) . '?code=RSV-E2E99');
            $ticketResponse->assertOk();
            $ticketResponse->assertSee('RSV-E2E99');
            $ticketResponse->assertSee($field->name);
        } finally {
            foreach ($uploadedFiles as $path) {
                if ($path && file_exists($path)) {
                    @unlink($path);
                }
            }
        }
    }

    public function test_admin_authentication_logout_and_login_rate_limiting(): void
    {
        $admin = $this->createUser('admin', 'admin-auth@example.com');
        $customer = $this->createUser('customer', 'cust-auth@example.com');

        // Clear any leftover limiter key before testing rate limit
        $rateKey = 'cust-auth@example.com|127.0.0.1';
        RateLimiter::clear($rateKey);

        // 1. Unauthenticated guests are redirected to /login; customers get 403
        $this->get(route('admin.dashboard'))->assertRedirect('/login');
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->post('/logout');

        // 2. Admin login succeeds and opens /admin/dashboard
        $loginResponse = $this->post('/login', [
            'email' => 'admin-auth@example.com',
            'password' => 'Password123!',
        ]);
        $loginResponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();

        // 3. Logout invalidates session and revokes /admin/dashboard access
        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('admin.dashboard'))->assertRedirect('/login');

        // 4. Rate limiting triggers 429 on 11th POST /login request (1 initial login above + 9 failed = 10 allowed)
        for ($i = 0; $i < 9; $i++) {
            $attempt = $this->post('/login', [
                'email' => 'rate-test@example.com',
                'password' => 'wrong-password',
            ]);
            $this->assertNotSame(429, $attempt->getStatusCode(), "Attempt {$i} should not hit throttle yet");
        }

        $throttled = $this->post('/login', [
            'email' => 'rate-test@example.com',
            'password' => 'wrong-password',
        ]);
        $throttled->assertStatus(429);
    }

    public function test_admin_confirm_whatsapp_url_past_schedule_lock_and_10_minute_auto_release(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 14:00:00', 'Asia/Jakarta'));

        try {
            $admin = $this->createUser('admin');
            $field = $this->createField(['price_per_hour' => 120000]);

            // 1. Future reservation to confirm & inspect WA link
            $futureRes = Reservation::create([
                'field_id' => $field->id,
                'reservation_date' => '2026-12-22',
                'start_time' => '19:00:00',
                'end_time' => '21:00:00',
                'duration_hours' => 2,
                'total_price' => 240000,
                'status' => 'pending',
                'payment_method' => 'whatsapp',
                'wa_confirmed_at' => now(),
                'booking_code' => 'RSV-ACTV01',
                'customer_name' => 'Rizky Pratama',
                'customer_phone' => '081311112222',
            ]);

            $waUrl = $futureRes->admin_whatsapp_url;
            $this->assertNotNull($waUrl);
            $this->assertStringStartsWith('https://wa.me/6281311112222?text=', $waUrl);
            $decodedWa = rawurldecode($waUrl);
            $this->assertStringContainsString('RSV-ACTV01', $decodedWa);
            $this->assertStringContainsString($field->name, $decodedWa);
            $this->assertStringContainsString('Rizky Pratama', $decodedWa);

            $this->actingAs($admin)
                ->post(route('admin.reservations.status', $futureRes), ['status' => 'confirmed'])
                ->assertSessionHas('success');
            $this->assertSame('confirmed', $futureRes->fresh()->status);

            // 2. Past reservation cannot be rescheduled, cancelled, updated, or verified
            $pastRes = Reservation::create([
                'field_id' => $field->id,
                'reservation_date' => '2026-12-20',
                'start_time' => '11:00:00',
                'end_time' => '13:00:00',
                'duration_hours' => 2,
                'total_price' => 240000,
                'status' => 'pending',
                'payment_method' => 'whatsapp',
                'booking_code' => 'RSV-PAST01',
                'customer_name' => 'Dewi Lestari',
                'customer_phone' => '081355556666',
            ]);
            $pastTrx = Transaction::create([
                'reservation_id' => $pastRes->id,
                'transaction_code' => 'TRX-PAST01',
                'amount' => 240000,
                'payment_method' => 'whatsapp',
                'status' => 'pending',
            ]);

            $this->actingAs($admin)
                ->put(route('admin.reservations.reschedule', $pastRes), [
                    'field_id' => $field->id,
                    'reservation_date' => '2026-12-23',
                    'start_time' => '10:00',
                    'duration_hours' => 1,
                ])
                ->assertSessionHas('error');

            $this->actingAs($admin)
                ->post(route('admin.reservations.status', $pastRes), ['status' => 'cancelled'])
                ->assertSessionHas('error');

            $this->actingAs($admin)
                ->post(route('admin.transactions.verify', $pastTrx), ['action' => 'approve'])
                ->assertSessionHas('error');

            $this->assertSame('pending', $pastRes->fresh()->status);

            // 3. Stale pending draft (> 10 minutes without WA confirm) auto-releases slot
            $staleDraft = Reservation::create([
                'field_id' => $field->id,
                'reservation_date' => '2026-12-25',
                'start_time' => '16:00:00',
                'end_time' => '18:00:00',
                'duration_hours' => 2,
                'total_price' => 240000,
                'status' => 'pending',
                'payment_method' => 'whatsapp',
                'wa_confirmed_at' => null,
                'booking_code' => 'RSV-STALE1',
                'customer_name' => 'Draft Expired',
                'customer_phone' => '081377778888',
            ]);
            $staleDraft->forceFill([
                'created_at' => Carbon::now()->subMinutes(11),
                'updated_at' => Carbon::now()->subMinutes(11),
            ])->saveQuietly();

            // Logout admin and simulate new customer booking the freed 16:00 - 18:00 slot
            $this->post('/logout');

            $rebook = $this->post(route('reservations.store'), [
                'field_id' => $field->id,
                'reservation_date' => '2026-12-25',
                'start_time' => '16:00',
                'end_time' => '18:00',
                'customer_name' => 'Pelanggan Baru',
                'customer_phone' => '081399990000',
            ]);
            $rebook->assertRedirect();
            $rebook->assertSessionHasNoErrors();

            $this->assertSame('cancelled', $staleDraft->fresh()->status);
            $this->assertTrue(
                Reservation::where('field_id', $field->id)
                    ->whereDate('reservation_date', '2026-12-25')
                    ->where('customer_name', 'Pelanggan Baru')
                    ->where('status', 'pending')
                    ->exists(),
                'New reservation should reuse auto-expired slot'
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_admin_field_crud_syncs_to_beranda_logs_activity_and_exports_empty_reports(): void
    {
        $admin = $this->createUser('admin');
        $this->actingAs($admin);

        // 1. Export Excel & PDF work even with 0 reservations / 0 transactions
        $excelEmpty = $this->get(route('admin.export_excel'));
        $excelEmpty->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelEmpty->headers->get('Content-Type')
        );
        $this->assertStringStartsWith('PK', (string) $excelEmpty->streamedContent());

        $pdfEmpty = $this->get(route('admin.export_pdf'));
        $pdfEmpty->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfEmpty->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfEmpty->getContent());

        // 2. Create field via Kelola Lapangan
        $storeResp = $this->post(route('admin.fields.store'), [
            'name' => 'Lapangan Futsal 3 VIP',
            'type' => 'futsal',
            'capacity' => 12,
            'price_per_hour' => 175000,
            'status' => 'available',
            'description' => 'Vinyl FIFA Standard',
        ]);
        $storeResp->assertRedirect(route('admin.fields.index'));

        $field = Field::where('name', 'Lapangan Futsal 3 VIP')->first();
        $this->assertNotNull($field);

        // Beranda immediately shows newly added active field & rate
        $berandaAfterCreate = $this->get('/beranda');
        $berandaAfterCreate->assertOk();
        $berandaAfterCreate->assertSee('Lapangan Futsal 3 VIP');
        $berandaAfterCreate->assertSee('175.000');

        // 3. Update price & status to maintenance -> syncs to /beranda
        $updateResp = $this->put(route('admin.fields.update', $field), [
            'name' => 'Lapangan Futsal 3 VIP',
            'type' => 'futsal',
            'capacity' => 12,
            'price_per_hour' => 210000,
            'status' => 'maintenance',
            'description' => 'Vinyl FIFA Standard',
        ]);
        $updateResp->assertRedirect(route('admin.fields.index'));

        $berandaAfterUpdate = $this->get('/beranda');
        $berandaAfterUpdate->assertOk();
        $berandaAfterUpdate->assertSee('210.000');
        $berandaAfterUpdate->assertSee('Tidak Tersedia');

        // Booking on maintenance field is blocked
        $this->post(route('reservations.store'), [
            'field_id' => $field->id,
            'reservation_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'start_time' => '18:00',
            'end_time' => '19:00',
            'customer_name' => 'Andi Test',
            'customer_phone' => '081344556677',
        ])->assertSessionHasErrors('field_id');

        // 4. ActivityLog captures field create & update and dashboard modal renders them
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'create',
            'model_type' => 'Field',
            'model_id' => $field->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'update',
            'model_type' => 'Field',
            'model_id' => $field->id,
        ]);

        $dashboardResp = $this->get(route('admin.dashboard'));
        $dashboardResp->assertOk();
        $dashboardResp->assertSee('Created field: Lapangan Futsal 3 VIP');
        $dashboardResp->assertSee('Updated field: Lapangan Futsal 3 VIP');

        // 5. Delete field logs deletion & removes from /beranda
        $this->delete(route('admin.fields.destroy', $field))
            ->assertRedirect(route('admin.fields.index'));

        $this->assertDatabaseMissing('fields', ['id' => $field->id]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'delete',
            'model_type' => 'Field',
            'model_id' => $field->id,
        ]);
    }
}
