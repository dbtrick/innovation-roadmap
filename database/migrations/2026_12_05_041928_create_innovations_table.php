<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('innovations', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->foreignId('owning_team_id');
            $table->foreignId('created_by_user_id');
            $table->foreignId('responsible_user_id')->nullable();
            $table->string('type', 64);
            $table->string('status', 32)->default('Planned');
            $table->string('priority', 50)->nullable();
            $table->date('start_date')->nullable();
            $table->date('anticipated_release_date')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('archived_by_user_id')->nullable();
            $table->timestamps();

            $table->index(['owning_team_id', 'status', 'archived_at'], 'inn_team_status_archive_idx');
            $table->index('created_by_user_id', 'inn_creator_idx');
            $table->index(['responsible_user_id', 'owning_team_id'], 'inn_resp_team_idx');
            $table->index('start_date', 'inn_start_date_idx');
            $table->index('anticipated_release_date', 'inn_release_date_idx');
            $table->index('archived_by_user_id', 'inn_archived_by_idx');

            $table->foreign('owning_team_id', 'inv_team_fk')
                ->references('id')
                ->on('teams')
                ->restrictOnDelete();

            $table->foreign('created_by_user_id', 'inv_creator_fk')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreign(['responsible_user_id', 'owning_team_id'], 'inv_resp_member_fk')
                ->references(['user_id', 'team_id'])
                ->on('team_memberships')
                ->restrictOnDelete();

            $table->foreign('archived_by_user_id', 'inv_archiver_fk')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });

        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                'ALTER TABLE `innovations` ADD CONSTRAINT `inv_date_order_ck` CHECK '
                .'(`start_date` IS NULL OR `anticipated_release_date` IS NULL OR `start_date` <= `anticipated_release_date`)'
            );

            DB::statement(
                'ALTER TABLE `innovations` ADD CONSTRAINT `inv_archive_pair_ck` CHECK '
                .'((`archived_at` IS NULL AND `archived_by_user_id` IS NULL) OR '
                .'(`archived_at` IS NOT NULL AND `archived_by_user_id` IS NOT NULL))'
            );

            return;
        }

        if ($driver === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER innovations_check_insert
                BEFORE INSERT ON innovations
                FOR EACH ROW
                WHEN (
                    (NEW.start_date IS NOT NULL AND NEW.anticipated_release_date IS NOT NULL AND NEW.start_date > NEW.anticipated_release_date)
                    OR ((NEW.archived_at IS NULL) != (NEW.archived_by_user_id IS NULL))
                )
                BEGIN
                    SELECT RAISE(ABORT, 'Innovation date or archive metadata constraint failed');
                END;
                SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER innovations_check_update
                BEFORE UPDATE OF start_date, anticipated_release_date, archived_at, archived_by_user_id ON innovations
                FOR EACH ROW
                WHEN (
                    (NEW.start_date IS NOT NULL AND NEW.anticipated_release_date IS NOT NULL AND NEW.start_date > NEW.anticipated_release_date)
                    OR ((NEW.archived_at IS NULL) != (NEW.archived_by_user_id IS NULL))
                )
                BEGIN
                    SELECT RAISE(ABORT, 'Innovation date or archive metadata constraint failed');
                END;
                SQL);

            return;
        }

        throw new RuntimeException("The innovations migration does not support the {$driver} database driver.");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS innovations_check_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS innovations_check_update');
        }

        Schema::dropIfExists('innovations');
    }
};
