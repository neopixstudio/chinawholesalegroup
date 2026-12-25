<?php

namespace App\Mcp\Tools;

use App\Mcp\ChangeLogger;
use App\Mcp\McpException;
use App\Mcp\ModelRegistry;
use App\Mcp\ShopRules;
use App\Mcp\SiteCache;
use App\Models\Product;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('delete_record')]
#[Description('Delete one record on a "write" model of the live site, in two calls. First call (no confirm_token): returns a preview of the record and a confirm_token — show the preview to the user and get their OK. Second call with that confirm_token: deletes it. Tokens work once, for that record only, for 10 minutes. A deleted product goes to the trash, where restore_record brings it back for 30 days; permanent: true deletes one that is already in the trash for good. Other models have no trash: deleting them cannot be undone.')]
#[IsDestructive]
class DeleteRecord extends ShopTool
{
    private const TOKEN_TTL_SECONDS = 600;

    public function schema(JsonSchema $schema): array
    {
        return [
            'model' => $schema->string()->description('Model name from list_models.')->required(),
            'id' => $schema->integer()->description('Record id.')->required(),
            'confirm_token' => $schema->string()->description('Leave out on the first call. Pass the token from the first call to actually delete.'),
            'permanent' => $schema->boolean()->description('Delete for good a record that is already in the trash (models with a trash only). Cannot be undone. Default false.'),
        ];
    }

    protected function run(Request $request, ModelRegistry $registry): array
    {
        $name = $this->modelArg($request);
        $id = $this->idArg($request);
        $registry->assertCan($name, 'delete');

        $permanent = filter_var($request->get('permanent', false), FILTER_VALIDATE_BOOLEAN);
        $target = $name.':'.$id.($permanent ? ':permanent' : '');
        $token = $request->get('confirm_token');

        if ($token === null || $token === '') {
            $record = $permanent ? $this->trashedRecord($registry, $name, $id) : $this->findRecord($registry, $name, $id);
            app(ShopRules::class)->assertDeletable($name, $record);
            $token = Str::random(32);
            Cache::put($this->cacheKey($token), $target, self::TOKEN_TTL_SECONDS);

            return [
                'preview' => $registry->serialize($record),
                'confirm_token' => $token,
                'message' => $permanent
                    ? 'Nothing deleted yet. Call delete_record again with permanent: true and this confirm_token to delete it for good (cannot be undone). Expires in 10 minutes.'
                    : 'Nothing deleted yet. Call delete_record again with this confirm_token to delete. Expires in 10 minutes.',
            ];
        }

        if (! is_string($token) || Cache::pull($this->cacheKey($token)) !== $target) {
            throw new McpException('Invalid or expired confirm_token. Call delete_record without a token to get a new one.');
        }

        if ($permanent) {
            $record = $this->trashedRecord($registry, $name, $id);

            return DB::transaction(function () use ($record, $registry, $name) {
                $before = $registry->serialize($record);
                $record->forceDelete();

                app(ChangeLogger::class)->log('delete_record', $name, $record->getKey(), 'force_delete', $before, null);

                return ['deleted' => true, 'permanent' => true, 'model' => $name, 'id' => $record->getKey()];
            });
        }

        $record = $this->findRecord($registry, $name, $id);
        app(ShopRules::class)->assertDeletable($name, $record);

        return DB::transaction(function () use ($record, $registry, $name) {
            $before = $registry->serialize($record);
            if ($record->delete() === false) {
                throw new McpException("The site refused to delete this {$name} (it is protected). Nothing was deleted.");
            }

            app(ShopRules::class)->deleted($record);
            app(ChangeLogger::class)->log('delete_record', $name, $record->getKey(), 'delete', $before, null);
            app(SiteCache::class)->changed($name);

            return ['deleted' => true, 'model' => $name, 'id' => $record->getKey()];
        });
    }

    /** A product in the trash that may go for good: ordered ones stay, as order history still shows them. */
    private function trashedRecord(ModelRegistry $registry, string $name, int $id): Model
    {
        $this->trashModel($registry, $name);
        $record = $this->findRecord($registry, $name, $id, withTrashed: true);
        if ($record->getAttribute('deleted_at') === null) {
            throw new McpException("{$name} #{$id} is not in the trash. Delete it normally first (it then goes to the trash).");
        }
        if ($record instanceof Product && Product::purgeable()->whereKey($id)->doesntExist()) {
            throw new McpException("{$name} #{$id} was ordered before, so it stays in the trash for the order history.");
        }

        return $record;
    }

    private function cacheKey(string $token): string
    {
        return 'mcp:delete:'.hash('sha256', $token);
    }
}
