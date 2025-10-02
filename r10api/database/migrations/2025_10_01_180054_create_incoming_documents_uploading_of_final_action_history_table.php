
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIncomingDocumentsUploadingOfFinalActionHistoryTable extends Migration
{
    public function up()
    {
        Schema::create('tbl_incoming_documents_uploading_of_final_action_history', function (Blueprint $table) {
            $table->id('upload_id');
            $table->foreignId('fk_incoming_initial_id')->constrained('tbl_incoming_documents_initial', 'incoming_initial_id');
            $table->string('office_name');
            $table->date('date_released')->nullable();
            $table->jsonb('mode_of_release')->nullable();
            $table->jsonb('final_action_document')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::connection('pgsql_third')->dropIfExists('tbl_incoming_documents_uploading_of_final_action_history');
    }
}


