<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Branch::class);

        $search = trim((string) $request->string('search'));

        $branches = Branch::query()
            ->withCount(['users', 'inventories', 'sales'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('branches.index', [
            'branches' => $branches,
            'search' => $search,
            'activeCount' => Branch::where('is_active', true)->count(),
            'inactiveCount' => Branch::where('is_active', false)->count(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Branch::class);

        return view('branches.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Branch::class);

        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');

        $branch = Branch::create($data);

        ActivityLog::record('branch.created', 'Branch created.', $branch, ['name' => $branch->name]);

        return redirect()
            ->route('branches.index')
            ->with('success', "{$branch->name} was created.");
    }

    public function edit(Branch $branch): View
    {
        $this->authorize('update', $branch);

        return view('branches.edit', [
            'branch' => $branch,
        ]);
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $this->authorize('update', $branch);

        $data = $this->validated($request, $branch);
        $data['is_active'] = $request->boolean('is_active');

        $branch->update($data);

        ActivityLog::record('branch.updated', 'Branch updated.', $branch, ['name' => $branch->name]);

        return redirect()
            ->route('branches.index')
            ->with('success', "{$branch->name} was updated.");
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        $this->authorize('delete', $branch);

        if ($branch->users()->exists()
            || $branch->inventories()->exists()
            || $branch->sales()->exists()
            || $branch->purchaseOrders()->exists()
            || $branch->transfersOut()->exists()
            || $branch->transfersIn()->exists()) {
            return redirect()
                ->route('branches.index')
                ->with('error', 'This branch has staff, stock or transaction history and cannot be deleted. Deactivate it instead.');
        }

        $name = $branch->name;
        $branch->delete();

        ActivityLog::record('branch.deleted', 'Branch deleted.', null, ['name' => $name]);

        return redirect()
            ->route('branches.index')
            ->with('success', "{$name} was removed.");
    }

    private function validated(Request $request, ?Branch $branch = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('branches', 'code')->ignore($branch?->id),
            ],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
