<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ProductVariant extends Model {
    use HasUuids;
    protected $fillable = ['product_id', 'name', 'type', 'price_adj', 'is_default', 'is_active', 'sort_order'];
    protected $casts = ['is_default' => 'boolean', 'is_active' => 'boolean', 'price_adj' => 'decimal:2'];
}
