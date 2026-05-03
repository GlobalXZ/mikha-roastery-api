<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Stock extends Model {
    use HasUuids;
    protected $fillable = ['outlet_id', 'product_id', 'quantity', 'unit', 'low_stock_threshold'];
    protected $casts = ['quantity' => 'decimal:3', 'low_stock_threshold' => 'decimal:3'];
    public function product() { return $this->belongsTo(Product::class); }
    public function isLow(): bool { return $this->quantity <= $this->low_stock_threshold; }
}
