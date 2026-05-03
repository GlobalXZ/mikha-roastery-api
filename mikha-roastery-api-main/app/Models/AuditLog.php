<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class AuditLog extends Model {
    use HasUuids;
    protected $fillable = ['outlet_id', 'user_id', 'action', 'entity_type', 'entity_id', 'old_value', 'new_value', 'ip_address'];
    protected $casts = ['old_value' => 'array', 'new_value' => 'array'];
}
