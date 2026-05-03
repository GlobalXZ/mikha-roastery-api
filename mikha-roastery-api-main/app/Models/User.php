<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject {
    use HasUuids;
    protected $fillable = ['outlet_id', 'name', 'email', 'password', 'pin', 'role', 'wa_number', 'is_active'];
    protected $hidden = ['password', 'pin', 'remember_token'];
    protected $casts = ['is_active' => 'boolean', 'last_login_at' => 'datetime'];
    public function getJWTIdentifier() { return $this->getKey(); }
    public function getJWTCustomClaims() { return ['role' => $this->role, 'outlet_id' => $this->outlet_id]; }
    public function outlet() { return $this->belongsTo(Outlet::class); }
}
