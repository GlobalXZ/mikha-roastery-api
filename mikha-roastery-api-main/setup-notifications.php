<?php

/**
 * MIKHA ROASTERY — Notification Setup Script
 * Jalankan dari folder mikha-roastery-api:
 * php setup-notifications.php
 */

function writeFile($path, $content) {
    $dir = dirname($path);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($path, $content);
    echo "✓ $path\n";
}

// ============================================================
// NOTIFICATION CONTROLLER
// ============================================================
writeFile('app/Http/Controllers/Api/NotificationController.php', '<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller {
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService) {
        $this->notificationService = $notificationService;
    }

    public function sendStockAlert(Request $request) {
        $outletId = $request->user()->outlet_id;
        $result = $this->notificationService->sendStockAlert($outletId);
        return response()->json($result);
    }

    public function sendDailySummary(Request $request) {
        $outletId = $request->user()->outlet_id;
        $result = $this->notificationService->sendDailySummary($outletId);
        return response()->json($result);
    }

    public function testEmail(Request $request) {
        $request->validate([\'email\' => \'required|email\']);
        $result = $this->notificationService->sendTestEmail($request->email);
        return response()->json($result);
    }
}
');

// ============================================================
// NOTIFICATION SERVICE
// ============================================================
writeFile('app/Services/NotificationService.php', '<?php
namespace App\Services;
use App\Mail\StockAlertMail;
use App\Mail\DailySummaryMail;
use App\Models\Stock;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Outlet;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationService {

    public function sendStockAlert(string $outletId): array {
        $outlet = Outlet::find($outletId);
        $ownerEmail = env(\'OWNER_EMAIL\');

        if (!$ownerEmail) {
            return [\'success\' => false, \'message\' => \'OWNER_EMAIL tidak dikonfigurasi\'];
        }

        // Ambil stok yang menipis
        $lowStocks = Stock::with(\'product\')
            ->where(\'outlet_id\', $outletId)
            ->whereColumn(\'quantity\', \'<=\', \'low_stock_threshold\')
            ->whereHas(\'product\', fn($q) => $q->where(\'is_active\', true))
            ->get();

        if ($lowStocks->isEmpty()) {
            return [\'success\' => true, \'message\' => \'Tidak ada stok yang menipis\', \'count\' => 0];
        }

        $items = $lowStocks->map(fn($s) => [
            \'product_name\' => $s->product->name,
            \'quantity\' => floatval($s->quantity),
            \'threshold\' => floatval($s->low_stock_threshold),
            \'unit\' => $s->unit,
        ])->toArray();

        try {
            Mail::to($ownerEmail)->send(new StockAlertMail($items, $outlet->name));

            NotificationLog::create([
                \'outlet_id\' => $outletId,
                \'channel\' => \'email\',
                \'notification_type\' => \'stock_alert\',
                \'recipient\' => $ownerEmail,
                \'subject\' => \'Alert Stok Menipis - \' . $outlet->name,
                \'message_preview\' => count($items) . \' produk menipis\',
                \'status\' => \'sent\',
            ]);

            return [\'success\' => true, \'message\' => \'Email alert stok terkirim\', \'count\' => count($items)];
        } catch (\Exception $e) {
            Log::error(\'Stock alert email failed: \' . $e->getMessage());
            NotificationLog::create([
                \'outlet_id\' => $outletId,
                \'channel\' => \'email\',
                \'notification_type\' => \'stock_alert\',
                \'recipient\' => $ownerEmail,
                \'status\' => \'failed\',
                \'error_message\' => $e->getMessage(),
            ]);
            return [\'success\' => false, \'message\' => \'Gagal kirim email: \' . $e->getMessage()];
        }
    }

    public function sendDailySummary(string $outletId): array {
        $outlet = Outlet::find($outletId);
        $ownerEmail = env(\'OWNER_EMAIL\');

        if (!$ownerEmail) {
            return [\'success\' => false, \'message\' => \'OWNER_EMAIL tidak dikonfigurasi\'];
        }

        $today = now()->toDateString();

        // Hitung summary hari ini
        $transactions = Transaction::where(\'outlet_id\', $outletId)
            ->whereDate(\'created_at\', $today)
            ->where(\'status\', \'completed\')
            ->get();

        $voidedCount = Transaction::where(\'outlet_id\', $outletId)
            ->whereDate(\'created_at\', $today)
            ->where(\'status\', \'voided\')
            ->count();

        // Top 5 products hari ini
        $topProducts = DB::select("
            SELECT ti.product_name, SUM(ti.quantity) as total_qty, SUM(ti.subtotal) as total_revenue
            FROM transaction_items ti
            JOIN transactions t ON ti.transaction_id = t.id
            WHERE t.outlet_id = ? AND DATE(t.created_at) = ? AND t.status = \'completed\'
            GROUP BY ti.product_name
            ORDER BY total_revenue DESC
            LIMIT 5
        ", [$outletId, $today]);

        $summary = [
            \'total_revenue\' => $transactions->sum(\'total\'),
            \'total_transactions\' => $transactions->count(),
            \'avg_order\' => $transactions->count() > 0 ? $transactions->avg(\'total\') : 0,
            \'voided_count\' => $voidedCount,
            \'cash_revenue\' => $transactions->where(\'payment_method\', \'cash\')->sum(\'total\'),
            \'qris_revenue\' => $transactions->where(\'payment_method\', \'qris\')->sum(\'total\'),
            \'transfer_revenue\' => $transactions->where(\'payment_method\', \'transfer\')->sum(\'total\'),
            \'top_products\' => collect($topProducts)->map(fn($p) => (array)$p)->toArray(),
        ];

        try {
            Mail::to($ownerEmail)->send(new DailySummaryMail(
                $summary,
                $outlet->name,
                now()->format(\'l, d F Y\')
            ));

            NotificationLog::create([
                \'outlet_id\' => $outletId,
                \'channel\' => \'email\',
                \'notification_type\' => \'daily_summary\',
                \'recipient\' => $ownerEmail,
                \'subject\' => \'Ringkasan Penjualan - \' . $outlet->name,
                \'message_preview\' => \'Revenue: Rp \' . number_format($summary[\'total_revenue\'], 0, \',\', \'.\'),
                \'status\' => \'sent\',
            ]);

            return [\'success\' => true, \'message\' => \'Email ringkasan harian terkirim ke \' . $ownerEmail];
        } catch (\Exception $e) {
            Log::error(\'Daily summary email failed: \' . $e->getMessage());
            return [\'success\' => false, \'message\' => \'Gagal kirim email: \' . $e->getMessage()];
        }
    }

    public function sendTestEmail(string $email): array {
        try {
            Mail::raw(\'Test email dari Mikha Roastery. Konfigurasi email berhasil! 🎉\', function($msg) use ($email) {
                $msg->to($email)->subject(\'✅ Test Email - Mikha Roastery\');
            });
            return [\'success\' => true, \'message\' => \'Test email terkirim ke \' . $email];
        } catch (\Exception $e) {
            return [\'success\' => false, \'message\' => \'Gagal: \' . $e->getMessage()];
        }
    }
}
');

// ============================================================
// ARTISAN COMMANDS
// ============================================================
writeFile('app/Console/Commands/SendDailySummary.php', '<?php
namespace App\Console\Commands;
use App\Services\NotificationService;
use App\Models\Outlet;
use Illuminate\Console\Command;

class SendDailySummary extends Command {
    protected $signature = \'notify:daily-summary\';
    protected $description = \'Kirim ringkasan penjualan harian via email\';

    public function handle(NotificationService $notificationService) {
        $outlets = Outlet::where(\'is_active\', true)->get();
        foreach ($outlets as $outlet) {
            $result = $notificationService->sendDailySummary($outlet->id);
            $this->info($result[\'message\']);
        }
    }
}
');

writeFile('app/Console/Commands/SendStockAlert.php', '<?php
namespace App\Console\Commands;
use App\Services\NotificationService;
use App\Models\Outlet;
use Illuminate\Console\Command;

class SendStockAlert extends Command {
    protected $signature = \'notify:stock-alert\';
    protected $description = \'Kirim alert stok menipis via email\';

    public function handle(NotificationService $notificationService) {
        $outlets = Outlet::where(\'is_active\', true)->get();
        foreach ($outlets as $outlet) {
            $result = $notificationService->sendStockAlert($outlet->id);
            $this->info($result[\'message\']);
        }
    }
}
');

// ============================================================
// SCHEDULER
// ============================================================
writeFile('routes/console.php', '<?php
use Illuminate\Support\Facades\Schedule;

// Kirim ringkasan harian setiap malam jam 21:00
Schedule::command(\'notify:daily-summary\')->dailyAt(\'21:00\');

// Cek stok menipis setiap 4 jam
Schedule::command(\'notify:stock-alert\')->everySixHours();
');

// ============================================================
// UPDATE ROUTES API - tambah notification routes
// ============================================================
$apiRoutes = file_get_contents('routes/api.php');
if (strpos($apiRoutes, 'NotificationController') === false) {
    $apiRoutes = str_replace(
        "use App\Http\Controllers\Api\ReportController;",
        "use App\Http\Controllers\Api\ReportController;\nuse App\Http\Controllers\Api\NotificationController;",
        $apiRoutes
    );
    $apiRoutes = str_replace(
        "    Route::get('reports/top-products', [ReportController::class, 'topProducts']);",
        "    Route::get('reports/top-products', [ReportController::class, 'topProducts']);\n\n    // Notifications\n    Route::post('notifications/stock-alert', [NotificationController::class, 'sendStockAlert']);\n    Route::post('notifications/daily-summary', [NotificationController::class, 'sendDailySummary']);\n    Route::post('notifications/test', [NotificationController::class, 'testEmail']);",
        $apiRoutes
    );
    file_put_contents('routes/api.php', $apiRoutes);
    echo "✓ routes/api.php (notification routes ditambahkan)\n";
}

echo "\n✅ Setup notifikasi selesai!\n";
echo "Jalankan test email:\n";
echo "php artisan notify:stock-alert\n";
echo "php artisan notify:daily-summary\n";
