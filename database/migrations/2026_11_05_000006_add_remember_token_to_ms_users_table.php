<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('ms_users') || Schema::hasColumn('ms_users', 'remember_token')) {
            return;
        }

        Schema::table('ms_users', function (Blueprint $table) {
            $table->rememberToken();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('ms_users') && Schema::hasColumn('ms_users', 'remember_token')) {
            Schema::table('ms_users', function (Blueprint $table) {
                $table->dropColumn('remember_token');
            });
        }
    }
};
