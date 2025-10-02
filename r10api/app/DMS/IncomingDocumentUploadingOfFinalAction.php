<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;
use App\DMS\IncomingDocumentInitial;

class IncomingDocumentUploadingOfFinalAction extends Model
{
    protected $table = 'tbl_incoming_documents_uploading_of_final_action';
    protected $primaryKey = 'incoming_ufa_id';
    public $timestamps = true;

    protected $fillable = [
        'fk_incoming_initial_id',
        'date_released',
        'mode_of_release',
        'final_action_document',
    ];

    protected $casts = [
        'mode_of_release' => 'array',
        'final_action_document' => 'array',
    ];

    public function document()
    {
        return $this->belongsTo(IncomingDocumentInitial::class, 'fk_incoming_initial_id');
    }
}
