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
        Schema::create('uploads', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 36)->unique();
            $table->string('original_filename');
            $table->string('mime_type');
            $table->unsignedBigInteger('total_size');
            $table->unsignedInteger('chunk_size')->default(1048576); // 1MB default
            $table->unsignedInteger('total_chunks');
            $table->text('uploaded_chunks')->nullable(); // JSON array of uploaded chunk numbers
            $table->string('checksum')->nullable(); // SHA-256 hash
            $table->string('status')->default('pending'); // pending, uploading, completed, failed
            $table->string('storage_path')->nullable();
            $table->timestamps();
            
            // Indexes
            $table->index('uuid');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uploads');
    }
};
