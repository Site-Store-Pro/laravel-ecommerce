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
        if (Schema::hasTable('cms_pages') && Schema::hasColumn('cms_pages', 'custom_css')) {
            Schema::table('cms_pages', function (Blueprint $table) {
                $table->longText('custom_css')->nullable()->change();
            });
        }

        if (Schema::hasTable('cms_page_revisions') && Schema::hasColumn('cms_page_revisions', 'custom_css')) {
            Schema::table('cms_page_revisions', function (Blueprint $table) {
                $table->longText('custom_css')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('cms_pages') && Schema::hasColumn('cms_pages', 'custom_css')) {
            Schema::table('cms_pages', function (Blueprint $table) {
                $table->text('custom_css')->nullable()->change();
            });
        }

        if (Schema::hasTable('cms_page_revisions') && Schema::hasColumn('cms_page_revisions', 'custom_css')) {
            Schema::table('cms_page_revisions', function (Blueprint $table) {
                $table->text('custom_css')->nullable()->change();
            });
        }
    }
};
