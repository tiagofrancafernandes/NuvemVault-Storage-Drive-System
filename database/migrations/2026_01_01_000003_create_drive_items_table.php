<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    public function up(): void
    {
        Schema::create('drive_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('drive_items')->nullOnDelete();
            $table->string('type', 20); // folder, file, symlink
            $table->foreignId('target_item_id')->nullable()->constrained('drive_items')->nullOnDelete();
            $table->string('name');
            $table->string('mime_type')->nullable();
            $table->string('extension', 30)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('storage_disk', 40)->nullable();
            $table->string('storage_path')->nullable();
            $table->string('sha256_hash', 64)->nullable();
            $table->string('icon', 80)->nullable();
            $table->string('color', 30)->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('pinned_at')->nullable();
            $table->string('virus_status', 20)->default('pending');
            $table->timestamp('virus_scanned_at')->nullable();
            $table->boolean('is_quarantined')->default(false);
            $table->foreignId('trashed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_id', 'parent_id', 'deleted_at']);
            $table->index(['owner_id', 'is_pinned', 'deleted_at']);
            $table->index('target_item_id');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_items');
    }
};
