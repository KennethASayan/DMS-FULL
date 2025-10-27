<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;
use App\DMS\IncomingDocumentInitial;

class IncomingDocumentDocumentApproval extends Model
{
    protected $table = 'tbl_incoming_documents_document_approval';
    protected $primaryKey = 'incoming_approval_id';
    public $timestamps = true;

    protected $fillable = [
        'fk_incoming_initial_id',
        'date_received_by_oard_approval',
        'time_received_by_oard_approval',
        'oard_date_returned_to_action_office_for_revision',
        'date_received_by_oard_after_revision',
        'date_received_by_ored',
        'time_received_by_ored',
        'ored_date_returned_to_action_office_for_revision',
        'date_received_by_ored_after_revision',
        'date_released_to_action_office',
        'time_released_to_action_office'
    ];

    public function document()
    {
        return $this->belongsTo(IncomingDocumentInitial::class, 'fk_incoming_initial_id');
    }
}
