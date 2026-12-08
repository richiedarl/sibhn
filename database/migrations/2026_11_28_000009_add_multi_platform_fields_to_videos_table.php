<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->string('provider', 32)->default('google_drive')->after('description')->index();
            $table->string('video_url', 500)->nullable()->after('provider');
            $table->string('external_video_id', 120)->nullable()->after('video_url')->index();
            $table->string('google_drive_url', 500)->nullable()->change();
            $table->string('google_drive_file_id', 120)->nullable()->change();
        });

        DB::table('videos')
            ->whereNull('video_url')
            ->update([
                'provider' => 'google_drive',
                'video_url' => DB::raw('google_drive_url'),
                'external_video_id' => DB::raw('google_drive_file_id'),
            ]);
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['provider', 'video_url', 'external_video_id']);
        });
    }
};
