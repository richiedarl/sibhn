<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_folders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->unsignedSmallInteger('year')->nullable()->index();
            $table->string('source_type', 30)->default('google_drive')->index();
            $table->string('google_drive_folder_url', 600)->nullable();
            $table->string('google_drive_folder_id', 120)->nullable()->index();
            $table->foreignId('programme_id')->nullable()->constrained('programmes')->nullOnDelete();
            $table->foreignId('story_id')->nullable()->constrained('stories')->nullOnDelete();
            $table->string('cover_image_path', 500)->nullable();
            $table->boolean('show_on_home')->default(false)->index();
            $table->boolean('show_on_impact')->default(true)->index();
            $table->boolean('show_on_programmes')->default(false)->index();
            $table->boolean('show_on_stories')->default(true)->index();
            $table->boolean('is_published')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_sync_status', 255)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_folder_id')->constrained('gallery_folders')->cascadeOnDelete();
            $table->string('title');
            $table->string('original_filename')->nullable();
            $table->text('caption')->nullable();
            $table->string('media_type', 20)->default('image')->index(); // image | video
            $table->string('source_type', 30)->default('google_drive')->index(); // local | google_drive | upload
            $table->string('local_path', 500)->nullable();
            $table->string('local_thumb_path', 500)->nullable();
            $table->string('drive_file_id', 120)->nullable()->index();
            $table->string('external_url', 600)->nullable();
            $table->string('thumb_url', 600)->nullable();
            $table->string('zoom_url', 600)->nullable();
            $table->string('embed_url', 600)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->boolean('is_visible')->default(true)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();

            $table->index(['gallery_folder_id', 'is_visible', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_items');
        Schema::dropIfExists('gallery_folders');
    }
};
