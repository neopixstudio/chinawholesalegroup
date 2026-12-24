<?php

namespace App\Admin\Resources;

use App\Accounting\CompanyPostings;
use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Inventory\StockItem;
use App\Models\CustomsDeclaration;
use App\Models\HsCode;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Support\ImportDuty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CustomsDeclarationResource extends Resource
{
    public static string $uri = 'tax/customs';
    public static string $model = CustomsDeclaration::class;
    public static string $title = 'Customs Declarations';
    public static string $singular = 'Bill of Entry';
    public static string $subtitle = 'Duties paid to clear imports. CD, RD and SD become part of stock cost; VAT and AT are input VAT credit; AIT is advance income tax.';
    public static array $search = ['be_number', 'port', 'agent'];

    private const DUTIES = ['customs_duty', 'regulatory_duty', 'supplementary_duty', 'vat', 'advance_income_tax', 'advance_tax'];

    public function fields(): array
    {
        return [
            Field::text('be_number', 'Bill of Entry no.')->required(),
            Field::date('date', 'Assessment date')->required()->default(now()->toDateString()),
            Field::belongsTo('purchase_order_id', 'Purchase order', fn () => PurchaseOrder::with('supplier:id,name')->whereIn('status', ['ordered', 'received'])->latest()->get()
                ->mapWithKeys(fn ($o) => [$o->id => "{$o->number} — {$o->supplier->name}"])->all())->help('Duties are added to these goods’ cost'),
            Field::belongsTo('hs_code_id', 'HS code', fn () => HsCode::orderBy('code')->get()->mapWithKeys(fn ($h) => [$h->id => "{$h->code} — {$h->description}"])->all())
                ->help('Pick one to fill in the duties automatically'),
            Field::text('port', 'Port')->help('e.g. Chattogram, Benapole, HSIA Dhaka'),
            Field::text('agent', 'C&F agent'),
            Field::money('assessable_value', 'Assessable value (৳)')->required()->help('CIF value + 1% landing charge, in taka'),
            Field::money('customs_duty', 'Customs duty (CD)'),
            Field::money('regulatory_duty', 'Regulatory duty (RD)'),
            Field::money('supplementary_duty', 'Supplementary duty (SD)'),
            Field::money('vat', 'Import VAT'),
            Field::money('advance_income_tax', 'Advance income tax (AIT)'),
            Field::money('advance_tax', 'Advance tax (AT)'),
            Field::money('agent_fee', 'C&F agent & port charges')->default(0),
            Field::belongsTo('paid_from_account_id', 'Paid from', Options::moneyAccounts())->required(),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        parent::fill($model, $data, $request);

        // Duties left empty are worked out from the HS code's rates.
        if ($model->hs_code_id && ($hs = HsCode::find($model->hs_code_id))) {
            $calculated = ImportDuty::calculate($hs, (float) $model->assessable_value);
            foreach (self::DUTIES as $duty) {
                if (blank($data[$duty] ?? null)) {
                    $model->{$duty} = $calculated[$duty];
                }
            }
        }
        foreach ([...self::DUTIES, 'agent_fee'] as $field) {
            $model->{$field} = (float) ($model->{$field} ?? 0);
        }
    }

    public function afterSave(Model $model, array $data): void
    {
        CompanyPostings::customs($model);

        // Goods already received: move their unit cost by their share of the duties
        // added (a new declaration) or changed (an edit) since the stock was costed.
        $previous = $model->wasRecentlyCreated ? 0.0 : (float) collect(['customs_duty', 'regulatory_duty', 'supplementary_duty'])
            ->sum(fn ($duty) => (float) (array_key_exists($duty, $model->getPrevious()) ? $model->getPrevious()[$duty] : $model->{$duty}));
        $change = round($model->costDuties() - $previous, 2);

        $order = $model->purchaseOrder;
        if ($order?->status === 'received' && $change != 0 && (float) $order->subtotal > 0) {
            foreach ($order->items as $line) {
                $item = StockItem::fromKey($line['item']);
                $onHand = max($item->totalStock(), 1);
                $share = $change * ($line['quantity'] * (float) $line['unit_cost']) / (float) $order->subtotal;
                $newCost = max(0, round($item->cost() + $share / $onHand, 2));
                $item->variantId
                    ? ProductVariant::whereKey($item->variantId)->update(['cost_price' => $newCost])
                    : Product::withTrashed()->whereKey($item->productId)->update(['cost_price' => $newCost]);
            }
        }
    }

    public function columns(): array
    {
        return [
            Column::make('be_number', 'B/E no.', 'code'),
            Column::make('date', 'Date', 'date'),
            Column::make('purchaseOrder.number', 'PO'),
            Column::make('hsCode.code', 'HS code'),
            Column::make('assessable_value', 'Assessable value', 'money'),
            Column::make('cost', 'Added to cost', 'money')->value(fn ($d) => $d->costDuties()),
            Column::make('credit', 'VAT/AT credit', 'money')->value(fn ($d) => round((float) $d->vat + (float) $d->advance_tax, 2)),
            Column::make('advance_income_tax', 'AIT', 'money'),
            Column::make('total', 'Total paid', 'money')->value(fn ($d) => $d->totalPaid()),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()->with(['purchaseOrder:id,number,status,subtotal,items', 'hsCode:id,code'])->latest('date')->latest('id');
    }
}
