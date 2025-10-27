<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;
use App\DMS\IncomingDocumentInitial;

class IncomingDocumentOard extends Model
{
    protected $table = 'tbl_incoming_documents_oard';
    protected $primaryKey = 'incoming_oard_id';
    public $timestamps = true;
    protected $fillable = [
        'fk_incoming_initial_id',
        'final_action_office',
        'ard_instructions',
    ];

    protected $casts = [
    'final_action_office' => 'array',
    ];

    public function document()
    {
        return $this->belongsTo(IncomingDocumentInitial::class, 'fk_incoming_initial_id');
    }
}
