<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Invitations used to require the invitee to already have an account
     * (matched by user_id). To support inviting someone who hasn't registered
     * yet, invitations are now matched by email + a unique accept token, with
     * user_id kept only as a nullable "who ultimately accepted" reference.
     */
    public function up(): void
    {
        Schema::table('team_invitations', function (Blueprint $table) {
            $table->string('email')->nullable()->after('user_id');
            $table->string('role')->default('member')->after('email');
            $table->string('token', 64)->nullable()->after('role');
            $table->string('status')->default('pending')->after('token');
        });

        // Backfill email + token for any pre-existing rows (all of which were
        // created against an already-registered user_id under the old flow).
        DB::table('team_invitations')->orderBy('id')->chunkById(100, function ($invitations) {
            foreach ($invitations as $invitation) {
                $email = DB::table('users')->where('id', $invitation->user_id)->value('email');

                DB::table('team_invitations')->where('id', $invitation->id)->update([
                    'email' => $email,
                    'token' => Str::random(40),
                ]);
            }
        });

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
            $table->string('token', 64)->nullable(false)->change();
        });

        // MySQL/InnoDB won't drop an index that's still backing a foreign key.
        // The (team_id, user_id) unique is the ONLY index covering team_id
        // (there's no separate plain index on it), so team_id's own FK depends
        // on it too — the new (team_id, email) unique must exist first so
        // team_id always has a covering index, and user_id's FK must be
        // dropped before its supporting index goes away.
        Schema::table('team_invitations', function (Blueprint $table) {
            $table->unique('token');
            $table->unique(['team_id', 'email']);
        });

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->dropUnique(['team_id', 'user_id']);
        });

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
        });

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('team_invitations', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
        });

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->dropUnique(['team_id', 'email']);
            $table->unique(['team_id', 'user_id']);
            $table->dropColumn(['email', 'role', 'token', 'status']);
        });
    }
};
