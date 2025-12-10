<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Create products and customers first for foreign key constraints
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->unique();
            $table->decimal('price', 10, 2);
            $table->integer('stock');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('version')->default(1)->index();
            // Sync columns
            $table->string('sync_status')->default('pending')->index();
            $table->unsignedBigInteger('online_id')->nullable()->index();
            $table->unsignedBigInteger('local_id')->nullable()->index();
            $table->timestamp('last_sync_at')->nullable()->index();
            $table->json('sync_metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('merge_key')->nullable()->index();
            // Sync columns
            $table->string('sync_status')->default('pending')->index();
            $table->unsignedBigInteger('online_id')->nullable()->index();
            $table->unsignedBigInteger('local_id')->nullable()->index();
            $table->timestamp('last_sync_at')->nullable()->index();
            $table->json('sync_metadata')->nullable();
            $table->timestamps();
        });

        // Now create sales table with correct foreign key types
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->decimal('amount', 10, 2);
            $table->timestamp('sold_at');
            // Sync columns
            $table->string('sync_status')->default('pending')->index();
            $table->unsignedBigInteger('online_id')->nullable()->index();
            $table->unsignedBigInteger('local_id')->nullable()->index();
            $table->timestamp('last_sync_at')->nullable()->index();
            $table->json('sync_metadata')->nullable();
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('set null');
        });

        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('operation');
            $table->string('status');
            $table->text('details')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
            $table->index(['entity_type', 'entity_id', 'status']);
        });

        Schema::create('pending_operations', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('operation');
            $table->json('payload');
            $table->string('status')->default('pending')->index();
            $table->timestamp('queued_at')->nullable();
            $table->timestamps();
            $table->index(['entity_type', 'entity_id', 'status']);
        });

        Schema::create('conflict_resolutions', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('conflict_type');
            $table->json('local_data');
            $table->json('online_data');
            $table->string('resolution')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['entity_type', 'entity_id', 'conflict_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
        Schema::dropIfExists('sync_logs');
        Schema::dropIfExists('pending_operations');
        Schema::dropIfExists('conflict_resolutions');
        Schema::dropIfExists('products');
        Schema::dropIfExists('customers');
    }
};
