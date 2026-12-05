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
        Schema::create('team_memberships', function (Blueprint $table) {
            $table->foreignId('user_id');
            $table->foreignId('team_id');

            $table->primary(['user_id', 'team_id'], 'tm_pk');
            $table->index(['team_id', 'user_id'], 'tm_team_user_idx');

            $table->foreign('user_id', 'tm_user_fk')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreign('team_id', 'tm_team_fk')
                ->references('id')
                ->on('teams')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_memberships');
    }
};
