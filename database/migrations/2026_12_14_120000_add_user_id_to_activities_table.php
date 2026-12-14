<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives every activity an owner. Activities created before multi-user support all belong
 * to the single existing user, so they are assigned to the oldest user account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        if (DB::table('activities')->exists()) {
            $ownerId = DB::table('users')->orderBy('id')->value('id');

            if ($ownerId === null) {
                throw new RuntimeException('Activities exist but no user does: run UserSeeder before migrating.');
            }

            DB::table('activities')->update(['user_id' => $ownerId]);
        }

        Schema::table('activities', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
