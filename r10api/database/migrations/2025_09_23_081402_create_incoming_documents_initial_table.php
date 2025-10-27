<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIncomingDocumentsInitialTable extends Migration
{
    public function up()
    {
        Schema::connection('pgsql_third')->create('tbl_incoming_documents_initial', function (Blueprint $table) {
            $table->id('incoming_initial_id');
            $table->string('document_no')->unique();
            $table->string('receiving_office');
            $table->date('date_received')->nullable();
            $table->time('time_received')->nullable();
            $table->date('document_deadline')->nullable();
            $table->string('arta_deadline')->nullable();
            $table->string('document_classification')->nullable();
            $table->text('subject');
            $table->text('name_of_sender_and_address_or_office');
            $table->date('date_received_by_ored_or_hea')->nullable();
            $table->time('time_received_by_ored_or_hea')->nullable();
            $table->text('remarks_from_ored_or_hea')->nullable();
            $table->jsonb('referred_office')->nullable();
            $table->date('date_released_to_bureaus')->nullable();
            $table->time('time_released_to_bureaus')->nullable();
            $table->jsonb('red_instructions_type')->nullable();
            $table->text('red_instructions_remarks')->nullable();
            $table->text('original_document')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::connection('pgsql_third')->dropIfExists('tbl_incoming_documents_initial');
    }
}
