<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * List the users of the marketplace and their current roles.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $users = User::query()
            ->withCount('orders')
            ->when(
                $request->filled('search'),
                function (Builder $query) use ($request): void {
                    $search = trim($request->string('search')->toString());

                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                },
            )
            ->when(
                $request->filled('role'),
                fn (Builder $query) => $query->where(
                    'role',
                    $request->string('role')->toString(),
                ),
            )
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return UserResource::collection($users);
    }

    /**
     * Assign a new role to a user.
     *
     * @throws ValidationException
     */
    public function updateRole(UpdateUserRoleRequest $request, User $user): UserResource
    {
        $role = UserRole::from($request->validated('role'));

        if ($request->user()->is($user) && ! $role->isAdmin()) {
            throw ValidationException::withMessages([
                'role' => 'No puedes quitarte a ti mismo el rol de administrador.',
            ]);
        }

        $user->update(['role' => $role]);

        return UserResource::make($user->loadCount('orders'));
    }
}
