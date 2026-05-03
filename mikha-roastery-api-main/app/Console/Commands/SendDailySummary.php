<?php
namespace App\Console\Commands;
use App\Services\NotificationService;
use App\Models\Outlet;
use Illuminate\Console\Command;

class SendDailySummary extends Command {
    protected $signature = 'notify:daily-summary';
    protected $description = 'Kirim ringkasan penjualan harian via email';

    public function handle(NotificationService $notificationService) {
        $outlets = Outlet::where('is_active', true)->get();
        foreach ($outlets as $outlet) {
            $result = $notificationService->sendDailySummary($outlet->id);
            $this->info($result['message']);
        }
    }
}
