<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('member'); // member, maintainer
            $table->foreignId('added_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['team_id', 'user_id']);
        });

        Schema::create('drive_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_item_id')->constrained('drive_items')->cascadeOnDelete();
            $table->string('share_type', 20); // user, team, public_link
            $table->foreignId('grantee_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('grantee_email')->nullable();
            $table->foreignId('team_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('permission', 20)->default('viewer'); // viewer, commenter, editor
            $table->string('token', 64)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->string('password_hash')->nullable();
            $table->foreignId('created_by_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['drive_item_id', 'share_type', 'revoked_at']);
            $table->index(['grantee_user_id', 'revoked_at']);
            $table->index(['grantee_email', 'revoked_at']);
            $table->index(['team_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_shares');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
    }
};
