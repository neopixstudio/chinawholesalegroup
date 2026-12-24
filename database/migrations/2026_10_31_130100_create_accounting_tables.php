<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('type'); // asset, liability, equity, income, expense
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('date');
            $table->string('description');
            $table->string('source')->default('manual'); // manual, sale, receipt, cogs, purchase, supplier_payment, stock_adjustment, expense, vendor_payout
            $table->nullableMorphs('reference');
            $table->timestamps();
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->string('memo')->nullable();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->foreignId('paid_from_account_id')->constrained('accounts')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('payee')->nullable();
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('paid_from_account_id')->constrained('accounts')->restrictOnDelete();
            $table->date('date');
            $table->decimal('amount', 12, 2);
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $now = now();
        $accounts = [
            ['1000', 'Cash on Hand', 'asset', 'Cash collected, including cash on delivery'],
            ['1010', 'Bank Account', 'asset', null],
            ['1020', 'Mobile Wallets (bKash / Nagad)', 'asset', null],
            ['1100', 'Accounts Receivable', 'asset', 'What customers still owe on their orders'],
            ['1200', 'Inventory', 'asset', 'Stock on hand, valued at cost'],
            ['2000', 'Accounts Payable', 'liability', 'What is owed to suppliers'],
            ['2100', 'Tax Payable', 'liability', null],
            ['3000', "Owner's Equity", 'equity', null],
            ['3100', 'Retained Earnings', 'equity', null],
            ['4000', 'Sales Revenue', 'income', null],
            ['4100', 'Shipping Income', 'income', null],
            ['4900', 'Other Income', 'income', null],
            ['5000', 'Cost of Goods Sold', 'expense', 'Cost of the stock that was sold'],
            ['5100', 'Inventory Write-offs', 'expense', 'Damaged, lost or expired stock, net of stock found'],
            ['5200', 'Vendor Payouts', 'expense', 'Withdrawals paid to marketplace vendors'],
            ['6000', 'Shipping & Courier', 'expense', null],
            ['6100', 'Payment Gateway Fees', 'expense', null],
            ['6200', 'Marketing & Advertising', 'expense', null],
            ['6300', 'Salaries & Wages', 'expense', null],
            ['6400', 'Rent & Utilities', 'expense', null],
            ['6500', 'Software & Subscriptions', 'expense', null],
            ['6900', 'Other Expenses', 'expense', null],
        ];
        // Accounts the automatic postings depend on cannot be deleted.
        $system = ['1000', '1010', '1020', '1100', '1200', '2000', '3000', '3100', '4000', '5000', '5100', '5200'];
        foreach ($accounts as [$code, $name, $type, $description]) {
            DB::table('accounts')->insert([
                'code' => $code, 'name' => $name, 'type' => $type, 'description' => $description,
                'is_system' => in_array($code, $system), 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->foreignId('account_id')->nullable()->after('fee_percent')->constrained()->nullOnDelete();
        });
        $account = fn ($code) => DB::table('accounts')->where('code', $code)->value('id');
        DB::table('payment_methods')->whereIn('code', ['bkash', 'nagad'])->update(['account_id' => $account('1020')]);
        DB::table('payment_methods')->where('code', 'bank_transfer')->update(['account_id' => $account('1010')]);
        DB::table('payment_methods')->where('code', 'COD')->update(['account_id' => $account('1000')]);
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropForeign(['account_id']);
            $table->dropColumn('account_id');
        });
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('accounts');
    }
};
