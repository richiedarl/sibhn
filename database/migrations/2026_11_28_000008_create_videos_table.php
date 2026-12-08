<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('google_drive_url', 500);
            $table->string('google_drive_file_id', 120)->index();
            $table->foreignId('thumbnail_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedSmallInteger('intervention_year')->nullable()->index();
            $table->foreignId('programme_id')->nullable()->constrained('programmes')->nullOnDelete();
            $table->foreignId('impact_record_id')->nullable()->constrained('impact_records')->nullOnDelete();
            $table->foreignId('story_id')->nullable()->constrained('stories')->nullOnDelete();
            $table->boolean('show_on_home')->default(false)->index();
            $table->boolean('show_on_impact')->default(false)->index();
            $table->boolean('show_on_programmes_index')->default(false)->index();
            $table->boolean('show_on_programme_detail')->default(false)->index();
            $table->boolean('show_on_stories_index')->default(false)->index();
            $table->boolean('show_on_story_detail')->default(false)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
