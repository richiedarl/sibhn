<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impact_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->nullable()->constrained('programmes')->nullOnDelete();
            $table->foreignId('story_id')->nullable()->constrained('stories')->nullOnDelete();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('record_type', 32)->default('timeline')->index();
            $table->string('title');
            $table->unsignedSmallInteger('year')->nullable()->index();
            $table->string('location')->nullable();
            $table->string('lga_community')->nullable();
            $table->text('description');
            $table->json('highlights')->nullable();
            $table->string('beneficiary_figure')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impact_records');
    }
};
