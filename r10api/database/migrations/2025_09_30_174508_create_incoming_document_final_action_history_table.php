<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIncomingDocumentFinalActionHistoryTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection('pgsql_third')->create('tbl_incoming_document_final_action_history', function (Blueprint $table) {
            $table->id('final_action_history_id');

            // Link back to the main document
            $table->unsignedBigInteger('fk_incoming_initial_id');
            $table->foreign('fk_incoming_initial_id')
                  ->references('incoming_initial_id')
                  ->on('tbl_incoming_documents_initial')
                  ->onDelete('cascade');


            $table->string('office_name')->nullable()->after('fk_incoming_initial_id');
            $table->date('date_received_by_final_action_office')->nullable();
            $table->time('time_received_by_final_action_office')->nullable();
            $table->boolean('no_compliance')->default(false);
            $table->text('instructions_for_final_action')->nullable();
            $table->string('document_type', 50)->nullable();

            $table->timestamps();
            $table->index('office_name');

            // Indexes
            $table->index(['fk_incoming_initial_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('pgsql_third')->dropIfExists('tbl_incoming_document_final_action_history');
    }
}
