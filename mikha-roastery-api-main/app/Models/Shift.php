<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Shift extends Model {
    use HasUuids;
    protected $fillable = [
        'outlet_id', 'opened_by', 'closed_by', 'status',
        'opening_cash', 'closing_cash', 'expected_cash', 'cash_difference',
        'notes', 'opened_at', 'closed_at'
    ];
    protected $casts = ['opened_at' => 'datetime', 'closed_at' => 'datetime'];
    public function transactions() { return $this->hasMany(Transaction::class); }
    public function openedBy() { return $this->belongsTo(User::class, 'opened_by'); }
}
