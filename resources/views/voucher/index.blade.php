@php
    $catalog = $categories->map(function ($category) {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'vouchers' => $category->activeVouchers->map(function ($voucher) {
                return [
                    'id' => $voucher->id,
                    'product_code' => $voucher->product_code,
                    'name' => $voucher->name,
                    'description' => $voucher->resolvedDescription(),
                    'price' => $voucher->price,
                    'formatted_price' => $voucher->formattedPrice(),
                ];
            })->values(),
        ];
    })->values();

    $initialOrder = session('created_order');
    $selectedCategoryId = old('voucher_category_id', $initialOrder['voucher']['category_id'] ?? '');
    $selectedVoucherId = old('voucher_id', $initialOrder['voucher']['id'] ?? '');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>vouchermurah.com — Beli Voucher Digital Mudah &amp; Cepat</title>
    <style>
        :root {
            --bg-page: #f3f7fa;
            --bg-card: #ffffff;
            --bg-subtle: #f8fafc;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --border-default: #cbd5e1;
            --border-strong: #64748b;
            --brand-teal: #0f766e;
            --brand-teal-hover: #0d645d;
            --brand-sky: #0284c7;
            --brand-soft: #ecfdf5;
            --error-color: #c5221f;
            --error-bg: #fce8e6;
            --valid-color: #137333;
            --focus-ring: #0b57d0;
            --shadow-card: 0 12px 32px -12px rgba(15, 23, 42, 0.12), 0 2px 6px rgba(15, 23, 42, 0.04);
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            line-height: 1.5;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: var(--text-primary);
            background-color: var(--bg-page);
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background:
                radial-gradient(circle at 12% 10%, rgba(15, 118, 110, 0.09), transparent 42%),
                radial-gradient(circle at 88% 12%, rgba(2, 132, 199, 0.09), transparent 42%),
                var(--bg-page);
        }

        .visually-hidden:where(:not(:focus-within, :active)) {
            position: absolute !important;
            clip-path: inset(50%) !important;
            overflow: hidden !important;
            width: 1px !important;
            height: 1px !important;
            margin: -1px !important;
            padding: 0 !important;
            border: 0 !important;
            white-space: nowrap !important;
        }

        .container {
            width: 100%;
            max-width: 1040px;
            margin-inline: auto;
            padding-inline: 1.25rem;
        }

        .site-header {
            background-color: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid #e2e8f0;
        }

        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding-block: 0.9rem;
            flex-wrap: wrap;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: var(--text-primary);
        }

        .brand-logo {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
        }

        .brand-name {
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--text-primary);
        }

        .brand-tagline {
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        .header-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.4rem 0.75rem;
            border-radius: 999px;
            background-color: var(--brand-soft);
            color: var(--brand-teal);
            font-size: 0.8rem;
            font-weight: 600;
            border: 1px solid #a7f3d0;
        }

        .main-content {
            flex: 1;
            padding-block: 2rem 3rem;
        }

        .hero-intro {
            text-align: center;
            max-width: 640px;
            margin: 0 auto 2rem;
        }

        .hero-intro h1 {
            margin: 0 0 0.5rem;
            font-size: clamp(1.5rem, 2.8vw, 2.1rem);
            font-weight: 800;
            letter-spacing: -0.025em;
            color: var(--text-primary);
        }

        .hero-intro p {
            margin: 0;
            color: var(--text-secondary);
            font-size: 0.975rem;
        }

        .workspace-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
            align-items: start;
        }

        .workspace-grid.has-qris {
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.9fr);
        }

        @media (max-width: 860px) {
            .workspace-grid.has-qris {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        .card {
            background-color: var(--bg-card);
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: var(--shadow-card);
            padding: 1.75rem;
        }

        .workspace-grid:not(.has-qris) .form-card {
            max-width: 640px;
            width: 100%;
            margin-inline: auto;
        }

        .card-title {
            margin: 0 0 0.25rem;
            font-size: 1.2rem;
            font-weight: 700;
        }

        .card-subtitle {
            margin: 0 0 1.5rem;
            font-size: 0.875rem;
            color: var(--text-muted);
        }

        .field {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            margin-block-end: 1.5rem;
        }

        .field label {
            font-size: 0.925rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-block-end: 0.35rem;
        }

        .required-mark {
            color: var(--error-color);
            font-weight: 700;
        }

        .hint {
            display: block;
            color: var(--text-muted);
            font-size: 0.825rem;
            margin-block-end: 0.45rem;
        }

        select,
        input[type="email"] {
            font: inherit;
            font-size: max(1rem, 1em);
            width: 100%;
            min-height: 48px;
            padding: 0.7rem 0.9rem;
            border-radius: 12px;
            border: 1.5px solid var(--border-strong);
            background-color: #ffffff;
            color: var(--text-primary);
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }

        select {
            appearance: none;
            padding-inline-end: 2.75rem;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.9rem center;
            cursor: pointer;
        }

        @media (pointer: coarse) {
            select,
            input[type="email"] {
                min-height: 52px;
            }
        }

        select:focus-visible,
        input[type="email"]:focus-visible,
        button:focus-visible {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        :is(select, input[type="email"]):is(:user-invalid, .user-invalid-fallback) {
            border-color: var(--error-color);
            background-color: var(--error-bg);
        }

        :is(select, input[type="email"]):is(:user-valid, .user-valid-fallback) {
            border-color: var(--valid-color);
        }

        .error-msg {
            display: none;
            color: var(--error-color);
            font-size: 0.85rem;
            font-weight: 500;
            margin-block-start: 0.45rem;
        }

        :is(select, input[type="email"]):is(:user-invalid, .user-invalid-fallback) + .error-msg,
        .error-msg.is-visible {
            display: flex;
            align-items: flex-start;
            gap: 0.35rem;
        }

        .voucher-fieldset {
            border: 0;
            margin: 0 0 1.5rem;
            padding: 0;
        }

        .voucher-fieldset[hidden] {
            display: none;
        }

        .voucher-fieldset legend {
            font-size: 0.925rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-block-end: 0.3rem;
            padding: 0;
        }

        .voucher-list {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.7rem;
            margin-block-start: 0.5rem;
        }

        .voucher-option {
            position: relative;
        }

        .voucher-option input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 1px;
            height: 1px;
            margin: 0;
        }

        .voucher-card {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            padding: 0.95rem 1rem;
            border-radius: 14px;
            border: 1.5px solid #cbd5e1;
            background-color: var(--bg-subtle);
            cursor: pointer;
            min-height: 48px;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }

        .voucher-card:hover {
            border-color: var(--brand-teal);
            background-color: #f0fdfa;
        }

        .voucher-option input[type="radio"]:checked + .voucher-card {
            border-color: var(--brand-teal);
            background-color: #f0fdfa;
            box-shadow: 0 0 0 1px var(--brand-teal);
        }

        .voucher-option input[type="radio"]:focus-visible + .voucher-card {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        .voucher-meta {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }

        .voucher-title-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .voucher-radio-dot {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 2px solid #64748b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: #fff;
        }

        .voucher-option input[type="radio"]:checked + .voucher-card .voucher-radio-dot {
            border-color: var(--brand-teal);
        }

        .voucher-option input[type="radio"]:checked + .voucher-card .voucher-radio-dot::after {
            content: "";
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background-color: var(--brand-teal);
        }

        .voucher-name {
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--text-primary);
        }

        .voucher-desc {
            font-size: 0.82rem;
            color: var(--text-secondary);
            padding-inline-start: 1.65rem;
        }

        .voucher-price {
            font-weight: 800;
            font-size: 0.95rem;
            color: var(--brand-teal);
            white-space: nowrap;
            background-color: #ffffff;
            border: 1px solid #99f6e4;
            border-radius: 999px;
            padding: 0.25rem 0.65rem;
        }

        .submit-btn {
            width: 100%;
            min-height: 50px;
            border: 0;
            border-radius: 12px;
            padding: 0.85rem 1.25rem;
            font: inherit;
            font-size: 1rem;
            font-weight: 700;
            color: #ffffff;
            background: linear-gradient(135deg, var(--brand-teal), var(--brand-sky));
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: transform 0.1s ease, opacity 0.15s ease, box-shadow 0.15s ease;
            box-shadow: 0 8px 18px -6px rgba(15, 118, 110, 0.45);
        }

        .submit-btn:hover:not(:disabled) {
            opacity: 0.95;
            transform: translateY(-1px);
        }

        .submit-btn:disabled {
            opacity: 0.7;
            cursor: wait;
        }

        .alert-banner {
            padding: 0.85rem 1rem;
            border-radius: 12px;
            font-size: 0.875rem;
            margin-block-end: 1.25rem;
            background-color: var(--error-bg);
            border: 1px solid #f2b8b5;
            color: var(--error-color);
        }

        .alert-banner ul {
            margin: 0.35rem 0 0 1.25rem;
            padding: 0;
        }

        .qris-card {
            border-top: 4px solid var(--brand-teal);
        }

        .qris-card[hidden] {
            display: none;
        }

        .qris-badge-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-block-end: 1rem;
        }

        .qris-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.7rem;
            border-radius: 8px;
            background-color: #0f172a;
            color: #ffffff;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.08em;
        }

        .order-ref {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-muted);
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }

        .qris-box {
            background-color: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 16px;
            padding: 1.25rem;
            text-align: center;
            margin-block-end: 1.25rem;
        }

        .qris-merchant {
            font-weight: 800;
            font-size: 1rem;
            color: var(--text-primary);
            margin-block-end: 0.2rem;
        }

        .qris-amount {
            font-weight: 800;
            font-size: 1.55rem;
            color: var(--brand-teal);
            margin-block-end: 0.9rem;
        }

        .qris-image-wrap {
            display: inline-flex;
            padding: 0.65rem;
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        .qris-image-wrap img {
            width: 220px;
            height: 220px;
            display: block;
        }

        .qris-scan-hint {
            margin: 0.75rem 0 0;
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .summary-list {
            margin: 0;
            padding: 0;
            list-style: none;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background-color: var(--bg-subtle);
            overflow: hidden;
        }

        .summary-list li {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-list li:last-child {
            border-bottom: 0;
        }

        .summary-label {
            color: var(--text-muted);
            flex-shrink: 0;
        }

        .summary-value {
            color: var(--text-primary);
            font-weight: 600;
            text-align: right;
        }

        .email-notice {
            margin-block-start: 1rem;
            padding: 0.8rem 0.95rem;
            border-radius: 12px;
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 0.84rem;
        }

        .secondary-btn {
            margin-block-start: 1rem;
            width: 100%;
            min-height: 44px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            background: #ffffff;
            color: var(--text-primary);
            font: inherit;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
        }

        .secondary-btn:hover {
            background-color: var(--bg-subtle);
        }

        .site-footer {
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding-block: 1.25rem;
            text-align: center;
            font-size: 0.875rem;
            color: var(--text-muted);
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('home') }}" class="brand">
                <svg class="brand-logo" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <defs>
                        <linearGradient id="vmLogoGrad" x1="4" y1="4" x2="44" y2="44" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#0F766E"/>
                            <stop offset="1" stop-color="#0284C7"/>
                        </linearGradient>
                    </defs>
                    <rect width="48" height="48" rx="14" fill="url(#vmLogoGrad)"/>
                    <path d="M12 18C12 16.3431 13.3431 15 15 15H33C34.6569 15 36 16.3431 36 18V21.2C34.45 21.2 33.2 22.45 33.2 24C33.2 25.55 34.45 26.8 36 26.8V30C36 31.6569 34.6569 33 33 33H15C13.3431 33 12 31.6569 12 30V26.8C13.55 26.8 14.8 25.55 14.8 24C14.8 22.45 13.55 21.2 12 21.2V18Z" stroke="white" stroke-width="2.4" stroke-linejoin="round"/>
                    <path d="M19.5 21L24 27.5L28.5 21" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span class="brand-text">
                    <span class="brand-name">vouchermurah.com</span>
                    <span class="brand-tagline">Voucher Belanja Digital Hemat &amp; Instan</span>
                </span>
            </a>

            <span class="header-badge">
                <span aria-hidden="true">⚡</span> Langsung QRIS • Tanpa Login
            </span>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="hero-intro">
                <h1>Beli Voucher Belanja Lebih Praktis</h1>
                <p>Pilih kategori voucher, cek nominal yang diinginkan, masukkan email penerima, lalu scan kode QRIS untuk menyelesaikan pembayaran.</p>
            </div>

            <div id="workspace-grid" class="workspace-grid {{ $initialOrder ? 'has-qris' : '' }}">
                <section class="card form-card" aria-labelledby="order-form-heading">
                    <h2 id="order-form-heading" class="card-title">Form Pemesanan Voucher</h2>
                    <p class="card-subtitle">Semua data voucher resmi diperbarui dari daftar harga terbaru.</p>

                    @if ($errors->any())
                        <div class="alert-banner" role="alert">
                            <strong>Mohon periksa kembali isian Anda:</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div id="server-error-banner" class="alert-banner" role="alert" hidden></div>

                    <form id="voucher-order-form" action="{{ route('orders.store') }}" method="POST" novalidate aria-labelledby="order-form-heading">
                        @csrf

                        <div class="field">
                            <label for="voucher_category_id">
                                Kategori Voucher <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <select
                                id="voucher_category_id"
                                name="voucher_category_id"
                                required
                                aria-invalid="false"
                                data-error="category-error"
                            >
                                <option value="" disabled {{ $selectedCategoryId === '' ? 'selected' : '' }}>-- Pilih Kategori Voucher --</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" {{ (string) $selectedCategoryId === (string) $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="category-error" class="error-msg">
                                <span role="img" aria-label="Error">❌</span>
                                <span>Silakan pilih kategori voucher terlebih dahulu.</span>
                            </div>
                        </div>

                        <fieldset id="voucher-items-section" class="voucher-fieldset" {{ $selectedCategoryId === '' ? 'hidden' : '' }}>
                            <legend>
                                Pilih Data Voucher <span class="required-mark" aria-hidden="true">*</span>
                            </legend>
                            <span class="hint">Item pertama terpilih otomatis. Anda dapat mengganti nominal sesuai kebutuhan.</span>
                            <div id="voucher-list" class="voucher-list"></div>
                            <div id="voucher-error" class="error-msg">
                                <span role="img" aria-label="Error">❌</span>
                                <span>Silakan pilih item voucher yang tersedia.</span>
                            </div>
                        </fieldset>

                        <div class="field">
                            <label for="email">
                                Alamat Email Penerima <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <span id="email-hint" class="hint">Kode voucher akan dikirimkan ke email ini (contoh: nama@email.com).</span>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email', $initialOrder['email'] ?? '') }}"
                                required
                                autocomplete="email"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                enterkeyhint="done"
                                aria-describedby="email-hint"
                                aria-invalid="false"
                                data-error="email-error"
                                placeholder="nama@email.com"
                            >
                            <div id="email-error" class="error-msg">
                                <span role="img" aria-label="Error">❌</span>
                                <span id="email-error-text">Masukkan alamat email yang valid (contoh: nama@email.com).</span>
                            </div>
                        </div>

                        <button type="submit" id="submit-btn" class="submit-btn">
                            Submit &amp; Tampilkan QRIS
                        </button>
                    </form>
                </section>

                <section
                    id="qris-result-card"
                    class="card qris-card"
                    aria-labelledby="qris-heading"
                    tabindex="-1"
                    {{ $initialOrder ? '' : 'hidden' }}
                >
                    <div class="qris-badge-bar">
                        <span class="qris-pill">QRIS PEMBAYARAN</span>
                        <span id="qris-order-code" class="order-ref">{{ $initialOrder['order_code'] ?? '' }}</span>
                    </div>

                    <h2 id="qris-heading" class="card-title">Scan QRIS untuk Membayar</h2>
                    <p class="card-subtitle">Nominal pembayaran otomatis terisi sesuai voucher pilihan Anda.</p>

                    <div class="qris-box">
                        <div class="qris-merchant">Voucher Murah (vouchermurah.com)</div>
                        <div id="qris-amount" class="qris-amount">{{ $initialOrder['voucher']['formatted_price'] ?? '' }}</div>
                        <div class="qris-image-wrap">
                            <img
                                id="qris-image"
                                src="{{ $initialOrder['qris']['qr_svg_data_uri'] ?? '' }}"
                                alt="Kode QRIS pembayaran voucher"
                            >
                        </div>
                        <p class="qris-scan-hint">Gunakan aplikasi mobile banking atau e-wallet berlogo QRIS.</p>
                    </div>

                    <ul class="summary-list">
                        <li>
                            <span class="summary-label">Nama Voucher</span>
                            <span id="qris-voucher-name" class="summary-value">{{ $initialOrder['voucher']['name'] ?? '' }}</span>
                        </li>
                        <li>
                            <span class="summary-label">Harga</span>
                            <span id="qris-voucher-price" class="summary-value">{{ $initialOrder['voucher']['formatted_price'] ?? '' }}</span>
                        </li>
                        <li>
                            <span class="summary-label">Deskripsi</span>
                            <span id="qris-voucher-desc" class="summary-value">{{ $initialOrder['voucher']['description'] ?? '' }}</span>
                        </li>
                    </ul>

                    <div id="qris-email-notice" class="email-notice" role="status" aria-live="polite">
                        @if ($initialOrder)
                            Kode voucher telah diproses untuk dikirim ke <strong>{{ $initialOrder['email'] }}</strong>.
                        @endif
                    </div>

                    <button type="button" id="copy-qris-btn" class="secondary-btn">
                        Salin Payload QRIS
                    </button>
                </section>
            </div>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            &copy; 2026 Voucher Murah
        </div>
    </footer>

    <script>
        (() => {
            const catalog = @json($catalog);
            const initialSelectedVoucherId = @json((string) $selectedVoucherId);
            const initialQrisPayload = @json($initialOrder['qris']['payload'] ?? '');

            const form = document.getElementById('voucher-order-form');
            const categorySelect = document.getElementById('voucher_category_id');
            const voucherSection = document.getElementById('voucher-items-section');
            const voucherList = document.getElementById('voucher-list');
            const voucherError = document.getElementById('voucher-error');
            const emailInput = document.getElementById('email');
            const emailErrorText = document.getElementById('email-error-text');
            const submitBtn = document.getElementById('submit-btn');
            const serverErrorBanner = document.getElementById('server-error-banner');

            const workspaceGrid = document.getElementById('workspace-grid');
            const qrisCard = document.getElementById('qris-result-card');
            const qrisOrderCode = document.getElementById('qris-order-code');
            const qrisAmount = document.getElementById('qris-amount');
            const qrisImage = document.getElementById('qris-image');
            const qrisVoucherName = document.getElementById('qris-voucher-name');
            const qrisVoucherPrice = document.getElementById('qris-voucher-price');
            const qrisVoucherDesc = document.getElementById('qris-voucher-desc');
            const qrisEmailNotice = document.getElementById('qris-email-notice');
            const copyQrisBtn = document.getElementById('copy-qris-btn');

            let currentQrisPayload = initialQrisPayload || '';
            const strictEmailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

            // Accessible error announcement helper (per modern-web-guidance)
            const announcer = document.createElement('div');
            announcer.setAttribute('aria-live', 'polite');
            announcer.classList.add('visually-hidden');
            document.body.append(announcer);
            let announceTimer;
            let announcedField;

            const linkError = (el, shown) => {
                const errorId = el.dataset.error;
                if (!errorId) {
                    return;
                }
                const ids = (el.getAttribute('aria-describedby') || '')
                    .split(/\s+/)
                    .filter((id) => id && id !== errorId);
                if (shown) {
                    ids.push(errorId);
                }
                if (ids.length) {
                    el.setAttribute('aria-describedby', ids.join(' '));
                } else {
                    el.removeAttribute('aria-describedby');
                }
            };

            const spokenText = (node) => {
                const copy = node.cloneNode(true);
                copy.querySelectorAll('[aria-hidden="true"]').forEach((n) => n.remove());
                copy.querySelectorAll('[role="img"][aria-label]').forEach((n) => {
                    n.replaceWith(`${n.getAttribute('aria-label')}: `);
                });
                return copy.textContent.replace(/\s+/g, ' ').trim();
            };

            const announceError = (el) => {
                const error = document.getElementById(el.dataset.error);
                if (!error) {
                    return;
                }
                const label = el.labels?.[0] ? `${spokenText(el.labels[0])}: ` : '';
                clearTimeout(announceTimer);
                announcer.textContent = '';
                announcedField = el;
                announceTimer = setTimeout(() => {
                    announcer.textContent = label + spokenText(error);
                }, 500);
            };

            const validateEmailConstraint = () => {
                const value = emailInput.value.trim();
                if (value === '') {
                    emailInput.setCustomValidity('Alamat email wajib diisi.');
                    emailErrorText.textContent = 'Alamat email wajib diisi untuk pengiriman kode voucher.';
                } else if (!strictEmailPattern.test(value)) {
                    emailInput.setCustomValidity('Format email tidak valid.');
                    emailErrorText.textContent = 'Format alamat email tidak valid. Contoh: nama@email.com.';
                } else {
                    emailInput.setCustomValidity('');
                }
            };

            const dirtyState = new WeakMap();
            const announced = new WeakSet();

            const syncFieldState = (el, forceShow = false, announce = false) => {
                if (!el || !el.matches('input, select')) {
                    return true;
                }

                if (el === emailInput) {
                    validateEmailConstraint();
                }

                const isValid = el.validity.valid;
                const nativeUserInvalid = (() => {
                    try {
                        return el.matches(':user-invalid');
                    } catch {
                        return false;
                    }
                })();

                const state = dirtyState.get(el) || { interacted: false };
                if (forceShow) {
                    state.interacted = true;
                    dirtyState.set(el, state);
                }

                const shouldShowInvalid = !isValid && (nativeUserInvalid || state.interacted || forceShow);

                el.classList.toggle('user-invalid-fallback', shouldShowInvalid);
                el.classList.toggle('user-valid-fallback', isValid && state.interacted);
                el.setAttribute('aria-invalid', shouldShowInvalid ? 'true' : 'false');
                linkError(el, shouldShowInvalid);

                if (shouldShowInvalid) {
                    if (announce && !announced.has(el)) {
                        announceError(el);
                        announced.add(el);
                    }
                } else {
                    announced.delete(el);
                    if (announcedField === el) {
                        clearTimeout(announceTimer);
                        announcer.textContent = '';
                    }
                }

                return isValid;
            };

            const renderCategoryVouchers = (categoryId, preferredVoucherId = '') => {
                const category = catalog.find((item) => String(item.id) === String(categoryId));
                voucherList.innerHTML = '';

                if (!category || category.vouchers.length === 0) {
                    voucherSection.hidden = true;
                    return;
                }

                voucherSection.hidden = false;
                voucherError.classList.remove('is-visible');

                category.vouchers.forEach((voucher, index) => {
                    const isChecked = preferredVoucherId !== ''
                        ? String(voucher.id) === String(preferredVoucherId)
                        : index === 0;

                    const wrapper = document.createElement('div');
                    wrapper.className = 'voucher-option';

                    const radio = document.createElement('input');
                    radio.type = 'radio';
                    radio.name = 'voucher_id';
                    radio.id = `voucher-${voucher.id}`;
                    radio.value = String(voucher.id);
                    radio.required = true;
                    radio.checked = isChecked;

                    const label = document.createElement('label');
                    label.className = 'voucher-card';
                    label.setAttribute('for', radio.id);

                    const meta = document.createElement('span');
                    meta.className = 'voucher-meta';

                    const titleRow = document.createElement('span');
                    titleRow.className = 'voucher-title-row';

                    const dot = document.createElement('span');
                    dot.className = 'voucher-radio-dot';
                    dot.setAttribute('aria-hidden', 'true');

                    const nameEl = document.createElement('span');
                    nameEl.className = 'voucher-name';
                    nameEl.textContent = voucher.name;

                    titleRow.append(dot, nameEl);

                    const descEl = document.createElement('span');
                    descEl.className = 'voucher-desc';
                    descEl.textContent = voucher.description;

                    meta.append(titleRow, descEl);

                    const priceEl = document.createElement('span');
                    priceEl.className = 'voucher-price';
                    priceEl.textContent = voucher.formatted_price;

                    label.append(meta, priceEl);
                    wrapper.append(radio, label);
                    voucherList.append(wrapper);
                });
            };

            // Initialize state if page reloaded with old input / server flash
            if (categorySelect.value !== '') {
                renderCategoryVouchers(categorySelect.value, initialSelectedVoucherId);
            }

            categorySelect.addEventListener('change', () => {
                dirtyState.set(categorySelect, { interacted: true });
                syncFieldState(categorySelect, false, true);
                renderCategoryVouchers(categorySelect.value);
            });

            categorySelect.addEventListener('blur', () => {
                const state = dirtyState.get(categorySelect) || { interacted: false };
                if (state.interacted) {
                    syncFieldState(categorySelect, false, true);
                }
            });

            emailInput.addEventListener('blur', () => {
                dirtyState.set(emailInput, { interacted: true });
                syncFieldState(emailInput, false, true);
            });

            emailInput.addEventListener('input', () => {
                validateEmailConstraint();
                if (emailInput.getAttribute('aria-invalid') === 'true' || emailInput.validity.valid) {
                    syncFieldState(emailInput, false, false);
                }
            });

            copyQrisBtn.addEventListener('click', async () => {
                if (!currentQrisPayload) {
                    return;
                }
                try {
                    await navigator.clipboard.writeText(currentQrisPayload);
                    copyQrisBtn.textContent = 'Payload QRIS Tersalin ✓';
                    setTimeout(() => {
                        copyQrisBtn.textContent = 'Salin Payload QRIS';
                    }, 2000);
                } catch {
                    copyQrisBtn.textContent = 'Salin manual tidak didukung browser';
                }
            });

            const showQrisResult = (data) => {
                currentQrisPayload = data.qris.payload;
                qrisOrderCode.textContent = data.order_code;
                qrisAmount.textContent = data.voucher.formatted_price;
                qrisImage.src = data.qris.qr_svg_data_uri;
                qrisImage.alt = `Kode QRIS pembayaran ${data.voucher.name} senilai ${data.voucher.formatted_price}`;
                qrisVoucherName.textContent = data.voucher.name;
                qrisVoucherPrice.textContent = data.voucher.formatted_price;
                qrisVoucherDesc.textContent = data.voucher.description;

                qrisEmailNotice.innerHTML = '';
                const textPrefix = document.createTextNode('Kode voucher telah diproses untuk dikirim ke ');
                const emailStrong = document.createElement('strong');
                emailStrong.textContent = data.email;
                const textSuffix = document.createTextNode('.');
                qrisEmailNotice.append(textPrefix, emailStrong, textSuffix);

                workspaceGrid.classList.add('has-qris');
                qrisCard.hidden = false;
                qrisCard.focus({ preventScroll: false });
                qrisCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            };

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                serverErrorBanner.hidden = true;
                serverErrorBanner.textContent = '';

                const categoryValid = syncFieldState(categorySelect, true, false);
                const selectedVoucher = form.querySelector('input[name="voucher_id"]:checked');
                const voucherValid = categoryValid && selectedVoucher !== null;

                if (categoryValid && !voucherValid) {
                    voucherError.classList.add('is-visible');
                } else {
                    voucherError.classList.remove('is-visible');
                }

                const emailValid = syncFieldState(emailInput, true, false);

                if (!categoryValid) {
                    categorySelect.focus();
                    return;
                }

                if (!voucherValid) {
                    const firstRadio = form.querySelector('input[name="voucher_id"]');
                    if (firstRadio) {
                        firstRadio.focus();
                    }
                    return;
                }

                if (!emailValid) {
                    emailInput.focus();
                    return;
                }

                const originalLabel = submitBtn.textContent;
                submitBtn.disabled = true;
                submitBtn.textContent = 'Membuat Kode QRIS...';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        body: new FormData(form),
                    });

                    const payload = await response.json();

                    if (!response.ok) {
                        if (response.status === 422 && payload.errors) {
                            if (payload.errors.voucher_category_id) {
                                categorySelect.classList.add('user-invalid-fallback');
                                categorySelect.setAttribute('aria-invalid', 'true');
                                linkError(categorySelect, true);
                                categorySelect.focus();
                            } else if (payload.errors.email) {
                                emailErrorText.textContent = payload.errors.email[0];
                                emailInput.classList.add('user-invalid-fallback');
                                emailInput.setAttribute('aria-invalid', 'true');
                                linkError(emailInput, true);
                                emailInput.focus();
                            } else {
                                serverErrorBanner.textContent = Object.values(payload.errors).flat().join(' ');
                                serverErrorBanner.hidden = false;
                            }
                            return;
                        }

                        serverErrorBanner.textContent = payload.message || 'Terjadi kesalahan saat memproses pesanan. Silakan coba lagi.';
                        serverErrorBanner.hidden = false;
                        return;
                    }

                    showQrisResult(payload);
                } catch {
                    // Fallback to standard POST submission if fetch fails unexpectedly
                    form.submit();
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalLabel;
                }
            });
        })();
    </script>
</body>
</html>
