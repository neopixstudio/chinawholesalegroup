<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop any half-created tables if a previous run failed on MySQL
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('warehouse_stocks');
        Schema::dropIfExists('warehouses');

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('manager')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('warehouse_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->unsignedInteger('reorder_level')->default(0);
            $table->string('bin_location')->nullable();
            $table->timestamps();
            $table->index(['warehouse_id', 'product_id', 'product_variant_id'], 'wh_stocks_wh_prod_var_idx');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // opening, purchase, sale, cancellation, adjustment, transfer_out, transfer_in
            $table->integer('quantity'); // positive in, negative out
            $table->integer('balance_after');
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->nullableMorphs('reference');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('country')->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('status')->default('draft'); // draft, ordered, received, cancelled
            $table->date('order_date');
            $table->date('expected_date')->nullable();
            $table->date('received_date')->nullable();
            $table->json('items'); // [{item, quantity, unit_cost}]
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('reason'); // damaged, lost, expired, found, count_correction, other
            $table->date('date');
            $table->json('items'); // [{item, quantity}] quantity may be negative
            $table->decimal('value', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('from_warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('to_warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->string('status')->default('draft'); // draft, in_transit, received, cancelled
            $table->json('items'); // [{item, quantity}]
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        if (! Schema::hasColumn('products', 'cost_price')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('cost_price', 12, 2)->default(0)->after('original_price');
            });
        }
        if (! Schema::hasColumn('product_variants', 'cost_price')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->decimal('cost_price', 12, 2)->nullable()->after('original_price');
            });
        }
        if (! Schema::hasColumn('order_items', 'unit_cost')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->decimal('unit_cost', 12, 2)->default(0)->after('unit_price');
            });
        }

        // Existing stock moves into a default warehouse as opening balances.
        $now = now();
        $warehouseId = DB::table('warehouses')->insertGetId([
            'name' => 'Main Warehouse', 'code' => 'MAIN', 'is_default' => true, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $withVariants = DB::table('product_variants')->distinct()->pluck('product_id')->all();
        $rows = [];
        foreach (DB::table('products')->whereNotIn('id', $withVariants)->get(['id', 'stock']) as $product) {
            $rows[] = [$product->id, null, (int) $product->stock];
        }
        foreach (DB::table('product_variants')->get(['id', 'product_id', 'stock']) as $variant) {
            $rows[] = [$variant->product_id, $variant->id, (int) $variant->stock];
        }
        foreach ($rows as [$productId, $variantId, $quantity]) {
            DB::table('warehouse_stocks')->insert([
                'warehouse_id' => $warehouseId, 'product_id' => $productId, 'product_variant_id' => $variantId,
                'quantity' => $quantity, 'created_at' => $now, 'updated_at' => $now,
            ]);
            if ($quantity !== 0) {
                DB::table('stock_movements')->insert([
                    'warehouse_id' => $warehouseId, 'product_id' => $productId, 'product_variant_id' => $variantId, 'type' => 'opening',
                    'quantity' => $quantity, 'balance_after' => $quantity, 'note' => 'Opening balance', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('unit_cost'));
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn('cost_price'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('cost_price'));
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('warehouse_stocks');
        Schema::dropIfExists('warehouses');
    }
};
