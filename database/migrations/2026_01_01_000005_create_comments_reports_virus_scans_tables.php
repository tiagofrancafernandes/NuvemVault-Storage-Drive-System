<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    public function up(): void
    {
        Schema::create('drive_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_item_id')->constrained('drive_items')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_name')->nullable();
            $table->string('guest_email')->nullable();
            $table->text('body');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['drive_item_id', 'created_at']);
        });

        Schema::create('abuse_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_item_id')->nullable()->constrained('drive_items')->nullOnDelete();
            $table->string('share_token', 64)->nullable();
            $table->foreignId('reporter_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reporter_name');
            $table->string('reporter_email');
            $table->string('category', 30); // copyright, pornography, violence, crime, malware, other
            $table->text('description');
            $table->string('evidence_url')->nullable();
            $table->string('status', 20)->default('open'); // open, reviewing, resolved, dismissed
            $table->foreignId('resolved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'category']);
        });

        Schema::create('virus_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_item_id')->constrained('drive_items')->cascadeOnDelete();
            $table->foreignId('requested_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('scope', 20)->default('file'); // file, folder
            $table->string('engine', 30)->default('clamscan');
            $table->string('status', 20)->default('queued'); // queued, running, clean, infected, failed
            $table->unsignedInteger('files_scanned')->default(0);
            $table->unsignedInteger('threats_found')->default(0);
            $table->string('signature')->nullable();
            $table->longText('raw_output')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['drive_item_id', 'created_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('virus_scans');
        Schema::dropIfExists('abuse_reports');
        Schema::dropIfExists('drive_comments');
    }
};
