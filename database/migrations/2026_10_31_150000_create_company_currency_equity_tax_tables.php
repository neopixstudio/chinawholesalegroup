<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Currencies and exchange rates (rate = how many units of the base currency one unit buys).
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 3)->unique();
            $table->string('name');
            $table->string('symbol', 8);
            $table->unsignedTinyInteger('decimals')->default(2);
            $table->boolean('is_base')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('currency_id')->constrained()->cascadeOnDelete();
            $table->decimal('rate', 16, 6);
            $table->date('effective_date');
            $table->string('source')->nullable();
            $table->timestamps();
            $table->index(['currency_id', 'effective_date']);
        });

        $now = now();
        DB::table('currencies')->insert([
            ['code' => 'BDT', 'name' => 'Bangladeshi Taka', 'symbol' => '৳', 'decimals' => 2, 'is_base' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'CNY', 'name' => 'Chinese Yuan', 'symbol' => '¥', 'decimals' => 2, 'is_base' => false, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'decimals' => 2, 'is_base' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);
        foreach (['CNY' => 16.8, 'USD' => 122.0] as $code => $rate) {
            DB::table('exchange_rates')->insert([
                'currency_id' => DB::table('currencies')->where('code', $code)->value('id'),
                'rate' => $rate, 'effective_date' => $now->toDateString(), 'source' => 'Initial estimate — update before use',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Markets: countries the store sells in, each with its own currency.
        Schema::table('countries', function (Blueprint $table) {
            $table->string('currency_code', 3)->nullable()->after('phone_code');
            $table->boolean('is_market')->default(false)->after('currency_code');
        });
        DB::table('countries')->where('code', 'BD')->update(['currency_code' => 'BDT', 'is_market' => true]);

        Schema::table('orders', function (Blueprint $table) {
            $table->string('currency', 3)->default('BDT')->after('payment_method');
            $table->decimal('exchange_rate', 16, 6)->default(1)->after('currency');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('currency', 3)->default('BDT')->after('warehouse_id');
            $table->decimal('exchange_rate', 16, 6)->default(1)->after('currency');
            $table->decimal('total_base', 14, 2)->default(0)->after('total');
        });

        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->string('currency', 3)->default('BDT')->after('date');
            $table->decimal('foreign_amount', 14, 2)->nullable()->after('currency');
            $table->decimal('exchange_rate', 16, 6)->default(1)->after('foreign_amount');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('hs_code_id')->nullable()->after('brand_id');
        });

        // Equity
        Schema::create('shareholders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('individual'); // individual, company
            $table->string('national_id')->nullable(); // NID, passport or company registration
            $table->string('tin')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_director')->default(false);
            $table->string('designation')->nullable();
            $table->date('joined_at')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('share_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shareholder_id')->constrained()->restrictOnDelete();
            $table->foreignId('counterparty_id')->nullable()->constrained('shareholders')->nullOnDelete();
            $table->string('type'); // issue, transfer, buyback
            $table->unsignedBigInteger('shares');
            $table->decimal('price_per_share', 14, 2)->default(0);
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete(); // money received / paid
            $table->date('date');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('investments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shareholder_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('investor_name')->nullable(); // investors who are not shareholders
            $table->string('type'); // capital, loan_in, loan_repayment, withdrawal
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3)->default('BDT');
            $table->decimal('exchange_rate', 16, 6)->default(1);
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->decimal('interest_rate', 6, 2)->nullable();
            $table->date('maturity_date')->nullable();
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('dividends', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('record_date');
            $table->date('declared_at');
            $table->decimal('per_share', 14, 4);
            $table->decimal('withholding_percent', 5, 2)->default(0);
            $table->string('status')->default('declared'); // declared, paid
            $table->foreignId('paid_from_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->date('paid_at')->nullable();
            $table->json('allocations')->nullable(); // [{shareholder_id, shares, gross, tax, net}]
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Government taxes
        Schema::create('hs_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('description');
            $table->decimal('customs_duty', 6, 2)->default(0);
            $table->decimal('supplementary_duty', 6, 2)->default(0);
            $table->decimal('regulatory_duty', 6, 2)->default(0);
            $table->decimal('vat', 6, 2)->default(15);
            $table->decimal('advance_income_tax', 6, 2)->default(5);
            $table->decimal('advance_tax', 6, 2)->default(5);
            $table->timestamps();
        });

        Schema::create('customs_declarations', function (Blueprint $table) {
            $table->id();
            $table->string('be_number'); // Bill of Entry
            $table->date('date');
            $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('hs_code_id')->nullable()->constrained()->nullOnDelete();
            $table->string('port')->nullable();
            $table->string('agent')->nullable(); // C&F agent
            $table->decimal('assessable_value', 14, 2);
            $table->decimal('customs_duty', 14, 2)->default(0);
            $table->decimal('regulatory_duty', 14, 2)->default(0);
            $table->decimal('supplementary_duty', 14, 2)->default(0);
            $table->decimal('vat', 14, 2)->default(0);
            $table->decimal('advance_income_tax', 14, 2)->default(0);
            $table->decimal('advance_tax', 14, 2)->default(0);
            $table->decimal('agent_fee', 14, 2)->default(0);
            $table->foreignId('paid_from_account_id')->constrained('accounts')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('tax_payments', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // vat, income_tax, withholding
            $table->string('period')->nullable(); // e.g. 2026-10 or FY2026-27
            $table->date('date');
            $table->decimal('amount', 14, 2);
            $table->foreignId('paid_from_account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('challan_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('tax_rebates', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // vat_refund, duty_drawback, export_incentive, other
            $table->string('reference')->nullable();
            $table->date('claimed_at');
            $table->decimal('amount', 14, 2);
            $table->string('status')->default('claimed'); // claimed, approved, received, rejected
            $table->date('received_at')->nullable();
            $table->foreignId('received_into_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Accounts the new postings need.
        $accounts = [
            ['1300', 'Input VAT Credit', 'asset', 'VAT and AT paid at import, creditable against output VAT'],
            ['1310', 'Advance Income Tax', 'asset', 'AIT paid at import, adjustable against income tax'],
            ['1320', 'Rebates Receivable', 'asset', 'Approved government rebates not yet received'],
            ['2110', 'VAT Payable', 'liability', 'Output VAT collected on sales'],
            ['2120', 'Withholding Tax Payable', 'liability', 'Tax withheld, e.g. on dividends'],
            ['2200', 'Dividends Payable', 'liability', null],
            ['2300', 'Shareholder & Investor Loans', 'liability', null],
            ['3010', 'Share Capital', 'equity', 'Paid-up capital at face value'],
            ['3020', 'Share Premium', 'equity', 'Amount paid for shares above face value'],
            ['4950', 'Foreign Exchange Gain', 'income', null],
            ['4960', 'Government Incentives', 'income', 'Export incentives and other grants'],
            ['6950', 'Foreign Exchange Loss', 'expense', null],
            ['6960', 'Customs Clearing Charges', 'expense', 'C&F agent and port charges'],
        ];
        foreach ($accounts as [$code, $name, $type, $description]) {
            if (DB::table('accounts')->where('code', $code)->doesntExist()) {
                DB::table('accounts')->insert([
                    'code' => $code, 'name' => $name, 'type' => $type, 'description' => $description,
                    'is_system' => true, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('accounts')->whereIn('code', ['1300', '1310', '1320', '2110', '2120', '2200', '2300', '3010', '3020', '4950', '4960', '6950', '6960'])->delete();
        foreach (['tax_rebates', 'tax_payments', 'customs_declarations', 'hs_codes', 'dividends', 'investments', 'share_transactions', 'shareholders', 'exchange_rates', 'currencies'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('hs_code_id'));
        Schema::table('supplier_payments', fn (Blueprint $t) => $t->dropColumn(['currency', 'foreign_amount', 'exchange_rate']));
        Schema::table('purchase_orders', fn (Blueprint $t) => $t->dropColumn(['currency', 'exchange_rate', 'total_base']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['currency', 'exchange_rate']));
        Schema::table('countries', fn (Blueprint $t) => $t->dropColumn(['currency_code', 'is_market']));
    }
};
