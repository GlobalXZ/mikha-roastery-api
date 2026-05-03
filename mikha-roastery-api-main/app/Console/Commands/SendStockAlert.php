<?php
namespace App\Console\Commands;
use App\Services\NotificationService;
use App\Models\Outlet;
use Illuminate\Console\Command;

class SendStockAlert extends Command {
    protected $signature = 'notify:stock-alert';
    protected $description = 'Kirim alert stok menipis via email';

    public function handle(NotificationService $notificationService) {
        $outlets = Outlet::where('is_active', true)->get();
        foreach ($outlets as $outlet) {
            $result = $notificationService->sendStockAlert($outlet->id);
            $this->info($result['message']);
        }
    }
}
