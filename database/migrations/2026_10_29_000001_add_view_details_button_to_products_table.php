<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'view_details_active')) {
                    $col = $table->boolean('view_details_active')->default(0);
                    if (Schema::hasColumn('products', 'quick_shop_label')) {
                        $col->after('quick_shop_label');
                    }
                }
                if (!Schema::hasColumn('products', 'view_details_label')) {
                    $table->string('view_details_label', 255)->nullable()->after('view_details_active');
                }
            });
        }

        if (Schema::hasTable('product_translations')) {
            Schema::table('product_translations', function (Blueprint $table) {
                if (!Schema::hasColumn('product_translations', 'view_details_label')) {
                    $col = $table->string('view_details_label', 255)->nullable();
                    if (Schema::hasColumn('product_translations', 'quick_shop_label')) {
                        $col->after('quick_shop_label');
                    }
                }
            });
        }

        // Insert default dynamic site label for catalog.view_details if missing
        if (Schema::hasTable('site_labels')) {
            $exists = DB::table('site_labels')->where('label_key', 'catalog.view_details')->exists();
            if (!$exists) {
                $sectionId = Schema::hasTable('site_label_sections')
                    ? (DB::table('site_label_sections')->where('slug', 'catalog')->value('id') ?? 6)
                    : 6;

                DB::table('site_labels')->insert([
                    'label_key'         => 'catalog.view_details',
                    'section_id'        => $sectionId,
                    'file_name'         => 'shop-catalog.blade.php',
                    'label_description' => 'View Details button label on catalog, featured items, and cross-sell product cards',
                    'label_default'     => 'View Details',
                    'label_custom'      => null,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);

                Cache::forget('site_labels_default');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (Schema::hasColumn('products', 'view_details_label')) {
                    $table->dropColumn('view_details_label');
                }
                if (Schema::hasColumn('products', 'view_details_active')) {
                    $table->dropColumn('view_details_active');
                }
            });
        }

        if (Schema::hasTable('product_translations')) {
            Schema::table('product_translations', function (Blueprint $table) {
                if (Schema::hasColumn('product_translations', 'view_details_label')) {
                    $table->dropColumn('view_details_label');
                }
            });
        }

        if (Schema::hasTable('site_labels')) {
            DB::table('site_labels')->where('label_key', 'catalog.view_details')->delete();
            Cache::forget('site_labels_default');
        }
    }
};
