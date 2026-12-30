<div>
    <style>
        .pub-qr-page {
            min-height: 100dvh;
            background: #f5f6fb;
            color: #17161b;
            padding: 1.25rem 1rem 2.5rem;
            display: flex;
            align-items: flex-start;
            justify-content: center;
        }
        .pub-qr-shell {
            width: 100%;
            max-width: 34rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .pub-qr-card {
            background: #ffffff;
            border: 1px solid #dee0ed;
            border-radius: 1.125rem;
            padding: 1.25rem;
            box-shadow: 0 10px 30px -12px rgba(23, 22, 27, 0.12);
        }
        .pub-qr-brand-row {
            display: flex;
            align-items: center;
            gap: .85rem;
            padding-bottom: 1rem;
            margin-bottom: 1rem;
            border-bottom: 1px solid #ebedf5;
        }
        .pub-qr-logo {
            width: 2.85rem;
            height: 2.85rem;
            padding: .3rem;
            border-radius: .75rem;
            border: 1px solid #dee0ed;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .pub-qr-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }
        .pub-qr-kicker {
            font-size: .68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #5e6484;
        }
        .pub-qr-heading {
            font-size: 1.2rem;
            font-weight: 800;
            color: #17161b;
            margin: .15rem 0 0;
            line-height: 1.25;
        }
        .pub-qr-badge {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .32rem .75rem;
            border-radius: 999px;
            font-size: .74rem;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
            border: 1px solid transparent;
        }
        .pub-qr-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: currentColor;
            flex-shrink: 0;
        }
        .pub-qr-badge-ok {
            background: rgba(22, 163, 74, 0.10);
            color: #15803d;
            border-color: rgba(22, 163, 74, 0.28);
        }
        .pub-qr-badge-warn {
            background: rgba(217, 119, 6, 0.10);
            color: #b45309;
            border-color: rgba(217, 119, 6, 0.28);
        }
        .pub-qr-badge-bad {
            background: rgba(220, 38, 38, 0.10);
            color: #b91c1c;
            border-color: rgba(220, 38, 38, 0.28);
        }
        .pub-qr-desc {
            font-size: .86rem;
            line-height: 1.5;
            color: #4b506b;
            margin: .65rem 0 0;
        }
        .pub-qr-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .75rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px dashed #dee0ed;
        }
        @media (max-width: 480px) {
            .pub-qr-grid {
                grid-template-columns: 1fr;
            }
        }
        .pub-qr-item {
            background: #f8f9fc;
            border: 1px solid #ebedf5;
            border-radius: .75rem;
            padding: .65rem .8rem;
            min-width: 0;
        }
        .pub-qr-item-full {
            grid-column: 1 / -1;
        }
        .pub-qr-lbl {
            font-size: .68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #6b7280;
        }
        .pub-qr-val {
            font-size: .88rem;
            font-weight: 700;
            color: #17161b;
            margin-top: .18rem;
            word-break: break-word;
        }
        .pub-qr-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 2.75rem;
            border-radius: .8rem;
            background: #17161b;
            color: #ffffff;
            font-size: .86rem;
            font-weight: 700;
            text-decoration: none;
            margin-top: 1rem;
            transition: opacity .15s ease;
        }
        .pub-qr-btn:hover {
            opacity: .9;
        }
    </style>

    @php
        $badgeClass = match ($verificationStatus) {
            'verified' => 'pub-qr-badge-ok',
            'registered_legacy' => 'pub-qr-badge-warn',
            default => 'pub-qr-badge-bad',
        };
        $badgeLabel = match ($verificationStatus) {
            'verified' => 'VALID · ASET RESMI TERDAFTAR',
            'registered_legacy' => 'LOGIN DIPERLUKAN',
            default => 'TIDAK VALID · QR ASET TIDAK TERVERIFIKASI',
        };
        $statusDesc = match ($verificationStatus) {
            'verified' => 'Kode aset dan tanda tangan digital QR terverifikasi asli pada database inventaris Cluster Cabin Maintenance.',
            'registered_legacy' => 'Stiker QR ini belum memuat tanda tangan verifikasi digital publik. Silakan login ke sistem CBM untuk memeriksa detail aset dan mencetak ulang stiker QR baru.',
            default => 'Kode atau tanda tangan QR tidak cocok dengan aset resmi terdaftar di sistem CBM. Periksa keaslian stiker fisik atau hubungi admin aset.',
        };
        $specLine = collect([
            $publicAssetSummary['category'] ?? null,
            $publicAssetSummary['type'] ?? null,
            $publicAssetSummary['brand'] ?? null,
            $publicAssetSummary['color'] ?? null,
        ])->filter(fn ($v): bool => filled($v) && trim((string) $v) !== '-')->implode(' · ');
        $locationLine = collect([
            $publicAssetSummary['room_name'] ?? null,
            $publicAssetSummary['room_code'] ?? null,
            $publicAssetSummary['station'] ?? null,
        ])->filter(fn ($v): bool => filled($v) && trim((string) $v) !== '-')->implode(' · ');
    @endphp

    <div class="pub-qr-page">
        <div class="pub-qr-shell">
            <div class="pub-qr-card">
                <div class="pub-qr-brand-row">
                    <div class="pub-qr-logo">
                        <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Batam Aero Technic">
                    </div>
                    <div style="min-width:0;">
                        <div class="pub-qr-kicker">Batam Aero Technic &middot; Cabin Maintenance</div>
                        <h1 class="pub-qr-heading">Asset QR Verification</h1>
                    </div>
                </div>

                <div>
                    <span class="pub-qr-badge {{ $badgeClass }}">
                        <span class="pub-qr-dot"></span>
                        {{ $badgeLabel }}
                    </span>
                    <p class="pub-qr-desc">{{ $statusDesc }}</p>
                </div>

                @if($verificationStatus === 'verified' && is_array($publicAssetSummary))
                    <div class="pub-qr-grid">
                        <div class="pub-qr-item">
                            <div class="pub-qr-lbl">Kode Aset</div>
                            <div class="pub-qr-val" style="font-family: ui-monospace, monospace; color: #355bf5;">{{ $publicAssetSummary['code'] }}</div>
                        </div>
                        <div class="pub-qr-item">
                            <div class="pub-qr-lbl">Kondisi &amp; Status</div>
                            <div class="pub-qr-val">{{ $publicAssetSummary['condition'] }} &middot; {{ $publicAssetSummary['item_state'] }}</div>
                        </div>
                        <div class="pub-qr-item pub-qr-item-full">
                            <div class="pub-qr-lbl">Nama Aset</div>
                            <div class="pub-qr-val">{{ $publicAssetSummary['name'] }}</div>
                        </div>
                        @if($specLine !== '')
                            <div class="pub-qr-item pub-qr-item-full">
                                <div class="pub-qr-lbl">Kategori &amp; Spesifikasi</div>
                                <div class="pub-qr-val">{{ $specLine }}</div>
                            </div>
                        @endif
                        <div class="pub-qr-item">
                            <div class="pub-qr-lbl">Lokasi / Station</div>
                            <div class="pub-qr-val">{{ $locationLine ?: '-' }}</div>
                        </div>
                        <div class="pub-qr-item">
                            <div class="pub-qr-lbl">Pembaruan Terakhir</div>
                            <div class="pub-qr-val">{{ $publicAssetSummary['updated_at_display'] }}</div>
                        </div>
                    </div>
                @endif

                @auth
                    <a href="{{ route('dashboard') }}" class="pub-qr-btn">Kembali ke Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="pub-qr-btn">Login CBM untuk Detail Lengkap</a>
                @endauth
            </div>
        </div>
    </div>
</div>
