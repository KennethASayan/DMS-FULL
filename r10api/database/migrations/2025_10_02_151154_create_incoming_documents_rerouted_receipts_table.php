<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIncomingDocumentsReroutedReceiptsTable extends Migration
{
    public function up()
    {
        Schema::create('tbl_incoming_documents_rerouted_receipts', function (Blueprint $table) {
            $table->id('receipt_id');
            $table->unsignedBigInteger('fk_incoming_initial_id');
            $table->string('office_name');
            $table->date('date_received')->nullable();
            $table->time('time_received')->nullable();
            $table->timestamps();

            // Add foreign key constraint
            $table->foreign('fk_incoming_initial_id')
                  ->references('incoming_initial_id')
                  ->on('tbl_incoming_documents_initial')
                  ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::connection('pgsql_third')->dropIfExists('tbl_incoming_documents_rerouted_receipts');
    }
}
