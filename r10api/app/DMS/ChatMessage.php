<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;
use App\DMS\Users; // Make sure to import the Users model


class ChatMessage extends Model
{
    protected $connection = 'pgsql_third';
        protected $primaryKey = 'id';
    public $timestamps = true;

    protected $table = 'chat_messages';
    
    // Add timestamps

    protected $fillable = [
        'sender_id',
        'receiver_id',
        'message',
        'is_read'
    ];

    // Add timestamp casting
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'is_read' => 'boolean'
    ];

public function sender()
    {
        return $this->belongsTo(Users::class, 'sender_id', 'user_id');
    }

    public function receiver()
    {
        return $this->belongsTo(Users::class, 'receiver_id', 'user_id');
    }
}