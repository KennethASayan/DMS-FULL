<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIncomingDocumentsDocumentApprovalTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::connection('pgsql_third')->create('tbl_incoming_documents_document_approval', function (Blueprint $table) {
            $table->id('incoming_approval_id');
            $table->foreignId('fk_incoming_initial_id')
                ->constrained('tbl_incoming_documents_initial', 'incoming_initial_id')
                ->onDelete('cascade');

            // OARD
            $table->date('date_received_by_oard_approval')->nullable();
            $table->time('time_received_by_oard_approval')->nullable();
            $table->date('oard_date_returned_to_action_office_for_revision')->nullable();
            $table->date('date_received_by_oard_after_revision')->nullable();

            // ORED
            $table->date('date_received_by_ored')->nullable();
            $table->time('time_received_by_ored')->nullable();
            $table->date('ored_date_returned_to_action_office_for_revision')->nullable();
            $table->date('date_received_by_ored_after_revision')->nullable();

            // Release
            $table->date('date_released_to_action_office')->nullable();
            $table->time('time_released_to_action_office')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::connection('pgsql_third')->dropIfExists('tbl_incoming_documents_document_approval');
    }
}
