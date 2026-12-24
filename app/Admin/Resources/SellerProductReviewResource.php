<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Resource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Products sellers listed themselves; each goes live only once an admin approves it. */
class SellerProductReviewResource extends Resource
{
    public const STATUSES = ['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    public static string $uri = 'marketplace/product-reviews';
    public static string $model = Product::class;
    public static string $title = 'Product Reviews';
    public static string $singular = 'Product';
    public static string $subtitle = 'Products listed by sellers, waiting for approval';
    public static array $search = ['title'];
    public static bool $canCreate = false;
    public static bool $canEdit = false;
    public static bool $canDelete = false;

    public function fields(): array
    {
        return [];
    }

    public function columns(): array
    {
        return [
            Column::make('title', 'Product'),
            Column::make('seller.store_name', 'Seller'),
            Column::make('base_price', 'Price', 'money'),
            Column::make('review_status', 'Review', 'badge'),
            Column::make('updated_at', 'Submitted', 'datetime'),
        ];
    }

    public function filters(): array
    {
        return ['review_status' => ['All reviews', self::STATUSES]];
    }

    public function actions(): array
    {
        return [
            'approve' => ['Approve', 'Approve this product? It goes live in the shop.'],
            'reject' => ['Reject', 'Reject this product? The seller sees it as rejected and can edit and resubmit it.'],
        ];
    }

    public function actionsFor(Model $model): array
    {
        return match ($model->review_status) {
            'pending' => ['approve', 'reject'],
            'approved' => ['reject'],
            'rejected' => ['approve'],
            default => [],
        };
    }

    public function runAction(string $action, Model $model): string
    {
        if ($action === 'approve') {
            abort_unless($model->seller?->isVerified(), 422, 'Verify the seller first.');
            $model->update(['review_status' => 'approved', 'review_note' => null, 'is_active' => true, 'is_draft' => false]);

            return "{$model->title} is now live.";
        }

        $model->update([
            'review_status' => 'rejected',
            'is_active' => false,
            'review_note' => $model->review_note ?: 'Rejected by admin — contact the marketplace team.',
        ]);

        return "{$model->title} was rejected.";
    }

    public function query(): Builder
    {
        return Product::query()->whereNotNull('review_status')->with('seller:id,store_name,verified_at')
            ->orderByRaw("CASE WHEN review_status = 'pending' THEN 0 ELSE 1 END")->latest('updated_at');
    }
}
