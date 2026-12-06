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
        if (Schema::hasTable('cms_modals')) {
            Schema::table('cms_modals', function (Blueprint $table) {
                if (!Schema::hasColumn('cms_modals', 'auto_close')) {
                    $table->boolean('auto_close')->default(false)->after('open_delay');
                }
                if (!Schema::hasColumn('cms_modals', 'auto_close_seconds')) {
                    $table->unsignedInteger('auto_close_seconds')->default(0)->after('auto_close');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('cms_modals')) {
            Schema::table('cms_modals', function (Blueprint $table) {
                if (Schema::hasColumn('cms_modals', 'auto_close_seconds')) {
                    $table->dropColumn('auto_close_seconds');
                }
                if (Schema::hasColumn('cms_modals', 'auto_close')) {
                    $table->dropColumn('auto_close');
                }
            });
        }
    }
};
