<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIncomingDocumentsReroutedTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::connection('pgsql_third')->create('tbl_incoming_documents_rerouted', function (Blueprint $table) {
            $table->id('incoming_rerouted_id');
            $table->foreignId('fk_incoming_initial_id')
                  ->constrained('tbl_incoming_documents_initial', 'incoming_initial_id')
                  ->onDelete('cascade');

            $table->date('date_rerouted')->nullable();
            $table->time('time_rerouted')->nullable();
            $table->jsonb('office_rerouted')->nullable();
            $table->date('date_received_by_rerouted_office')->nullable();
            $table->time('time_received_by_rerouted_office')->nullable();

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
        Schema::connection('pgsql_third')->dropIfExists('tbl_incoming_documents_rerouted');
    }
}
