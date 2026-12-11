<?php

namespace App\Http\Controllers\Api\V1;

use App\Access\Actor;
use App\Access\AuditLogger;
use App\Access\ConfigVersioner;
use App\Access\Permissions;
use App\Http\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function __construct(private readonly AuditLogger $audit, private readonly ConfigVersioner $versions) {}

    public function index(Request $request): JsonResponse
    {
        $roles = Role::query()
            ->where('business_id', Actor::of($request)->business->id)
            ->orderBy('name')
            ->get()
            ->map(fn (Role $r) => ['id' => $r->id, 'name' => $r->name, 'permissions' => $r->permissionKeys()]);

        return response()->json([
            'data' => $roles,
            'available_permissions' => Permissions::CATALOG,
        ]);
    }

    public function updatePermissions(Request $request, string $id): JsonResponse
    {
        $actor = Actor::of($request);
        $role = Role::query()->where('business_id', $actor->business->id)->findOrFail($id);
        if ($role->name === Permissions::OWNER_ROLE) {
            throw new ApiException(422, 'OWNER_ROLE_LOCKED', 'Izin role Owner tidak bisa diubah.');
        }

        $data = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(Permissions::CATALOG))],
        ]);

        $before = $role->permissionKeys();
        $role->syncPermissionKeys(array_values(array_unique($data['permissions'])));

        $this->audit->record($actor, 'role.permissions', 'role', $role->id, before: ['permissions' => $before], after: ['permissions' => $role->permissionKeys()]);
        $this->versions->bump($actor->business, $actor->profileId(), "Izin role {$role->name} diubah");

        return response()->json(['id' => $role->id, 'name' => $role->name, 'permissions' => $role->permissionKeys()]);
    }
}
