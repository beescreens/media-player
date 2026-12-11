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
        Schema::create('slideshows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('visibility', ['private', 'link', 'public'])->default('private');
            $table->unsignedSmallInteger('image_duration');
            $table->unsignedSmallInteger('video_duration')->nullable();
            $table->enum('transition', ['fade', 'slide', 'none'])->default('fade');
            $table->boolean('shuffle')->default(false);
            $table->timestamps();
        });

        Schema::create('slides', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('slideshow_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['image', 'video']);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedInteger('size');
            $table->unsignedInteger('position');
            $table->enum('duration_mode', ['default', 'custom', 'full'])->default('default');
            $table->unsignedSmallInteger('duration')->nullable();
            $table->timestamps();

            $table->index(['slideshow_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('slides');
        Schema::dropIfExists('slideshows');
    }
};
