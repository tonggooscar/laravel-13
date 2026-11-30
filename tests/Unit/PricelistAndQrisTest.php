<?php

namespace Tests\Unit;

use App\Models\Voucher;
use App\Models\VoucherCategory;
use App\Services\PricelistImporter;
use App\Services\QrisGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricelistAndQrisTest extends TestCase
{
    use RefreshDatabase;

    public function test_pricelist_importer_loads_categories_and_vouchers_from_excel(): void
    {
        $importer = app(PricelistImporter::class);
        $summary = $importer->import(base_path('pricelist.xlsx'));

        $this->assertSame(7, $summary['categories']);
        $this->assertSame(27, $summary['vouchers']);
        $this->assertSame(7, VoucherCategory::query()->count());
        $this->assertSame(27, Voucher::query()->count());
        $this->assertSame(25, Voucher::query()->active()->count());

        $wifi20 = Voucher::query()->where('product_code', 'wifiid20000')->first();
        $this->assertNotNull($wifi20);
        $this->assertSame(15500, $wifi20->price);
        $this->assertSame('Active', $wifi20->status);

        $wifi5 = Voucher::query()->where('product_code', 'wifiid5000')->first();
        $this->assertNotNull($wifi5);
        $this->assertSame('Offline', $wifi5->status);
    }

    public function test_qris_generator_builds_valid_payload_with_exact_nominal_and_svg(): void
    {
        $qris = app(QrisGenerator::class);
        $payload = $qris->buildPayload(15500, 'VM-20261130-ABC123', 'wifiid20000');

        $this->assertStringStartsWith('000201010212', $payload);
        $this->assertStringContainsString('5303360', $payload);
        $this->assertStringContainsString('Voucher Murah', $payload);
        $this->assertSame(15500, $qris->parseAmount($payload));
        $this->assertMatchesRegularExpression('/6304[0-9A-F]{4}$/', $payload);

        $svgDataUri = $qris->renderSvgDataUri($payload);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $svgDataUri);

        $decoded = base64_decode(substr($svgDataUri, strlen('data:image/svg+xml;base64,')), true);
        $this->assertIsString($decoded);
        $this->assertStringContainsString('<svg', $decoded);
    }
}
