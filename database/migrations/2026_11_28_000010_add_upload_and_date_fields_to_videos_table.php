<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->string('uploaded_video_disk', 32)->nullable()->after('google_drive_file_id');
            $table->string('uploaded_video_path', 500)->nullable()->after('uploaded_video_disk');
            $table->string('uploaded_original_filename', 255)->nullable()->after('uploaded_video_path');
            $table->string('uploaded_mime_type', 120)->nullable()->after('uploaded_original_filename');
            $table->unsignedBigInteger('uploaded_file_size')->nullable()->after('uploaded_mime_type');
            $table->date('intervention_date')->nullable()->after('intervention_year')->index();
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn([
                'uploaded_video_disk',
                'uploaded_video_path',
                'uploaded_original_filename',
                'uploaded_mime_type',
                'uploaded_file_size',
                'intervention_date',
            ]);
        });
    }
};
