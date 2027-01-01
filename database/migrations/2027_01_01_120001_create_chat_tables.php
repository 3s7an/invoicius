<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Changes confirmed in the chat. The unique pair makes sure that none of them runs twice.
        Schema::create('chat_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('conversation_id', 36);
            $table->string('tool_call_id', 191);
            $table->string('tool', 100);
            $table->string('status', 20);
            $table->timestamps();

            $table->unique(['conversation_id', 'tool_call_id']);
        });

        // Kept apart from the conversations, so deleting those does not give the trial credit back.
        Schema::create('chat_usage', function (Blueprint $table): void {
            $table->id();
            // Empty after the account is deleted; the cost still counts towards the limit of the whole app.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('model', 100);
            $table->unsignedInteger('input_tokens');
            $table->unsignedInteger('cached_tokens');
            $table->unsignedInteger('output_tokens');
            // In millionths of a dollar.
            $table->unsignedBigInteger('cost_micros');
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_usage');
        Schema::dropIfExists('chat_actions');
    }
};
