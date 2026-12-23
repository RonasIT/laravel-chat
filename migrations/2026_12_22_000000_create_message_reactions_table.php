<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $usersTableName = app(config('chat.classes.user.model'))->getTable();

        Schema::create('message_reactions', function (Blueprint $table) use ($usersTableName) {
            $table->id();
            $table
                ->foreignId('message_id')
                ->references('id')
                ->on('messages')
                ->cascadeOnDelete();
            $table
                ->foreignId('member_id')
                ->references('id')
                ->on($usersTableName)
                ->cascadeOnDelete();
            $table->string('emoji');
            $table->unique(['message_id', 'member_id']);
            $table->index('member_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_reactions');
    }
};
