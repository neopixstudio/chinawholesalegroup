<?php

namespace App\Mcp\Tools;

use App\Mcp\ChangeLogger;
use App\Mcp\McpException;
use App\Mcp\ModelRegistry;
use App\Models\Product;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('restore_record')]
#[Description('Bring a record back from the trash (only the product model has a trash). Find trashed records with search_records trashed: "only".')]
#[IsIdempotent]
class RestoreRecord extends ShopTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'model' => $schema->string()->description('Model name from list_models.')->required(),
            'id' => $schema->integer()->description('Record id.')->required(),
        ];
    }

    protected function run(Request $request, ModelRegistry $registry): array
    {
        $name = $this->modelArg($request);
        $id = $this->idArg($request);
        $registry->assertCan($name, 'delete');
        $this->trashModel($registry, $name);

        $record = $this->findRecord($registry, $name, $id, withTrashed: true);
        if (! $record instanceof Product || ! $record->trashed()) {
            throw new McpException("{$name} #{$id} is not in the trash.");
        }

        return DB::transaction(function () use ($record, $registry, $name) {
            $record->restore();
            app(ChangeLogger::class)->log('restore_record', $name, $record->getKey(), 'restore', null, $registry->serialize($record));

            return ['restored' => true, 'model' => $name, 'id' => $record->getKey()];
        });
    }
}
