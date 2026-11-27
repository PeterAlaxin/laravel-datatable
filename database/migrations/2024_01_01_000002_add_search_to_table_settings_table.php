<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('table_settings') || Schema::hasColumn('table_settings', 'search')) {
            return;
        }

        Schema::table('table_settings', function (Blueprint $table) {
            $table->string('search', 255)->nullable()->after('filters');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('table_settings') && Schema::hasColumn('table_settings', 'search')) {
            Schema::table('table_settings', function (Blueprint $table) {
                $table->dropColumn('search');
            });
        }
    }
};
