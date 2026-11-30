<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVoucherOrderRequest;
use App\Mail\VoucherOrderMail;
use App\Models\Voucher;
use App\Models\VoucherCategory;
use App\Models\VoucherOrder;
use App\Services\QrisGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class VoucherController extends Controller
{
    /**
     * Display the voucher purchase page.
     */
    public function index(): View
    {
        $categories = VoucherCategory::query()
            ->active()
            ->with(['activeVouchers' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->get()
            ->filter(fn (VoucherCategory $category): bool => $category->activeVouchers->isNotEmpty())
            ->values();

        return view('voucher.index', [
            'categories' => $categories,
        ]);
    }

    /**
     * Create a voucher order, send confirmation email, and return QRIS payment data.
     */
    public function store(StoreVoucherOrderRequest $request, QrisGenerator $qrisGenerator): JsonResponse|RedirectResponse
    {
        $voucher = Voucher::query()
            ->with('category')
            ->whereKey($request->integer('voucher_id'))
            ->where('voucher_category_id', $request->integer('voucher_category_id'))
            ->where('status', 'Active')
            ->firstOrFail();

        $orderCode = $this->generateUniqueOrderCode();
        $voucherCode = $this->generateUniqueVoucherCode($voucher->product_code);
        $qrisPayload = $qrisGenerator->buildPayload($voucher->price, $orderCode, $voucher->product_code);
        $qrSvgDataUri = $qrisGenerator->renderSvgDataUri($qrisPayload);

        $order = VoucherOrder::query()->create([
            'voucher_id' => $voucher->id,
            'order_code' => $orderCode,
            'email' => trim($request->string('email')->toString()),
            'voucher_name' => $voucher->name,
            'voucher_description' => $voucher->resolvedDescription(),
            'price' => $voucher->price,
            'voucher_code' => $voucherCode,
            'qris_payload' => $qrisPayload,
            'status' => 'pending',
        ]);

        $emailSent = false;
        try {
            Mail::to($order->email)->send(new VoucherOrderMail($order));
            $order->forceFill(['email_sent_at' => now()])->save();
            $emailSent = true;
        } catch (Throwable $exception) {
            Log::warning('Failed to send voucher email.', [
                'order_code' => $order->order_code,
                'email' => $order->email,
                'error' => $exception->getMessage(),
            ]);
        }

        $result = [
            'order_code' => $order->order_code,
            'email' => $order->email,
            'email_sent' => $emailSent,
            'voucher' => [
                'id' => $voucher->id,
                'category_id' => $voucher->voucher_category_id,
                'category_name' => $voucher->category->name,
                'product_code' => $voucher->product_code,
                'name' => $voucher->name,
                'description' => $order->voucher_description,
                'price' => $voucher->price,
                'formatted_price' => $voucher->formattedPrice(),
            ],
            'qris' => [
                'payload' => $qrisPayload,
                'qr_svg_data_uri' => $qrSvgDataUri,
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json($result, 201);
        }

        return redirect()
            ->route('home')
            ->withInput()
            ->with('created_order', $result);
    }

    /**
     * Generate a unique order reference code.
     */
    private function generateUniqueOrderCode(): string
    {
        do {
            $code = 'VM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (VoucherOrder::query()->where('order_code', $code)->exists());

        return $code;
    }

    /**
     * Generate a unique digital voucher code.
     */
    private function generateUniqueVoucherCode(string $productCode): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', substr($productCode, 0, 6)) ?: 'VCHR');

        do {
            $code = $prefix.'-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
        } while (VoucherOrder::query()->where('voucher_code', $code)->exists());

        return $code;
    }
}
