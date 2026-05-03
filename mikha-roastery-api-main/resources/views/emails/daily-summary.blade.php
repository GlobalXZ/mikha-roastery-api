<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ringkasan Penjualan Harian</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background: #FAF8F5; color: #1A1614; }
        .wrapper { max-width: 560px; margin: 0 auto; padding: 32px 16px; }
        .card { background: #FFFFFF; border-radius: 16px; overflow: hidden; box-shadow: 0 2px 16px rgba(61,43,31,0.08); }
        .header { background: #3D2B1F; padding: 28px 32px; }
        .header-logo { font-size: 13px; font-weight: 600; color: #C8A882; letter-spacing: 0.12em; text-transform: uppercase; }
        .header-title { font-size: 20px; font-weight: 600; color: #FAF8F5; margin-top: 8px; }
        .header-sub { font-size: 13px; color: rgba(250,248,245,0.6); margin-top: 4px; }
        .body { padding: 28px 32px; }
        .metrics { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 28px; }
        .metric { background: #F0EBE3; border-radius: 10px; padding: 16px; }
        .metric-label { font-size: 10px; color: #A89890; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 6px; }
        .metric-value { font-size: 20px; font-weight: 700; color: #1A1614; }
        .metric-value.green { color: #5A7A5A; }
        .metric-value.primary { color: #3D2B1F; }
        .section-title { font-size: 11px; font-weight: 600; color: #A89890; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 12px; }
        .product-item { display: flex; align-items: center; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid rgba(61,43,31,0.06); }
        .product-item:last-child { border-bottom: none; }
        .product-rank { font-size: 12px; color: #A89890; width: 20px; }
        .product-name { font-size: 13px; color: #1A1614; flex: 1; margin-left: 8px; }
        .product-revenue { font-size: 13px; font-weight: 500; color: #3D2B1F; }
        .product-qty { font-size: 11px; color: #A89890; margin-top: 1px; text-align: right; }
        .payment-item { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid rgba(61,43,31,0.06); }
        .payment-item:last-child { border-bottom: none; }
        .payment-method { font-size: 13px; color: #1A1614; }
        .payment-amount { font-size: 13px; font-weight: 500; color: #3D2B1F; }
        .divider { height: 1px; background: rgba(61,43,31,0.06); margin: 20px 0; }
        .footer { padding: 20px 32px; background: #F0EBE3; border-top: 1px solid rgba(61,43,31,0.08); }
        .footer p { font-size: 12px; color: #A89890; line-height: 1.6; }
        .footer strong { color: #7A6C65; }
        .cta { margin-top: 20px; text-align: center; }
        .cta a { display: inline-block; background: #3D2B1F; color: #FAF8F5; text-decoration: none; font-size: 13px; font-weight: 500; padding: 12px 28px; border-radius: 10px; }
        .no-data { text-align: center; color: #A89890; font-size: 13px; padding: 16px 0; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="card">
            <div class="header">
                <div class="header-logo">{{ $outletName }}</div>
                <div class="header-title">📊 Ringkasan Penjualan</div>
                <div class="header-sub">{{ $date }}</div>
            </div>
            <div class="body">

                {{-- Metrics --}}
                <div class="metrics">
                    <div class="metric">
                        <div class="metric-label">Total Revenue</div>
                        <div class="metric-value primary">Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</div>
                    </div>
                    <div class="metric">
                        <div class="metric-label">Total Transaksi</div>
                        <div class="metric-value">{{ $summary['total_transactions'] }}</div>
                    </div>
                    <div class="metric">
                        <div class="metric-label">Avg. Order</div>
                        <div class="metric-value">Rp {{ number_format($summary['avg_order'], 0, ',', '.') }}</div>
                    </div>
                    <div class="metric">
                        <div class="metric-label">Void</div>
                        <div class="metric-value">{{ $summary['voided_count'] ?? 0 }}</div>
                    </div>
                </div>

                {{-- Top Products --}}
                @if(!empty($summary['top_products']))
                <div class="section-title">Produk Terlaris Hari Ini</div>
                @foreach($summary['top_products'] as $i => $product)
                <div class="product-item">
                    <span class="product-rank">{{ $i + 1 }}</span>
                    <span class="product-name">{{ $product['product_name'] }}</span>
                    <div style="text-align:right">
                        <div class="product-revenue">Rp {{ number_format($product['total_revenue'], 0, ',', '.') }}</div>
                        <div class="product-qty">{{ $product['total_qty'] }} terjual</div>
                    </div>
                </div>
                @endforeach
                @else
                <p class="no-data">Belum ada data produk hari ini</p>
                @endif

                <div class="divider"></div>

                {{-- Payment breakdown --}}
                <div class="section-title">Breakdown Pembayaran</div>
                <div class="payment-item">
                    <span class="payment-method">💵 Tunai</span>
                    <span class="payment-amount">Rp {{ number_format($summary['cash_revenue'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="payment-item">
                    <span class="payment-method">▦ QRIS</span>
                    <span class="payment-amount">Rp {{ number_format($summary['qris_revenue'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="payment-item">
                    <span class="payment-method">🏦 Transfer</span>
                    <span class="payment-amount">Rp {{ number_format($summary['transfer_revenue'] ?? 0, 0, ',', '.') }}</span>
                </div>

                <div class="cta">
                    <a href="http://localhost:3000/reports">Lihat Laporan Lengkap</a>
                </div>
            </div>
            <div class="footer">
                <p>Email ini dikirim otomatis setiap malam oleh sistem <strong>{{ $outletName }}</strong>.<br>
                Ringkasan mencakup seluruh transaksi pada hari {{ $date }}.</p>
            </div>
        </div>
    </div>
</body>
</html>
