<?php



use Illuminate\Database\Migrations\Migration;

use Illuminate\Database\Schema\Blueprint;

use Illuminate\Support\Facades\Schema;



class CreateLogsTable extends Migration
{

    public function up()
    {

        Schema::connection('pgsql_third')->create('logs', function (Blueprint $table) {

            $table->id('logs_id');

            $table->unsignedBigInteger('user_id'); // Changed from string to unsignedBigInteger

            $table->string('action');

            $table->string('action_author');

            $table->timestamp('created_at')->useCurrent();

            $table->timestamp('updated_at')->nullable();



            // Add foreign key

            $table->foreign('user_id')

                ->references('user_id')

                ->on('users')

                ->onDelete('cascade');

        });

    }



    public function down()
    {

        Schema::connection('pgsql_third')->dropIfExists('logs');

    }

}