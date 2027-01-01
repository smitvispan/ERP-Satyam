<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamAssignmentRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TeamController extends RegisterController
{
    protected const VIEW = 'modules.Team';

    public function team(TeamAssignmentRequest $r, ?User $member = null): RedirectResponse
    {
        return DB::transaction(function () use ($member, $r): RedirectResponse {
            $keys = ['role', 'is_active', 'plant_id', 'department_id', 'module_rights'];
            $before = $member?->only($keys);
            if ($r->isMethod('delete')) {
                abort_if($member->is($r->user()), 403);
                $member->delete();
            } else {
                $d = $r->validate(['name' => 'required|string|max:80', 'email' => ['required', 'email', Rule::unique('users')->ignore($member?->id)], 'role' => ['required', Rule::in(self::ROLES)], 'password' => [$member ? 'nullable' : 'required', 'string', 'min:10', 'max:72']]);
                abort_if($member?->is($r->user()) && $d['role'] !== 'Admin', 403);
                if (empty($d['password'])) {
                    unset($d['password']);
                }
                $d['module_rights'] = null;
                if ($d['role'] === 'Employee') {
                    $areas = array_keys(config('registers'));
                    $validated = $r->validate([
                        'rights' => ['sometimes', 'array:'.implode(',', $areas)],
                        'rights.*' => ['array'],
                        'rights.*.*' => ['string', Rule::in(User::MODULE_ACTIONS)],
                        'rights.Leave.*' => [Rule::notIn(['close'])],
                        'rights.Complaints.*' => [Rule::notIn(['close'])],
                    ]);
                    $rights = $validated['rights'] ?? [];
                    foreach ($rights as $area => $actions) {
                        if (! in_array('view', $actions, true)) {
                            throw ValidationException::withMessages(['rights' => 'Select View for '.$area.' before granting other rights.']);
                        }
                    }
                    $d['module_rights'] = $rights;
                }
                $member ??= new User;
                abort_if($member->is($r->user()) && ! $r->boolean('is_active', true), 403);
                $member->forceFill($d + $r->validated())->save();
                $member->refresh();
            }

            $action = $r->isMethod('delete') ? 'removed' : ($before ? 'updated' : 'added');
            AuditLogger::log('Team', $member->id, $action, $before, $r->isMethod('delete') ? null : $member->only($keys));

            return redirect('/?area=Team')->with('ok', 'Team member '.$action.' - '.($member?->name ?? $d['name']));
        });
    }
}
