<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;
use App\DMS\Users;

class Logs extends Model
{
    protected $connection = 'pgsql_third';

    protected $table = 'logs';

    protected $primaryKey = 'logs_id';

    protected $fillable = [
        'user_id',
        'action',
        'action_author',
        'created_at',
        'updated_at'
    ];

    public function user()
    {
        return $this->belongsTo(Users::class, 'user_id', 'user_id');
    }
}
