<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alert Stok Menipis</title>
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
        .alert-banner { background: rgba(160,64,64,0.08); border: 1px solid rgba(160,64,64,0.20); border-radius: 10px; padding: 14px 16px; margin-bottom: 24px; }
        .alert-banner p { font-size: 13px; color: #A04040; }
        .section-title { font-size: 11px; font-weight: 600; color: #A89890; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 12px; }
        .stock-item { display: flex; align-items: center; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid rgba(61,43,31,0.06); }
        .stock-item:last-child { border-bottom: none; }
        .stock-name { font-size: 14px; font-weight: 500; color: #1A1614; }
        .stock-detail { font-size: 12px; color: #A89890; margin-top: 2px; }
        .stock-badge { font-size: 11px; font-weight: 500; padding: 4px 10px; border-radius: 999px; }
        .badge-critical { background: rgba(160,64,64,0.10); color: #A04040; }
        .badge-warning { background: rgba(196,136,58,0.10); color: #C4883A; }
        .footer { padding: 20px 32px; background: #F0EBE3; border-top: 1px solid rgba(61,43,31,0.08); }
        .footer p { font-size: 12px; color: #A89890; line-height: 1.6; }
        .footer strong { color: #7A6C65; }
        .cta { margin-top: 20px; text-align: center; }
        .cta a { display: inline-block; background: #3D2B1F; color: #FAF8F5; text-decoration: none; font-size: 13px; font-weight: 500; padding: 12px 28px; border-radius: 10px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="card">
            <div class="header">
                <div class="header-logo">{{ $outletName }}</div>
                <div class="header-title">⚠️ Alert Stok Menipis</div>
                <div class="header-sub">{{ now()->format('l, d F Y · H:i') }} WIB</div>
            </div>
            <div class="body">
                <div class="alert-banner">
                    <p>{{ count($lowStockItems) }} produk memerlukan perhatian segera. Segera lakukan restok untuk menghindari kehabisan stok saat operasional.</p>
                </div>

                <div class="section-title">Produk yang perlu direstok</div>

                @foreach($lowStockItems as $item)
                <div class="stock-item">
                    <div>
                        <div class="stock-name">{{ $item['product_name'] }}</div>
                        <div class="stock-detail">
                            Sisa: {{ $item['quantity'] }} {{ $item['unit'] }} &nbsp;·&nbsp; Threshold: {{ $item['threshold'] }} {{ $item['unit'] }}
                        </div>
                    </div>
                    <span class="stock-badge {{ $item['quantity'] <= 0 ? 'badge-critical' : 'badge-warning' }}">
                        {{ $item['quantity'] <= 0 ? 'Habis' : 'Menipis' }}
                    </span>
                </div>
                @endforeach

                <div class="cta">
                    <a href="http://localhost:3000/stock">Kelola Stok Sekarang</a>
                </div>
            </div>
            <div class="footer">
                <p>Email ini dikirim otomatis oleh sistem <strong>{{ $outletName }}</strong>.<br>
                Anda menerima email ini karena terdaftar sebagai penerima notifikasi stok.</p>
            </div>
        </div>
    </div>
</body>
</html>
