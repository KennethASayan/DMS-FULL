<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIncomingDocumentsOardReceiptsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tbl_incoming_documents_oard_receipts', function (Blueprint $table) {
            $table->id('oard_receipt_id');
            $table->foreignId('fk_incoming_initial_id')->constrained('tbl_incoming_documents_initial', 'incoming_initial_id');
            $table->string('office_name')->nullable();
            $table->date('date_received_by_oard')->nullable();
            $table->time('time_received_by_oard')->nullable();
            $table->timestamps();

            // Add unique constraint to prevent duplicate entries
            $table->unique(['fk_incoming_initial_id', 'office_name'], 'unique_oard_receipt_per_office');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::connection('pgsql_third')->dropIfExists('incoming_documents_oard_receipts');
    }
}
