<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Transaction extends Model {
    use HasUuids;
    protected $fillable = [
        'outlet_id', 'shift_id', 'user_id', 'order_number', 'order_type',
        'table_number', 'status', 'subtotal', 'discount_amount', 'tax_amount',
        'total', 'payment_method', 'amount_paid', 'change_amount',
        'customer_wa', 'customer_email', 'notes', 'voided_by',
        'void_reason', 'voided_at', 'is_synced'
    ];
    protected $casts = [
        'subtotal' => 'decimal:2', 'total' => 'decimal:2',
        'voided_at' => 'datetime', 'is_synced' => 'boolean'
    ];
    public function items() { return $this->hasMany(TransactionItem::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function outlet() { return $this->belongsTo(Outlet::class); }
    public function shift() { return $this->belongsTo(Shift::class); }
}
