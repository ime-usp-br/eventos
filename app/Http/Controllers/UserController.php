<?php

namespace App\Http\Controllers;

use App\Models\RoleAssignment;
use App\Models\User;
use App\Services\PrivacyRetentionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Gate;
use App\Http\Requests\UpdateUserRequest;
use Auth;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if(Auth::check()){
            if(!Gate::allows('editar usuario')){
                abort(403);
            }
        }else{
            return redirect("login");
        }
        
        $users = User::all()->sortBy("name");
        $roles = Role::all()->sortBy("name");

        return view('users.index', compact('users', 'roles'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function show(User $user)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function edit(User $user)
    {
        if(!Gate::allows('editar usuario')){
            abort(403);
        }

        $roles = Role::all()->sortBy("name");

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        if(!Gate::allows('editar usuario')){
            abort(403);
        }

        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            $locked = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $previousRoles = $locked->getRoleNames()->all();

            $locked->roles()->detach();
            $locked->assignRole($validated['roles']);
            $locked->update($validated);

            $revokedRoles = array_values(array_diff($previousRoles, (array) $validated['roles']));

            if ($revokedRoles !== []) {
                RoleAssignment::query()
                    ->where('user_id', $locked->id)
                    ->whereIn('role', $revokedRoles)
                    ->where('status', RoleAssignment::STATUS_ACTIVE)
                    ->update([
                        'status' => RoleAssignment::STATUS_REVOKED,
                        'contested_at' => now(),
                        'contest_reason' => 'Revogação administrativa do papel pelo administrador.',
                        'contested_by_id' => Auth::id(),
                    ]);
            }
        });

        return redirect('/users');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function destroy(User $user, PrivacyRetentionService $retention)
    {
        if (! Gate::allows('editar usuario')) {
            abort(403);
        }

        $retention->processUserDataRequest(
            $user,
            'anonymization',
            false,
            "user:" . Auth::id(),
            null,
            'user_anonymize',
            'user_anonymize'
        );

        return redirect('/users');
    }

    public function loginas()
    {
        if(!Gate::allows('editar usuario')){
            abort(403);
        }

        return view("users.loginas");
    }

    /**
     * Explica as atribuições automáticas de papel do usuário autenticado.
     */
    public function roleAssignments(Request $request)
    {
        $user = Auth::user();

        if (! $user) {
            abort(403);
        }

        $assignments = RoleAssignment::query()
            ->where('user_id', $user->id)
            ->orderBy('assigned_at')
            ->get()
            ->map(fn (RoleAssignment $assignment): array => [
                'id' => $assignment->id,
                'role' => $assignment->role,
                'source' => $assignment->source,
                'status' => $assignment->status,
                'explanation' => $assignment->explanation,
                'criteria' => $assignment->criteria,
                'assigned_at' => $assignment->assigned_at?->toIso8601String(),
                'contested_at' => $assignment->contested_at?->toIso8601String(),
            ]);

        return response()->json(['assignments' => $assignments]);
    }

    /**
     * Contesta uma atribuição automática e revoga o papel quando ela é a única origem.
     */
    public function contestRoleAssignment(Request $request, RoleAssignment $assignment)
    {
        $actor = Auth::user();

        if (! $actor) {
            abort(403);
        }

        $isOwner = (int) $assignment->user_id === (int) $actor->id;

        if (! $isOwner && ! Gate::allows('editar usuario')) {
            abort(403);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $assignment->update([
            'status' => RoleAssignment::STATUS_CONTESTED,
            'contested_at' => now(),
            'contest_reason' => $validated['reason'],
            'contested_by_id' => $actor->id,
        ]);

        $subject = User::find($assignment->user_id);
        $stillActive = RoleAssignment::query()
            ->where('user_id', $assignment->user_id)
            ->where('role', $assignment->role)
            ->where('status', RoleAssignment::STATUS_ACTIVE)
            ->exists();

        if ($subject && ! $stillActive && $subject->hasRole($assignment->role)) {
            $subject->removeRole($assignment->role);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $assignment->status,
                'assignment_id' => $assignment->id,
            ]);
        }

        return redirect()->back()->with(
            'alert-info',
            __('A atribuição automática foi contestada e o papel correspondente foi revisto.')
        );
    }
}
