<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Reports\Periods;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Sales figures for one period, used by the dashboard and its comparison
 * with the period before. Revenue counts every order that was not cancelled or returned to origin.
 */
class SalesPeriod
{
    public function __construct(public CarbonInterface $from, public CarbonInterface $to) {}

    /** The last $days days, including today. */
    public static function lastDays(int $days): static
    {
        return new static(now()->subDays($days - 1)->startOfDay(), now()->endOfDay());
    }

    /** The equally long period right before this one, for comparisons. */
    public function previous(): static
    {
        $length = (int) $this->from->diffInSeconds($this->to) + 1;

        return new static($this->from->subSeconds($length), $this->from->subSecond());
    }

    public function orders(): Collection
    {
        return Order::whereBetween('created_at', [$this->from, $this->to])
            ->get(['id', 'total_price', 'status', 'payment_status', 'created_at']);
    }

    public function summary(): array
    {
        $orders = $this->orders();
        $sales = $orders->whereNotIn('status', Order::VOID);
        $revenue = (float) $sales->sum('total_price');

        return [
            'revenue' => $revenue,
            'orders' => $sales->count(),
            'average_order' => $sales->count() ? $revenue / $sales->count() : 0,
            'new_customers' => User::whereBetween('created_at', [$this->from, $this->to])->count(),
            'cancelled' => $orders->whereIn('status', Order::VOID)->count(),
            'unpaid' => $sales->where('payment_status', '!=', 'paid')->count(),
        ];
    }

    /** Revenue and order counts per day. */
    public function series(): Collection
    {
        $days = Periods::between($this->from, $this->to, 'day', short: true)
            ->map(fn ($label, $key) => ['date' => $key, 'label' => $label, 'revenue' => 0, 'orders' => 0]);

        foreach ($this->orders()->whereNotIn('status', Order::VOID) as $order) {
            $key = Periods::key($order->created_at, 'day');
            if ($days->has($key)) {
                $day = $days[$key];
                $day['revenue'] += (float) $order->total_price;
                $day['orders']++;
                $days[$key] = $day;
            }
        }

        return $days->values();
    }

    public function topProducts(int $limit = 10): Collection
    {
        return OrderItem::query()
            ->whereHas('order', fn ($q) => $q->whereBetween('created_at', [$this->from, $this->to])->whereNotIn('status', Order::VOID))
            ->selectRaw('product_id, SUM(quantity) as quantity, SUM(subtotal) as revenue')
            ->groupBy('product_id')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->with('product:id,title,slug')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->product_id,
                'title' => $row->product?->title ?? 'Deleted product',
                'quantity' => (int) $row->quantity,
                'revenue' => (float) $row->revenue,
            ]);
    }
}
