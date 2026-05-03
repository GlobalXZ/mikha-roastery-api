<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Product extends Model {
    use HasUuids;
    protected $fillable = [
        'outlet_id', 'category_id', 'name', 'description',
        'base_price', 'image_url', 'image_emoji', 'sku',
        'is_active', 'track_stock'
    ];
    protected $casts = ['is_active' => 'boolean', 'track_stock' => 'boolean', 'base_price' => 'decimal:2'];
    public function category() { return $this->belongsTo(Category::class); }
    public function outlet() { return $this->belongsTo(Outlet::class); }
    public function variants() { return $this->hasMany(ProductVariant::class)->orderBy('sort_order'); }
    public function addons() { return $this->hasMany(ProductAddon::class)->orderBy('sort_order'); }
    public function stock() { return $this->hasOne(Stock::class); }
}
