<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('address', 200)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('bought_on')->index();
            $table->string('bill_no', 60)->nullable();
            // Transport, labour and the like. Shared out over the cost price of the goods.
            $table->unsignedInteger('other_cost')->default(0);
            $table->unsignedInteger('total');
            $table->string('note', 500)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            // Copies, so an old purchase stays readable when the product changes.
            $table->string('product_name', 200);
            $table->string('variant_label', 80);
            $table->unsignedInteger('qty');
            $table->unsignedInteger('total');
            // What the purchase did to the size, so cancelling can undo it.
            $table->boolean('was_counted');
            $table->unsignedInteger('cost_before')->nullable();
            $table->unsignedInteger('cost_after');
        });

        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('paid_on')->index();
            $table->unsignedInteger('amount');
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });

        // Every change of the money of an order, with its day. A correction is a negative line.
        Schema::create('order_money', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20);
            $table->integer('amount');
            $table->date('happened_on')->index();
            $table->timestamp('created_at')->useCurrent();
        });

        // Money that belongs to no order, purchase or expense.
        Schema::create('money_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20);
            $table->unsignedInteger('amount');
            $table->date('happened_on')->index();
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });

        // The history, and with it the losses in the profit report, outlives a deleted product.
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['variant_id']);
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('variant_id')->nullable()->change();
            $table->foreign('variant_id')->references('id')->on('product_variants')->nullOnDelete();
            $table->foreignId('purchase_id')->nullable()->after('order_id')->constrained()->nullOnDelete();
            $table->unsignedInteger('loss')->default(0)->after('change');
            $table->string('note', 200)->nullable()->after('reason');
        });

        $this->copyOldMoney();
        $this->allowPurchases();

        // Goods for sale now have their own page. Written down twice, they would lower the profit twice.
        if (DB::table('expenses')->where('category', 'Purchase')->doesntExist()) {
            DB::table('expense_types')->where('name', 'Purchase')->delete();
        }
    }

    public function down(): void
    {
        DB::table('stock_movements')->whereNull('variant_id')->delete();
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['purchase_id']);
            $table->dropForeign(['variant_id']);
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn(['purchase_id', 'loss', 'note']);
            $table->unsignedBigInteger('variant_id')->nullable(false)->change();
            $table->foreign('variant_id')->references('id')->on('product_variants')->cascadeOnDelete();
        });
        foreach (['money_entries', 'order_money', 'supplier_payments', 'purchase_items', 'purchases', 'suppliers'] as $table) {
            Schema::dropIfExists($table);
        }
        foreach (DB::table('roles')->get() as $role) {
            $permissions = array_values(array_diff(json_decode($role->permissions, true), ['purchases.manage']));
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions)]);
        }
    }

    /** Orders from before this change have no day for their money, so the day of delivery or of the order is used. */
    private function copyOldMoney(): void
    {
        // "Paid" with nothing received was possible, and means the whole amount.
        DB::table('orders')->where('payment_status', 'paid')->where('paid_amount', 0)->update(['paid_amount' => DB::raw('total')]);

        foreach (['order' => 'paid_amount', 'refund' => 'refund_amount', 'courier' => 'courier_cost'] as $kind => $column) {
            DB::table('orders')->where($column, '>', 0)->orderBy('id')->each(function (object $order) use ($kind, $column) {
                DB::table('order_money')->insert([
                    'order_id' => $order->id,
                    'kind' => $kind,
                    'amount' => $order->{$column},
                    'happened_on' => substr($order->delivered_at ?? $order->created_at, 0, 10),
                ]);
            });
        }
    }

    /** Whoever keeps the books may also write down purchases. The owner changes this in Admin > Roles. */
    private function allowPurchases(): void
    {
        foreach (DB::table('roles')->get() as $role) {
            $permissions = json_decode($role->permissions, true);
            if (in_array('finance.manage', $permissions, true)) {
                $permissions = array_values(array_unique([...$permissions, 'products.view', 'purchases.manage']));
                DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions)]);
            }
        }
    }
};
