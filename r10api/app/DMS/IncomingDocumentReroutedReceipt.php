<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;

class IncomingDocumentReroutedReceipt extends Model
{
    protected $table = 'tbl_incoming_documents_rerouted_receipts';
    protected $primaryKey = 'receipt_id';

    protected $fillable = [
        'fk_incoming_initial_id',
        'office_name',
        'date_received',
        'time_received'
    ];

    public function document()
    {
        return $this->belongsTo(IncomingDocumentInitial::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }
}
