<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            if (!Schema::hasColumn('product_variants', 'swatch_image_path')) {
                $table->string('swatch_image_path', 500)->nullable()->after('attributes');
            }
            if (!Schema::hasColumn('product_variants', 'swatch_image_url')) {
                $table->string('swatch_image_url', 1000)->nullable()->after('swatch_image_path');
            }
            if (!Schema::hasColumn('product_variants', 'swatch_image_s3')) {
                $table->tinyInteger('swatch_image_s3')->default(0)->after('swatch_image_url');
            }
            if (!Schema::hasColumn('product_variants', 'swatch_image_cdn_url')) {
                $table->string('swatch_image_cdn_url', 500)->nullable()->after('swatch_image_s3');
            }
            if (!Schema::hasColumn('product_variants', 'swatch_image_s3_region')) {
                $table->string('swatch_image_s3_region', 100)->nullable()->after('swatch_image_cdn_url');
            }
            if (!Schema::hasColumn('product_variants', 'swatch_image_s3_bucket_name')) {
                $table->string('swatch_image_s3_bucket_name', 255)->nullable()->after('swatch_image_s3_region');
            }
            if (!Schema::hasColumn('product_variants', 'swatch_image_s3_access_key_id')) {
                $table->string('swatch_image_s3_access_key_id', 255)->nullable()->after('swatch_image_s3_bucket_name');
            }
            if (!Schema::hasColumn('product_variants', 'swatch_image_s3_secret_access_key')) {
                $table->text('swatch_image_s3_secret_access_key')->nullable()->after('swatch_image_s3_access_key_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $cols = [
                'swatch_image_path',
                'swatch_image_url',
                'swatch_image_s3',
                'swatch_image_cdn_url',
                'swatch_image_s3_region',
                'swatch_image_s3_bucket_name',
                'swatch_image_s3_access_key_id',
                'swatch_image_s3_secret_access_key',
            ];
            $existing = array_values(array_filter($cols, fn (string $c) => Schema::hasColumn('product_variants', $c)));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
