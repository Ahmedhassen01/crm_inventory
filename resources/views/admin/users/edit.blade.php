<x-layouts.app title="Edit team member">
    <x-slot:header>
        <x-ui.page-header
            title="Edit {{ $user->name }}"
            :description="$user->email"
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('admin.users.index') }}" variant="secondary">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Back to team
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-ui.input name="name" label="Full name" :value="$user->name" required autofocus />
                <x-ui.input name="email" label="Work email" type="email" :value="$user->email" required />
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-ui.input name="phone" label="Phone number" type="tel" :value="$user->phone" />

                <x-ui.select name="role" label="Role" required>
                    <option value="employee" @selected(old('role', $user->role) === 'employee')>Sales employee</option>
                    <option value="manager" @selected(old('role', $user->role) === 'manager')>Branch manager</option>
                    <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrator</option>
                </x-ui.select>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-ui.select name="branch_id" label="Branch" placeholder="Unassigned">
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(old('branch_id', $user->branch_id) == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select name="status" label="Account status" required>
                    <option value="active" @selected(old('status', $user->status) === 'active')>Active</option>
                    <option value="suspended" @selected(old('status', $user->status) === 'suspended')>Suspended</option>
                </x-ui.select>
            </div>

            @if ($user->status === 'invited')
                <x-ui.alert tone="warning">
                    This account is still awaiting activation. You can resend the invitation from the team list.
                </x-ui.alert>
            @endif

            <div class="flex justify-end gap-2">
                <x-ui.button href="{{ route('admin.users.index') }}" variant="ghost">Cancel</x-ui.button>
                <x-ui.button type="submit">Save changes</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
