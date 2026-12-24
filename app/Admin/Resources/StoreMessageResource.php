<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Resource;
use App\Models\StoreMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StoreMessageResource extends Resource
{
    public static string $uri = 'marketplace/messages';
    public static string $model = StoreMessage::class;
    public static string $title = 'Vendor Messages';
    public static string $singular = 'Message';
    public static string $subtitle = 'Messages customers have sent to vendor stores';
    public static array $search = ['name', 'email', 'message'];
    public static bool $canCreate = false;
    public static bool $canEdit = false;

    public function fields(): array
    {
        return [];
    }

    public function columns(): array
    {
        return [
            Column::make('seller.store_name', 'Store'),
            Column::make('name', 'From'),
            Column::make('email', 'Email'),
            Column::make('phone', 'Phone'),
            Column::make('message', 'Message'),
            Column::make('is_read', 'Read', 'boolean'),
            Column::make('created_at', 'Received', 'datetime'),
        ];
    }

    public function filters(): array
    {
        return [
            'seller_id' => ['All stores', (Options::sellers())()],
            'is_read' => ['Read & unread', [0 => 'Unread', 1 => 'Read']],
        ];
    }

    public function actions(): array
    {
        return ['mark_read' => ['Mark read'], 'mark_unread' => ['Mark unread']];
    }

    public function actionsFor(Model $model): array
    {
        return [$model->is_read ? 'mark_unread' : 'mark_read'];
    }

    public function runAction(string $action, Model $model): string
    {
        $model->update(['is_read' => $action === 'mark_read']);

        return 'Message updated.';
    }

    public function query(): Builder
    {
        return parent::query()->with('seller:id,store_name');
    }
}
