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
        Schema::create('team_manager_assignments', function (Blueprint $table) {
            $table->foreignId('user_id');
            $table->foreignId('team_id');

            $table->primary(['user_id', 'team_id'], 'tma_pk');
            $table->index(['team_id', 'user_id'], 'tma_team_user_idx');

            $table->foreign('user_id', 'tma_user_fk')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreign('team_id', 'tma_team_fk')
                ->references('id')
                ->on('teams')
                ->restrictOnDelete();

            $table->foreign(['user_id', 'team_id'], 'tma_member_fk')
                ->references(['user_id', 'team_id'])
                ->on('team_memberships')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_manager_assignments');
    }
};
