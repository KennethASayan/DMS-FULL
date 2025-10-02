<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;

class IncomingDocumentUploadingOfFinalActionHistory extends Model
{
    protected $table = 'tbl_incoming_documents_uploading_of_final_action_history';
    protected $primaryKey = 'upload_id';

    protected $fillable = [
        'fk_incoming_initial_id',
        'office_name',
        'date_released',
        'mode_of_release',
        'final_action_document'
    ];

    protected $casts = [
        'mode_of_release' => 'array',
        'final_action_document' => 'array',
    ];


    public function document()
    {
        return $this->belongsTo(IncomingDocumentInitial::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }
}
