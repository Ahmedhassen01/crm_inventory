<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);

        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status');
        $assignment = (string) $request->string('assignment');
        $inactiveDays = Setting::inactiveDays();

        $customers = Customer::query()
            ->with('assignedEmployee')
            ->withCount('sales')
            ->when($user->isManager(), function ($query) use ($user) {
                $query->where(function ($query) use ($user) {
                    $query->whereNull('assigned_user_id')
                        ->orWhereHas('assignedEmployee', fn ($query) => $query->where('branch_id', $user->branch_id));
                });
            })
            ->when($user->isEmployee(), fn ($query) => $query->where('assigned_user_id', $user->id))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('last_purchase_at', '>=', now()->subDays($inactiveDays)))
            ->when($status === 'inactive', fn ($query) => $query->inactive($inactiveDays))
            ->when($assignment === 'assigned', fn ($query) => $query->whereNotNull('assigned_user_id'))
            ->when($assignment === 'unassigned', fn ($query) => $query->whereNull('assigned_user_id'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $baseQuery = Customer::query()
            ->when($user->isManager(), function ($query) use ($user) {
                $query->where(function ($query) use ($user) {
                    $query->whereNull('assigned_user_id')
                        ->orWhereHas('assignedEmployee', fn ($query) => $query->where('branch_id', $user->branch_id));
                });
            })
            ->when($user->isEmployee(), fn ($query) => $query->where('assigned_user_id', $user->id));

        return view('customers.index', [
            'customers' => $customers,
            'search' => $search,
            'status' => $status,
            'assignment' => $assignment,
            'totalCustomers' => (clone $baseQuery)->count(),
            'inactiveCustomers' => (clone $baseQuery)->inactive($inactiveDays)->count(),
            'portalCustomers' => (clone $baseQuery)->whereNotNull('user_id')->count(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Customer::class);

        return view('customers.create', [
            'employees' => $this->assignableEmployees(request()->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Customer::class);

        $data = $this->validated($request);
        $this->guardAssignment($request->user(), $data['assigned_user_id'] ?? null);

        $customer = Customer::create($data);

        ActivityLog::record('customer.created', 'Customer created.', $customer, ['email' => $customer->email]);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', "{$customer->name} was added to the CRM.");
    }

    public function show(Request $request, Customer $customer): View
    {
        $this->authorize('view', $customer);

        $user = $request->user();

        $salesQuery = $customer->sales()
            ->with(['items.product', 'branch', 'seller'])
            ->latest();

        if ($user->isManager()) {
            $salesQuery->where('branch_id', $user->branch_id);
        }

        if ($user->isEmployee()) {
            $salesQuery->where('user_id', $user->id);
        }

        return view('customers.show', [
            'customer' => $customer->load('assignedEmployee'),
            'sales' => $salesQuery->paginate(8),
            'tickets' => ($user->isAdmin() || $user->isManager())
                ? $customer->supportTickets()->latest()->take(5)->get()
                : collect(),
            'ticketStatuses' => [
                SupportTicket::STATUS_OPEN => 'Open',
                SupportTicket::STATUS_PENDING => 'Pending',
                SupportTicket::STATUS_RESOLVED => 'Resolved',
                SupportTicket::STATUS_CLOSED => 'Closed',
            ],
            'employees' => $this->assignableEmployees($user),
            'totalSpent' => (float) $customer->sales()->where('status', Sale::STATUS_COMPLETED)->sum('total_amount'),
            'purchaseCount' => $customer->sales()->count(),
        ]);
    }

    public function edit(Request $request, Customer $customer): View
    {
        $this->authorize('update', $customer);

        return view('customers.edit', [
            'customer' => $customer,
            'employees' => $this->assignableEmployees($request->user()),
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('update', $customer);

        $data = $this->validated($request, $customer);
        $this->guardAssignment($request->user(), $data['assigned_user_id'] ?? null);

        $customer->update($data);

        ActivityLog::record('customer.updated', 'Customer updated.', $customer);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', "{$customer->name} was updated.");
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('delete', $customer);

        if ($customer->sales()->exists() || $customer->supportTickets()->exists()) {
            return redirect()
                ->route('customers.show', $customer)
                ->with('error', 'This customer has sales or support history and cannot be deleted.');
        }

        $name = $customer->name;
        $customer->delete();

        ActivityLog::record('customer.deleted', 'Customer deleted.', null, ['email' => $customer->email]);

        return redirect()
            ->route('customers.index')
            ->with('success', "{$name} was removed.");
    }

    public function assignEmployee(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('assign', Customer::class);

        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $actor = $request->user();
        $assignee = User::findOrFail($request->user_id);

        if ($actor->isManager() && (int) $assignee->branch_id !== (int) $actor->branch_id) {
            abort(403, 'You can only assign customers to staff in your branch.');
        }

        $customer->update([
            'assigned_user_id' => $assignee->id,
        ]);

        ActivityLog::record('customer.assigned', 'Customer assigned to staff.', $customer, [
            'assigned_user_id' => $assignee->id,
        ]);

        return redirect()->back()->with('success', 'Employee assigned successfully!');
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:customers,email'.($customer ? ','.$customer->id : ''),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'assigned_user_id' => ['nullable', 'exists:users,id'],
        ]);
    }

    private function guardAssignment(User $actor, ?int $assigneeId): void
    {
        if (! $assigneeId || ! $actor->isManager()) {
            return;
        }

        $assignee = User::findOrFail($assigneeId);

        if ((int) $assignee->branch_id !== (int) $actor->branch_id) {
            abort(403, 'You can only assign customers to staff in your branch.');
        }
    }

    private function assignableEmployees(User $actor)
    {
        return User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_EMPLOYEE])
            ->where('status', User::STATUS_ACTIVE)
            ->when($actor->isManager(), fn ($query) => $query->where('branch_id', $actor->branch_id))
            ->orderBy('name')
            ->get();
    }
}
