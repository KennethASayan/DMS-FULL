<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIncomingDocumentsOardTable extends Migration
{
    public function up()
    {
        Schema::connection('pgsql_third')->create('tbl_incoming_documents_oard', function (Blueprint $table) {
            $table->id('incoming_oard_id');

            $table->foreignId('fk_incoming_initial_id')
                  ->references('incoming_initial_id')
                  ->on('tbl_incoming_documents_initial')
                  ->onDelete('cascade');

            $table->date('date_received_by_oard')->nullable();
            $table->time('time_received_by_oard')->nullable();
            $table->jsonb('final_action_office')->nullable();

            $table->text('ard_instructions')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::connection('pgsql_third')->dropIfExists('tbl_incoming_documents_oard');
    }
}
