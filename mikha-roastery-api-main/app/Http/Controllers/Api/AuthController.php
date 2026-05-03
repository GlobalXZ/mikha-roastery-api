<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller {
    public function login(Request $request) {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);
        $user = User::where('email', $request->email)->where('is_active', true)->first();
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Email atau password salah'], 401);
        }
        $token = JWTAuth::fromUser($user);
        $user->update(['last_login_at' => now()]);
        AuditLog::create([
            'outlet_id' => $user->outlet_id,
            'user_id' => $user->id,
            'action' => 'user_login',
            'entity_type' => 'user',
            'entity_id' => $user->id,
            'ip_address' => $request->ip(),
        ]);
        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'outlet_id' => $user->outlet_id,
            ]
        ]);
    }

    public function me(Request $request) {
        return response()->json(['user' => $request->user()]);
    }

    public function logout(Request $request) {
        JWTAuth::invalidate(JWTAuth::getToken());
        return response()->json(['message' => 'Berhasil logout']);
    }

    public function verifyPin(Request $request) {
        $request->validate(['pin' => 'required|string']);
        $user = $request->user();
        if (!Hash::check($request->pin, $user->pin)) {
            return response()->json(['message' => 'PIN salah'], 401);
        }
        return response()->json(['message' => 'PIN valid']);
    }
}
