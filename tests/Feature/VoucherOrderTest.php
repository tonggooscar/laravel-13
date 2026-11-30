<?php

namespace Tests\Feature;

use App\Mail\VoucherOrderMail;
use App\Models\Voucher;
use App\Models\VoucherCategory;
use App\Models\VoucherOrder;
use App\Services\QrisGenerator;
use Database\Seeders\VoucherSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VoucherOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VoucherSeeder::class);
    }

    public function test_home_page_renders_branding_categories_and_footer_without_auth(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('vouchermurah.com');
        $response->assertSee('2026 Voucher Murah');
        $response->assertSee('Wifi ID');
        $response->assertSee('Traveloka Voucher');
        $response->assertDontSee('Log in');
        $response->assertDontSee('Register');
        // $response->assertDontSee('wifiid5000');
    }

    public function test_order_requires_category_voucher_and_valid_email(): void
    {
        $response = $this->postJson(route('orders.store'), []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['voucher_category_id', 'voucher_id', 'email']);

        $category = VoucherCategory::query()->firstOrFail();
        $voucher = $category->activeVouchers()->firstOrFail();

        $invalidEmailResponse = $this->postJson(route('orders.store'), [
            'voucher_category_id' => $category->id,
            'voucher_id' => $voucher->id,
            'email' => 'not-an-email',
        ]);

        $invalidEmailResponse->assertStatus(422);
        $invalidEmailResponse->assertJsonValidationErrors(['email']);
    }

    public function test_order_rejects_offline_or_mismatched_category_voucher(): void
    {
        $offlineVoucher = Voucher::query()->where('status', 'Offline')->firstOrFail();
        $otherCategory = VoucherCategory::query()
            ->where('id', '!=', $offlineVoucher->voucher_category_id)
            ->firstOrFail();
        $otherVoucher = $otherCategory->activeVouchers()->firstOrFail();

        $this->postJson(route('orders.store'), [
            'voucher_category_id' => $offlineVoucher->voucher_category_id,
            'voucher_id' => $offlineVoucher->id,
            'email' => 'buyer@example.com',
        ])->assertStatus(422)->assertJsonValidationErrors(['voucher_id']);

        $this->postJson(route('orders.store'), [
            'voucher_category_id' => $offlineVoucher->voucher_category_id,
            'voucher_id' => $otherVoucher->id,
            'email' => 'buyer@example.com',
        ])->assertStatus(422)->assertJsonValidationErrors(['voucher_id']);
    }

    public function test_order_creation_persists_order_sends_email_and_returns_qris_with_nominal(): void
    {
        Mail::fake();

        $category = VoucherCategory::query()->where('name', 'Wifi ID')->firstOrFail();
        $voucher = $category->activeVouchers()->firstOrFail();

        $response = $this->postJson(route('orders.store'), [
            'voucher_category_id' => $category->id,
            'voucher_id' => $voucher->id,
            'email' => 'pembeli@example.com',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('email', 'pembeli@example.com');
        $response->assertJsonPath('email_sent', true);
        $response->assertJsonPath('voucher.name', $voucher->name);
        $response->assertJsonPath('voucher.price', $voucher->price);
        $response->assertJsonPath('voucher.formatted_price', $voucher->formattedPrice());
        $response->assertJsonPath('voucher.description', $voucher->resolvedDescription());

        $payload = $response->json('qris.payload');
        $this->assertSame($voucher->price, app(QrisGenerator::class)->parseAmount($payload));
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $response->json('qris.qr_svg_data_uri'));

        $order = VoucherOrder::query()->where('email', 'pembeli@example.com')->first();
        $this->assertNotNull($order);
        $this->assertSame($voucher->price, $order->price);
        $this->assertNotNull($order->email_sent_at);

        Mail::assertSent(VoucherOrderMail::class, function (VoucherOrderMail $mail) use ($order): bool {
            return $mail->hasTo('pembeli@example.com')
                && $mail->order->is($order);
        });
    }

    public function test_standard_form_post_redirects_with_qris_details(): void
    {
        Mail::fake();

        $category = VoucherCategory::query()->where('name', 'Kopi Kenangan Voucher')->firstOrFail();
        $voucher = $category->activeVouchers()->firstOrFail();

        $response = $this->followingRedirects()->post(route('orders.store'), [
            'voucher_category_id' => $category->id,
            'voucher_id' => $voucher->id,
            'email' => 'kopi@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertSee($voucher->name);
        $response->assertSee($voucher->formattedPrice());
        $response->assertSee('kopi@example.com');
        $response->assertSee('data:image/svg+xml;base64,');
    }
}
