<x-layouts.app title="Invite staff">
    <x-slot:header>
        <x-ui.page-header
            title="Invite a team member"
            description="They will receive a secure email link to set their password."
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
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-ui.input name="name" label="Full name" required autofocus placeholder="Jane Doe" />
                <x-ui.input name="email" label="Work email" type="email" required placeholder="jane@company.com" />
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-ui.input name="phone" label="Phone number" type="tel" placeholder="+1 555 000 0000" />

                <x-ui.select name="role" label="Role" required>
                    <option value="employee" @selected(old('role') === 'employee')>Sales employee</option>
                    <option value="manager" @selected(old('role') === 'manager')>Branch manager</option>
                    <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                </x-ui.select>
            </div>

            <x-ui.select name="branch_id" label="Branch" placeholder="Unassigned">
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.alert tone="info">
                An invitation email is sent immediately. The link expires after 7 days.
            </x-ui.alert>

            <div class="flex justify-end gap-2">
                <x-ui.button href="{{ route('admin.users.index') }}" variant="ghost">Cancel</x-ui.button>
                <x-ui.button type="submit">Send invitation</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
