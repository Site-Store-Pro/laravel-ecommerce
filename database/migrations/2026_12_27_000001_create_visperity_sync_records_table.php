<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('visperity_sync_records')) {
            return;
        }

        Schema::create('visperity_sync_records', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 32); // 'cms' or 'product'
            $table->unsignedBigInteger('entity_id');
            $table->string('external_id', 64)->unique(); // 'cms-{id}' or 'product-{id}'
            $table->string('ai_record_id', 120)->nullable();
            $table->string('title', 255)->nullable();
            $table->string('last_method', 16)->nullable(); // POST or PATCH
            $table->unsignedSmallInteger('last_status')->nullable();
            $table->boolean('last_success')->default(false);
            $table->text('last_error')->nullable();
            $table->timestamp('indexed_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['entity_type', 'entity_id'], 'visperity_sync_entity_unique');
            $table->index('last_synced_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visperity_sync_records');
    }
};
