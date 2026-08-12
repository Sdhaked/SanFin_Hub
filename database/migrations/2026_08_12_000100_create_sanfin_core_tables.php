<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('type', ['personal', 'business'])->index();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('billing_address')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('invoice_prefix', 20)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('entity_user', function (Blueprint $table) {
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 30)->default('owner');
            $table->timestamps();

            $table->primary(['entity_id', 'user_id']);
            $table->index(['user_id', 'role']);
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('code', 50);
            $table->enum('type', ['income', 'expense']);
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['entity_id', 'code']);
            $table->index(['entity_id', 'type', 'is_active'], 'accounts_entity_type_active_idx');
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->nullable()->index();
            $table->string('email')->nullable()->index();
            $table->text('billing_address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['name', 'is_active'], 'customers_name_active_idx');
        });

        Schema::create('customer_entity', function (Blueprint $table) {
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['customer_id', 'entity_id']);
            $table->index(['entity_id', 'customer_id']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained()->restrictOnDelete();
            $table->foreignId('income_account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('name');
            $table->string('code', 50)->nullable();
            $table->decimal('default_rate', 15, 2);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['entity_id', 'name']);
            $table->unique(['entity_id', 'code']);
            $table->index(['entity_id', 'is_active', 'name'], 'services_entity_active_name_idx');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained()->restrictOnDelete();
            $table->foreignId('income_account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('name');
            $table->string('sku', 80)->nullable()->unique();
            $table->string('category')->nullable()->index();
            $table->decimal('unit_price', 15, 2);
            $table->decimal('cost_price', 15, 2)->nullable();
            $table->string('unit', 30)->default('item');
            $table->decimal('stock_quantity', 15, 3)->default(0);
            $table->decimal('reorder_level', 15, 3)->default(0);
            $table->boolean('track_inventory')->default(true);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['entity_id', 'name']);
            $table->index(['entity_id', 'is_active', 'name'], 'products_entity_active_name_idx');
            $table->index(['entity_id', 'track_inventory', 'stock_quantity'], 'products_inventory_idx');
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('transaction_number', 50)->nullable()->unique();
            $table->enum('type', ['income', 'expense']);
            $table->date('transaction_date');
            $table->text('description')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2);
            $table->string('payment_method', 40)->nullable();
            $table->string('reference_number', 100)->nullable()->index();
            $table->string('status', 30)->default('completed');
            $table->char('currency', 3)->default('EUR');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['entity_id', 'type', 'transaction_date'], 'txn_entity_type_date_idx');
            $table->index(['account_id', 'transaction_date'], 'txn_account_date_idx');
            $table->index(['customer_id', 'transaction_date'], 'txn_customer_date_idx');
            $table->index(['status', 'transaction_date'], 'txn_status_date_idx');
            $table->index(['transaction_date', 'type'], 'txn_date_type_idx');
        });

        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->nullableMorphs('item');
            $table->string('item_name');
            $table->text('description')->nullable();
            $table->decimal('quantity', 15, 3)->default(1);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2);
            $table->timestamps();

            $table->index(['transaction_id', 'item_name'], 'txn_items_txn_name_idx');
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk', 40)->default('local');
            $table->string('path');
            $table->string('kind', 40)->default('proof');
            $table->string('original_name');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['transaction_id', 'kind'], 'attachments_txn_kind_idx');
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('entity_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_number', 50)->unique();
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $table->string('status', 30)->default('draft');
            $table->decimal('subtotal', 15, 2);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2);
            $table->string('email_to')->nullable();
            $table->string('pdf_disk', 40)->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['entity_id', 'invoice_date', 'status'], 'invoices_entity_date_status_idx');
            $table->index(['customer_id', 'invoice_date'], 'invoices_customer_date_idx');
        });

        Schema::create('email_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('email')->index();
            $table->string('otp_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);
            $table->timestamp('consumed_at')->nullable();
            $table->string('requested_ip', 45)->nullable();
            $table->timestamps();

            $table->index(['email', 'expires_at', 'consumed_at'], 'email_otps_lookup_idx');
        });

        Schema::create('export_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('entity_id')->nullable()->constrained()->nullOnDelete();
            $table->string('report_type', 50);
            $table->string('format', 20);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->json('filters')->nullable();
            $table->string('status', 30)->default('pending');
            $table->string('disk', 40)->nullable();
            $table->string('path')->nullable();
            $table->unsignedInteger('record_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['entity_id', 'report_type', 'created_at'], 'exports_entity_report_created_idx');
            $table->index(['user_id', 'status', 'created_at'], 'exports_user_status_created_idx');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('export_logs');
        Schema::dropIfExists('email_otps');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('transaction_items');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('products');
        Schema::dropIfExists('services');
        Schema::dropIfExists('customer_entity');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('entity_user');
        Schema::dropIfExists('entities');
    }
};
