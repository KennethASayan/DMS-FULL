<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;

class IncomingDocumentOardReceipt extends Model
{
    protected $table = 'tbl_incoming_documents_oard_receipts';
    protected $primaryKey = 'oard_receipt_id';

    protected $fillable = [
        'fk_incoming_initial_id',
        'office_name',
        'date_received_by_oard',
        'time_received_by_oard'
    ];

    public function document()
    {
        return $this->belongsTo(IncomingDocumentInitial::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }
}
