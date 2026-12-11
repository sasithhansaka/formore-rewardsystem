<?php

namespace App\Http\Controllers\App;

use App\Billing\PlanLimits;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Team\TeamManager;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function __construct(private TeamManager $team) {}

    public function index()
    {
        return view('app.staff.index', ['users' => User::with('branches:id,name')->orderBy('name')->get()]);
    }

    public function create(PlanLimits $limits)
    {
        $limits->assertCanAdd(tenant(), 'staff');

        return view('app.staff.form', ['user' => new User(['is_active' => true]), 'branches' => Branch::orderBy('name')->pluck('name', 'id')]);
    }

    public function store(Request $request, PlanLimits $limits)
    {
        $limits->assertCanAdd(tenant(), 'staff');
        $data = $this->team->validate($request);
        $this->team->create($data, $request->user());

        return redirect()->route('app.staff.index')->with('success', empty($data['password']) ? __('User created. We sent them an email to set their password.') : __('User created.'));
    }

    public function edit(User $user)
    {
        return view('app.staff.form', ['user' => $user->load('branches'), 'branches' => Branch::orderBy('name')->pluck('name', 'id')]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->team->validate($request, $user);
        if ($error = $this->team->update($user, $data, $request->boolean('is_active'), $request->user())) {
            return back()->with('error', $error);
        }

        return redirect()->route('app.staff.index')->with('success', __('User updated.'));
    }
}
