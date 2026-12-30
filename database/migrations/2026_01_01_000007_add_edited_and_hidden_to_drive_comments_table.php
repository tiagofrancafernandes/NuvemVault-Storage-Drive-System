<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    public function up(): void
    {
        Schema::table('drive_comments', function (Blueprint $table): void {
            $table->timestamp('edited_at')->nullable()->after('body');
            $table->boolean('is_hidden')->default(false)->after('edited_at');
            $table->foreignId('hidden_by_id')->nullable()->after('is_hidden')->constrained('users')->nullOnDelete();
            $table->timestamp('hidden_at')->nullable()->after('hidden_by_id');

            $table->index(['drive_item_id', 'is_hidden']);
        });
    }

    public function down(): void
    {
        Schema::table('drive_comments', function (Blueprint $table): void {
            $table->dropIndex(['drive_item_id', 'is_hidden']);
            $table->dropConstrainedForeignId('hidden_by_id');
            $table->dropColumn(['edited_at', 'is_hidden', 'hidden_at']);
        });
    }
};
