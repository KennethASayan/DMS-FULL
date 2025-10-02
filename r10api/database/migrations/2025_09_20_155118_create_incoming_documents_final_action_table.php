<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIncomingDocumentsFinalActionTable extends Migration
{
    public function up()
    {
        Schema::connection('pgsql_third')->create('tbl_incoming_documents_final_action', function (Blueprint $table) {
            $table->id('incoming_fa_id');

            $table->foreignId('fk_incoming_initial_id')
                  ->references('incoming_initial_id')
                  ->on('tbl_incoming_documents_initial')
                  ->onDelete('cascade');

            $table->date('date_received_by_final_action_office')->nullable();
            $table->time('time_received_by_final_action_office')->nullable();

            $table->boolean('no_compliance')->default(false);
            $table->text('instructions_for_final_action')->nullable();
            $table->string('document_type')->nullable();

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::connection('pgsql_third')->dropIfExists('tbl_incoming_documents_final_action');
    }
}
