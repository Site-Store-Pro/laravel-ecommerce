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
        if (Schema::hasTable('cms_modals') && !Schema::hasColumn('cms_modals', 'show_title')) {
            Schema::table('cms_modals', function (Blueprint $table) {
                $table->boolean('show_title')->default(false)->after('title');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('cms_modals') && Schema::hasColumn('cms_modals', 'show_title')) {
            Schema::table('cms_modals', function (Blueprint $table) {
                $table->dropColumn('show_title');
            });
        }
    }
};
