<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $authUser = $request->user();

        $query = User::query()->with('roles');

        if ($authUser->hasRole('admin')) {
            $query->role('cashier');
        }

        return $query->get();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', User::class);

        $authUser = $request->user();

        $allowedRoles = $authUser->hasRole('super_admin')
            ? ['super_admin', 'admin', 'cashier']
            : ['cashier'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in($allowedRoles)],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $user->assignRole($validated['role']);

        return response()->json($user->load('roles'), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        $this->authorize('view', $user);

        return $user->load('roles');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'string', 'min:8'],
        ]);

        $user->update($validated);

        return $user;
    }

    public function updateRole(Request $request, User $user)
    {
        $this->authorize('updateRole', $user);

        $validated = $request->validate([
            'role' => ['required', Rule::in(['super_admin', 'admin', 'cashier'])],
        ]);

        $user->syncRoles([$validated['role']]);

        return $user->load('roles');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user)
    {
        $this->authorize('delete', $user);

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = $validated['ids'];
        $existingIds = User::whereIn('id', $ids)->pluck('id')->toArray();
        $notFound = array_values(array_diff($ids, $existingIds));

        User::whereIn('id', $existingIds)->delete();

        return response()->json([
            'deleted' => $existingIds,
            'not_found' => $notFound,
            'summary' => [
                'success_count' => count($existingIds),
                'error_count' => count($notFound),
            ],
        ], $notFound ? 207 : 200);
    }
}
