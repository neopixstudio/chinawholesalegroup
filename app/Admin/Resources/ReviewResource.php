<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ReviewResource extends Resource
{
    public static string $uri = 'reviews';
    public static string $model = Review::class;
    public static string $title = 'Reviews';
    public static string $singular = 'Review';
    public static string $subtitle = 'Moderate product reviews. Only approved reviews from customers who received the product count towards ratings. Reviews you add here are shown with an "Added by store" label and never count. Customer reviews can be approved or rejected but not edited; approve or reject on content rules (spam, abuse), not on the star rating.';
    public static array $search = ['customer_name', 'comment'];

    public const STATUSES = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    public function fields(): array
    {
        return [
            Field::belongsTo('product_id', 'Product', Options::products())->required(),
            Field::text('customer_name', 'Display name')->required()->help('Shown publicly with an "Added by store" label. Do not use the name of a real customer who did not write this.'),
            Field::select('rating', 'Rating', [5 => '★★★★★ (5)', 4 => '★★★★ (4)', 3 => '★★★ (3)', 2 => '★★ (2)', 1 => '★ (1)'])->required()->default(5),
            Field::select('status', 'Status', self::STATUSES)->required()->default('approved'),
            Field::textarea('comment', 'Comment'),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('product.title', 'Product'),
            Column::make('customer_name', 'Name'),
            Column::make('source', 'Source', 'badge'),
            Column::make('verified_purchase', 'Verified buyer', 'boolean'),
            Column::make('rating', 'Rating', 'rating'),
            Column::make('comment', 'Comment'),
            Column::make('status', 'Status', 'badge'),
            Column::make('created_at', 'Date', 'date'),
        ];
    }

    public function filters(): array
    {
        return [
            'status' => ['All statuses', self::STATUSES],
            'source' => ['All sources', [Review::SOURCE_CUSTOMER => 'Customer', Review::SOURCE_STORE => 'Added by store']],
        ];
    }

    public function actions(): array
    {
        return ['approve' => ['Approve'], 'reject' => ['Reject']];
    }

    public function actionsFor(Model $model): array
    {
        return array_values(array_filter([
            $model->status !== 'approved' ? 'approve' : null,
            $model->status !== 'rejected' ? 'reject' : null,
        ]));
    }

    /** Customers' words and stars can't be changed by staff, only approved or rejected. */
    public function editable(Model $model): bool
    {
        return $model->source === Review::SOURCE_STORE;
    }

    public function fill(Model $model, array $data, \Illuminate\Http\Request $request): void
    {
        parent::fill($model, $data, $request);

        if (! $model->exists) {
            $model->source = Review::SOURCE_STORE;
            $model->user_id = null;
            $model->verified_purchase = false;
        }
    }

    public function runAction(string $action, Model $model): string
    {
        $model->update(['status' => $action === 'approve' ? 'approved' : 'rejected']);

        return 'Review ' . $model->status . '.';
    }

    public function query(): Builder
    {
        return parent::query()->with('product:id,title');
    }
}
