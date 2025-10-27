<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;

use App\DMS\IncomingDocumentOard;
use App\DMS\IncomingDocumentFinalAction;
use App\DMS\IncomingDocumentRerouted;
use App\DMS\IncomingDocumentDocumentApproval;
use App\DMS\IncomingDocumentUploadingOfFinalAction;
use App\DMS\IncomingDocumentFinalActionHistory;
use App\DMS\IncomingDocumentUploadingOfFinalActionHistory;
use App\DMS\IncomingDocumentReroutedReceipt;
use App\DMS\IncomingDocumentOardReceipt; // Ensure this model is used if it wasn't already

class IncomingDocumentInitial extends Model
{
    protected $table = 'tbl_incoming_documents_initial';
    protected $primaryKey = 'incoming_initial_id';
    public $timestamps = true;

    protected $fillable = [
        'document_no',
        'receiving_office',
        'date_received',
        'time_received',
        'document_deadline',
        'arta_deadline',
        'document_classification',
        'subject',
        'name_of_sender_and_address_or_office',
        'date_received_by_ored_or_hea',
        'time_received_by_ored_or_hea',
        'remarks_from_ored_or_hea',
        'referred_office',
        'status',
        'date_released_to_bureaus',
        'time_released_to_bureaus',
        'red_instructions_type',
        'red_instructions_remarks',
        'original_document',
    ];

    protected $cast = [
        'red_instructions_type' => 'array',
        'referred_office' => 'array'
    ];

    public function oard()
    {
        return $this->hasOne(IncomingDocumentOard::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }

    public function finalAction()
    {
        return $this->hasOne(IncomingDocumentFinalAction::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }

    public function rerouted()
    {
        return $this->hasOne(IncomingDocumentRerouted::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }

    public function documentApproval()
    {
        return $this->hasOne(IncomingDocumentDocumentApproval::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }

    public function uploadingOfFinalAction()
    {
        return $this->hasOne(IncomingDocumentUploadingOfFinalAction::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }

    // --- NEW RELATIONSHIP FOR HISTORY ---
    public function finalActionHistory()
    {
        return $this->hasMany(IncomingDocumentFinalActionHistory::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }

    public function uploadingOfFinalActionHistory()
    {
        return $this->hasMany(IncomingDocumentUploadingOfFinalActionHistory::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }

    public function reroutedReceipts()
    {
        return $this->hasMany(IncomingDocumentReroutedReceipt::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }

    public function oardReceipts()
    {
        return $this->hasMany(IncomingDocumentOardReceipt::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }
}
