<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $table = 'messages';
    
    protected $fillable = [
        'sender_email', 
        'receiver_email', 
        'subject', 
        'body',
        'attachment_path',
        'is_read', 
        'read_at', 
        'parent_id',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_email', 'email');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_email', 'email');
    }
    
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'parent_id');
    }
    
    public function replies()
    {
        return $this->hasMany(Message::class, 'parent_id');
    }
    
    public function markAsRead(): void
    {
        if (!$this->is_read) {
            $this->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }
    }
    
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }
    
    public function scopeToUser($query, $email)
    {
        return $query->where('receiver_email', $email);
    }
    
    public function scopeFromUser($query, $email)
    {
        return $query->where('sender_email', $email);
    }
    
    public function scopeConversation($query, $user1, $user2)
    {
        return $query->where(function($q) use ($user1, $user2) {
            $q->where('sender_email', $user1)->where('receiver_email', $user2);
        })->orWhere(function($q) use ($user1, $user2) {
            $q->where('sender_email', $user2)->where('receiver_email', $user1);
        });
    }
}