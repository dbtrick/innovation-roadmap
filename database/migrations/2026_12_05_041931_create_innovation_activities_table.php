<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('innovation_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('innovation_id');
            $table->foreignId('actor_user_id');
            $table->string('event_type', 64);
            $table->timestamp('occurred_at')->useCurrent();
            $table->json('details')->nullable();

            $table->index(['innovation_id', 'occurred_at', 'id'], 'ia_innovation_time_id_idx');
            $table->index(['actor_user_id', 'occurred_at'], 'ia_actor_time_idx');

            $table->foreign('innovation_id', 'ia_innovation_fk')
                ->references('id')
                ->on('innovations')
                ->restrictOnDelete();

            $table->foreign('actor_user_id', 'ia_actor_fk')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('innovation_activities');
    }
};
