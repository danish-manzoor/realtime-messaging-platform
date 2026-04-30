<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add indexes to chats table
        Schema::table('chats', function (Blueprint $table) {
            $table->index('conversation_id');
            $table->index('sender_id');
            $table->index('receiver_id');
            $table->index(['conversation_id', 'receiver_id']);
            $table->index('read_at');
            $table->index('delivered_at');
        });

        // Add indexes to conversations table
        Schema::table('conversations', function (Blueprint $table) {
            $table->index('sender_id');
            $table->index('receiver_id');
            $table->index(['sender_id', 'receiver_id']);
            $table->index('updated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chats', function (Blueprint $table) {
            $table->dropIndex(['conversation_id']);
            $table->dropIndex(['sender_id']);
            $table->dropIndex(['receiver_id']);
            $table->dropIndex(['conversation_id', 'receiver_id']);
            $table->dropIndex(['read_at']);
            $table->dropIndex(['delivered_at']);
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex(['sender_id']);
            $table->dropIndex(['receiver_id']);
            $table->dropIndex(['sender_id', 'receiver_id']);
            $table->dropIndex(['updated_at']);
        });
    }
};
