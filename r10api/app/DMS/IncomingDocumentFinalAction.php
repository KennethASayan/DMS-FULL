<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;
use App\DMS\IncomingDocumentInitial;

class IncomingDocumentFinalAction extends Model
{
    protected $table = 'tbl_incoming_documents_final_action';
    protected $primaryKey = 'incoming_fa_id';
    public $timestamps = true;

    protected $fillable = [
        'fk_incoming_initial_id',
        'date_received_by_final_action_office',
        'time_received_by_final_action_office',
        'no_compliance',
        'instructions_for_final_action',
        'document_type',
    ];

    public function document()
    {
        return $this->belongsTo(IncomingDocumentInitial::class, 'fk_incoming_initial_id');
    }
}
