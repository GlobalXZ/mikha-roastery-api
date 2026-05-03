<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ProductAddon extends Model {
    use HasUuids;
    protected $fillable = ['product_id', 'name', 'price', 'is_active', 'sort_order'];
    protected $casts = ['is_active' => 'boolean', 'price' => 'decimal:2'];
}
