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
        Schema::create('images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->text('prompt');
            $table->string('size', 32)->nullable();
            $table->string('quality', 32)->nullable();
            $table->json('reference_images')->nullable();

            $table->string('generation_id')->nullable()->index();
            $table->string('image_url', 2048)->nullable();
            $table->timestamp('image_url_expires_at')->nullable();
            $table->string('status', 32)->default('queued')->index();
            $table->unsignedInteger('usage_input_text_tokens')->default(0);
            $table->unsignedInteger('usage_input_image_tokens')->default(0);
            $table->unsignedInteger('usage_output_tokens')->default(0);
            $table->unsignedInteger('usage_reasoning_tokens')->default(0);
            $table->unsignedInteger('usage_total_tokens')->default(0);
            $table->decimal('rate_input_text_tokens', 12, 6)->default(0);
            $table->decimal('rate_input_image_tokens', 12, 6)->default(0);
            $table->decimal('rate_output_tokens', 12, 6)->default(0);
            $table->decimal('rate_reasoning_tokens', 12, 6)->default(0);
            $table->decimal('rate_total', 12, 6)->default(0);
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};
