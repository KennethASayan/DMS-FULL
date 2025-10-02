<?php

namespace App\DMS;

use Illuminate\Database\Eloquent\Model;
use App\DMS\IncomingDocumentInitial;

class IncomingDocumentRerouted extends Model
{
    protected $table = 'tbl_incoming_documents_rerouted';
    protected $primaryKey = 'incoming_rerouted_id';
    public $timestamps = true;

    protected $fillable = [
        'fk_incoming_initial_id',
        'date_rerouted',
        'time_rerouted',
        'office_rerouted',
        'date_received_by_rerouted_office',
        'time_received_by_rerouted_office',
    ];

    // Cast only jsonb/array fields
    protected $casts = [
        'office_rerouted' => 'array',
    ];

    public function incomingInitial()
    {
        return $this->belongsTo(IncomingDocumentInitial::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }
}
