<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('user')->after('email');
            $table->string('status', 20)->default('active')->after('role');
            $table->string('locale', 10)->default('pt-BR')->after('status');
            $table->string('theme', 10)->default('light')->after('locale');
            $table->unsignedBigInteger('courtesy_storage_bytes')->default(0)->after('theme');
            $table->unsignedBigInteger('lifetime_storage_bytes')->default(0)->after('courtesy_storage_bytes');
            $table->timestamp('suspended_at')->nullable()->after('lifetime_storage_bytes');
            $table->text('suspended_reason')->nullable()->after('suspended_at');

            $table->index(['role', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'status']);
            $table->dropColumn([
                'role',
                'status',
                'locale',
                'theme',
                'courtesy_storage_bytes',
                'lifetime_storage_bytes',
                'suspended_at',
                'suspended_reason',
            ]);
        });
    }
};
