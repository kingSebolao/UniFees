<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'actor_email', 'action', 'module', 'description', 'ip_address',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'actor_email', 'email');
    }

    public static function record($action, $module, $description = null)
    {
        return static::create([
            'actor_email' => auth()->user()?->email,
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'ip_address' => request()->ip(),
        ]);
    }
}