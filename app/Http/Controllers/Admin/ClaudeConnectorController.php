<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mcp\McpKey;
use App\Models\Admin;
use App\Models\McpChangeLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Settings → Claude: the connector's switch, the signed-in admin's own secret link, and what Claude changed. Full admins only. */
class ClaudeConnectorController extends Controller
{
    public function __construct(private McpKey $mcpKey) {}

    public function index(Request $request): Response
    {
        $admin = $this->admin($request);
        $names = Admin::pluck('name', 'id');

        return Inertia::render('admin/ClaudeConnector', [
            'enabled' => $this->mcpKey->enabled(),
            'link' => $this->mcpKey->link($admin),
            'generatedAt' => $this->mcpKey->row($admin)?->key_generated_at?->toIso8601String(),
            'account' => "{$admin->name} ({$admin->email})",
            'changes' => McpChangeLog::latest('id')->limit(20)->get()->map(fn (McpChangeLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'record' => str_replace('_', ' ', $log->model).($log->record_id ? " #{$log->record_id}" : ''),
                'fields' => $log->action === 'update' ? array_keys($log->after ?? []) : [],
                'admin' => $names[$log->admin_id] ?? 'Deleted account',
                'at' => $log->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function enabled(Request $request): RedirectResponse
    {
        $this->admin($request);
        $this->mcpKey->setEnabled($request->validate(['enabled' => ['required', 'boolean']])['enabled']);

        return back();
    }

    /** A new link for the signed-in admin; nobody can see or change another admin's link. */
    public function regenerate(Request $request): RedirectResponse
    {
        $this->mcpKey->regenerate($this->admin($request));

        return back();
    }

    private function admin(Request $request): Admin
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && McpKey::allowed($admin), 403);

        return $admin;
    }
}
