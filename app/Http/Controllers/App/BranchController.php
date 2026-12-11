<?php

namespace App\Http\Controllers\App;

use App\Billing\PlanLimits;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index()
    {
        return view('app.branches.index', ['branches' => Branch::withCount('users')->orderBy('name')->get()]);
    }

    public function create(PlanLimits $limits)
    {
        $limits->assertCanAdd(tenant(), 'branches');

        return view('app.branches.form', ['branch' => new Branch]);
    }

    public function store(Request $request, PlanLimits $limits)
    {
        $limits->assertCanAdd(tenant(), 'branches');
        $branch = Branch::create($this->data($request));
        audit('branch.created', $branch);

        return redirect()->route('app.branches.index')->with('success', __('Branch created.'));
    }

    public function edit(Branch $branch)
    {
        return view('app.branches.form', compact('branch'));
    }

    public function update(Request $request, Branch $branch)
    {
        $branch->update($this->data($request, $branch));
        audit('branch.updated', $branch, ['changes' => array_keys($branch->getChanges())]);

        return redirect()->route('app.branches.index')->with('success', __('Branch updated.'));
    }

    public static function data(Request $request, ?Branch $branch = null): array
    {
        $request->merge(['code' => Str::upper(Str::slug((string) $request->input('code'), ''))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'alpha_num', 'max:20', Rule::unique('branches')->where('tenant_id', tenant()->id)->ignore($branch?->id)],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'is_active' => ['boolean'],
        ]);
    }
}
