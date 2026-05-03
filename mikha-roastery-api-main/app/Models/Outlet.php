<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Outlet extends Model {
    use HasUuids;
    protected $fillable = ['name', 'address', 'phone', 'email', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
    public function users() { return $this->hasMany(User::class); }
    public function categories() { return $this->hasMany(Category::class); }
    public function products() { return $this->hasMany(Product::class); }
    public function transactions() { return $this->hasMany(Transaction::class); }
    public function stocks() { return $this->hasMany(Stock::class); }
}
