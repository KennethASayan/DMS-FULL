<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIncomingDocumentsUploadingOfFinalActionTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::connection('pgsql_third')->create('tbl_incoming_documents_uploading_of_final_action', function (Blueprint $table) {
            $table->id('incoming_ufa_id');
            $table->foreignId('fk_incoming_initial_id')
                  ->constrained('tbl_incoming_documents_initial', 'incoming_initial_id')
                  ->onDelete('cascade');

            $table->date('date_released')->nullable();
            $table->jsonb('mode_of_release')->nullable();
            $table->jsonb('final_action_document')->nullable();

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
        Schema::connection('pgsql_third')->dropIfExists('tbl_incoming_documents_uploading_of_final_action');
    }
}
