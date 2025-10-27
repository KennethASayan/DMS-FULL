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
    ];

    protected $casts = [
        'office_rerouted' => 'array',
    ];

    public function incomingInitial()
    {
        return $this->belongsTo(IncomingDocumentInitial::class, 'fk_incoming_initial_id', 'incoming_initial_id');
    }
}
