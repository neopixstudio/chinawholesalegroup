<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Resource;
use App\Models\Admin;
use App\Models\Order;
use App\Models\PaymentLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class PaymentLogResource extends Resource
{
    public static string $uri = 'payments/logs';
    public static string $model = PaymentLog::class;
    public static string $title = 'Payment Logs';
    public static string $singular = 'Log entry';
    public static string $subtitle = 'An audit trail written whenever a transaction is created, changed or deleted. Entries cannot be edited or removed.';
    public static array $search = ['action', 'payment_channel'];
    public static bool $canCreate = false;
    public static bool $canEdit = false;
    public static bool $canDelete = false;

    private const LABELS = [
        'by' => 'By',
        'status' => 'Status',
        'amount' => 'Amount',
        'currency' => 'Currency',
        'type' => 'Type',
        'transaction_id' => 'Transaction ID',
        'payment_channel' => 'Method',
        'order_id' => 'Order',
        'user_id' => 'Customer',
        'paid_at' => 'Paid at',
        'description' => 'Note',
    ];

    private const ACTIONS = ['created' => 'Created', 'updated' => 'Updated', 'verified' => 'Verified', 'reopened' => 'Reopened', 'deleted' => 'Deleted'];

    /** The "who" filter value for everything customers did themselves. */
    private const CUSTOMERS = '@customers';

    /** @var array<string, ?string> Names already looked up for this page. */
    private array $names = [];

    public function fields(): array
    {
        return [];
    }

    public function columns(): array
    {
        return [
            Column::make('created_at', 'Time', 'datetime')->value(fn ($log) => $log->created_at?->setTimezone(config('app.shop_timezone'))),
            Column::make('payment.transaction_id', 'Transaction')->value(fn ($log) => $log->payment?->transaction_id ?: ($log->payment_id ? '#' . $log->payment_id : '—')),
            Column::make('payment_channel', 'Method'),
            Column::make('action', 'Action', 'badge'),
            Column::make('details', 'Changes', 'changes')->value(fn ($log) => $this->changes($log->details ?? [])),
            Column::make('ip_address', 'IP'),
        ];
    }

    public function filters(): array
    {
        return [
            'from' => ['From', 'date'],
            'to' => ['To', 'date'],
            'by' => ['All staff', $this->staff() + [self::CUSTOMERS => 'Customers']],
            'action' => ['All actions', self::ACTIONS],
            'payment_channel' => ['All methods', (Options::paymentChannels())()],
        ];
    }

    /** Current staff, plus anyone in the log who has since left or been renamed. */
    private function staff(): array
    {
        return PaymentLog::whereNotNull('details->by')
            ->where('details->by', 'not like', '%' . PaymentLog::CUSTOMER_SUFFIX)
            ->distinct()->select('details->by as name')->toBase()->pluck('name')
            ->concat(Admin::pluck('name'))
            ->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->mapWithKeys(fn ($name) => [$name => $name])->all();
    }

    public function applyFilter(Builder $query, string $name, string $value): void
    {
        if ($name === 'from' || $name === 'to') {
            abort_unless(Carbon::hasFormat($value, 'Y-m-d'), 422, 'Enter a valid date.');
            // Whole days in shop time; entries are stored in UTC.
            $day = Carbon::parse($value, config('app.shop_timezone'));
            $name === 'from'
                ? $query->where('created_at', '>=', $day->utc())
                : $query->where('created_at', '<', $day->addDay()->utc());

            return;
        }

        match (true) {
            $name === 'by' && $value === self::CUSTOMERS => $query->where('details->by', 'like', '%' . PaymentLog::CUSTOMER_SUFFIX),
            $name === 'by' => $query->where('details->by', $value),
            default => parent::applyFilter($query, $name, $value),
        };
    }

    /**
     * What changed as {label, from, to}, then the other recorded facts as {label, value}.
     *
     * @return list<array<string, string>>
     */
    private function changes(array $details): array
    {
        $old = $details['from'] ?? [];
        $new = $details['to'] ?? [];
        unset($details['from'], $details['to']);

        $lines = [];
        foreach ($this->ordered($new) as $key => $value) {
            $from = $this->display($key, $old[$key] ?? null) ?? '(empty)';
            $to = $this->display($key, $value) ?? '(empty)';
            if ($from !== $to) {
                $lines[] = ['label' => $this->label($key), 'from' => $from, 'to' => $to];
            }
        }

        foreach ($this->ordered($details) as $key => $value) {
            $shown = $this->display($key, $value);
            if ($shown !== null && ! ($key === 'currency' && $value === 'BDT')) {
                $lines[] = ['label' => $this->label($key), 'value' => $shown];
            }
        }

        return $lines;
    }

    /** In the order of LABELS, with anything unknown last. */
    private function ordered(array $values): array
    {
        return array_replace(array_intersect_key(self::LABELS, $values), $values);
    }

    private function label(string $key): string
    {
        return self::LABELS[$key] ?? Str::headline($key);
    }

    private function display(string $key, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($key) {
            'amount' => '৳' . preg_replace('/\.00$/', '', number_format((float) $value, 2)),
            'status', 'type' => Str::headline($value),
            // Stored in UTC, shown in shop time like the transactions list.
            'paid_at' => Carbon::parse($value, 'UTC')->setTimezone(config('app.shop_timezone'))->format('d M Y, h:i A'),
            'payment_channel' => $this->names["channel {$value}"] ??= (Options::paymentChannels())()[$value] ?? $value,
            'order_id' => $this->names["order {$value}"] ??= Order::whereKey($value)->value('order_number') ?? "#{$value}",
            'user_id' => $this->names["user {$value}"] ??= User::whereKey($value)->value('name') ?? "#{$value}",
            default => is_scalar($value) ? (string) $value : json_encode($value),
        };
    }

    public function query(): Builder
    {
        return parent::query()->with('payment:id,transaction_id');
    }
}
