<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class TransactionItem extends Model {
    use HasUuids;
    protected $fillable = [
        'transaction_id', 'product_id', 'product_name', 'variant_id',
        'variant_name', 'unit_price', 'quantity', 'subtotal', 'addons'
    ];
    protected $casts = ['addons' => 'array', 'unit_price' => 'decimal:2', 'subtotal' => 'decimal:2'];
    public function product() { return $this->belongsTo(Product::class); }
}
