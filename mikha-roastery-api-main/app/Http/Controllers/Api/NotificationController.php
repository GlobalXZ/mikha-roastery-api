<?php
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
        $request->validate(['email' => 'required|email']);
        $result = $this->notificationService->sendTestEmail($request->email);
        return response()->json($result);
    }
}
