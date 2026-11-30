<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Voucher - vouchermurah.com</title>
</head>
<body style="margin:0;padding:24px;background-color:#f4f7fb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background-color:#ffffff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;">
        <tr>
            <td style="padding:24px 28px;background:linear-gradient(135deg,#0f766e,#0284c7);color:#ffffff;">
                <p style="margin:0;font-size:18px;font-weight:700;letter-spacing:-0.01em;">vouchermurah.com</p>
                <p style="margin:6px 0 0;font-size:13px;opacity:0.9;">Konfirmasi Pesanan &amp; Kode Voucher Digital</p>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Halo,</p>
                <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">
                    Terima kasih telah melakukan pemesanan di <strong>vouchermurah.com</strong>. Berikut detail voucher dan kode voucher Anda:
                </p>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:20px;">
                    <tr>
                        <td style="padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:13px;color:#64748b;">Nomor Pesanan</td>
                        <td style="padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:13px;font-weight:600;text-align:right;color:#0f172a;">{{ $order->order_code }}</td>
                    </tr>
                    <tr>
                        <td style="padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:13px;color:#64748b;">Voucher</td>
                        <td style="padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:13px;font-weight:600;text-align:right;color:#0f172a;">{{ $order->voucher_name }}</td>
                    </tr>
                    <tr>
                        <td style="padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:13px;color:#64748b;">Deskripsi</td>
                        <td style="padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:13px;text-align:right;color:#334155;">{{ $order->voucher_description }}</td>
                    </tr>
                    <tr>
                        <td style="padding:14px 16px;font-size:13px;color:#64748b;">Nominal Pembayaran</td>
                        <td style="padding:14px 16px;font-size:15px;font-weight:700;text-align:right;color:#0f766e;">{{ $order->formattedPrice() }}</td>
                    </tr>
                </table>

                <div style="padding:16px;border-radius:12px;background-color:#ecfdf5;border:1px dashed #10b981;text-align:center;margin-bottom:20px;">
                    <p style="margin:0 0 6px;font-size:12px;text-transform:uppercase;letter-spacing:0.08em;color:#047857;font-weight:600;">Kode Voucher Anda</p>
                    <p style="margin:0;font-size:20px;font-weight:700;letter-spacing:0.08em;color:#065f46;font-family:Consolas,'Courier New',monospace;">{{ $order->voucher_code }}</p>
                </div>

                <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
                    Silakan selesaikan pembayaran menggunakan kode QRIS yang tampil pada halaman pemesanan sesuai nominal di atas.
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 28px;background-color:#f8fafc;border-top:1px solid #e2e8f0;text-align:center;font-size:12px;color:#64748b;">
                &copy; 2026 Voucher Murah
            </td>
        </tr>
    </table>
</body>
</html>
