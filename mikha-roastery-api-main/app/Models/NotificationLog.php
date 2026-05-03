<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class NotificationLog extends Model {
    use HasUuids;
    protected $fillable = ['outlet_id', 'channel', 'notification_type', 'recipient', 'subject', 'message_preview', 'status', 'error_message'];
}
