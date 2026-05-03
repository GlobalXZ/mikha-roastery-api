<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class StockMovement extends Model {
    use HasUuids;
    protected $fillable = [
        'outlet_id', 'product_id', 'user_id', 'transaction_id',
        'movement_type', 'quantity_before', 'quantity_change', 'quantity_after', 'notes'
    ];
    public function product() { return $this->belongsTo(Product::class); }
    public function user() { return $this->belongsTo(User::class); }
}
