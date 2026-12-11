<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generated_images', function (Blueprint $table) {
            $table->id();

            // Identitas proses ComfyUI
            $table->string('prompt_id')->unique();

            // Informasi generasi
            $table->text('prompt');
            $table->text('negative_prompt')->nullable();
            $table->string('model')->default('Stable Diffusion 1.5');
            $table->string('style')->nullable();

            // Pengaturan gambar
            $table->unsignedInteger('width')->default(512);
            $table->unsignedInteger('height')->default(512);
            $table->unsignedBigInteger('seed')->nullable();

            // File gambar
            $table->string('filename')->nullable();
            $table->string('image_path')->nullable();

            // Status generasi
            $table->enum('status', [
                'processing',
                'completed',
                'failed'
            ])->default('processing');

            // Favorit
            $table->boolean('is_favorite')->default(false);

            $table->timestamps();

            $table->index('status');
            $table->index('is_favorite');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_images');
    }
};
