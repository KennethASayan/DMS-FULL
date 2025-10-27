<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;

class IncomingDocumentFinalActionHistory extends Model
{
    protected $connection = 'pgsql_third';
    protected $table = 'tbl_incoming_document_final_action_history';
    protected $primaryKey = 'final_action_history_id';
    public $timestamps = true;

    protected $fillable = [
        'fk_incoming_initial_id',
        'office_name',
        'date_received_by_final_action_office',
        'time_received_by_final_action_office',
        'no_compliance',
        'instructions_for_final_action',
        'document_type',
    ];

    public function document()
    {
        return $this->belongsTo(IncomingDocumentInitial::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }
}
