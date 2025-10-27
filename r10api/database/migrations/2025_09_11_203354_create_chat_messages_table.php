<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateChatMessagesTable extends Migration
{
    public function up()
    {
       Schema::connection('pgsql_third')->create('chat_messages', function (Blueprint $table) {
    $table->bigIncrements('id');
    $table->bigInteger('sender_id')->unsigned();
    $table->bigInteger('receiver_id')->unsigned();
    $table->text('message');
    $table->boolean('is_read')->default(false);
    $table->timestamps();

    $table->foreign('sender_id')
          ->references('user_id')
          ->on('users')
          ->onDelete('cascade');
    $table->foreign('receiver_id')
          ->references('user_id')
          ->on('users')
          ->onDelete('cascade');
});
    }

    public function down()
    {
        Schema::connection('pgsql_third')->dropIfExists('chat_messages');
    }
}