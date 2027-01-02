<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_pages', function (Blueprint $table) {
            if (!Schema::hasColumn('cms_pages', 'header_image_url')) {
                $table->string('header_image_url', 1000)->nullable()->after('header_image');
            }
            if (!Schema::hasColumn('cms_pages', 'background_image_url')) {
                $table->string('background_image_url', 1000)->nullable()->after('background_image');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cms_pages', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['header_image_url', 'background_image_url'],
                fn (string $c) => Schema::hasColumn('cms_pages', $c)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
