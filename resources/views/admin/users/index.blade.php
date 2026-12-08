@extends('layouts.admin')

@section('title', 'Administrators')
@section('page_title', 'Administrator Accounts')

@section('content')
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <p class="text-sm text-muted">
            Add new administrators or promote existing users to Super Administrator or Content Editor. At least one active Super Administrator is always protected.
        </p>
        <a href="{{ route('admin.users.create') }}" class="inline-flex items-center justify-center bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
            + Add Administrator
        </a>
    </div>

    {{-- Search & Role Filter --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="mt-6 flex flex-wrap items-center gap-3 border border-rule bg-white p-4">
        <label for="q" class="visually-hidden">Search users</label>
        <input
            type="search"
            id="q"
            name="q"
            value="{{ $search }}"
            placeholder="Search by name or email..."
            class="min-h-10 flex-1 border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest"
        >
        <label for="role" class="visually-hidden">Filter role</label>
        <select id="role" name="role" class="min-h-10 border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
            <option value="all" @selected($roleFilter === 'all')>All Roles</option>
            <option value="super_admin" @selected($roleFilter === 'super_admin')>Super Administrators</option>
            <option value="editor" @selected($roleFilter === 'editor')>Content Editors</option>
        </select>
        <button type="submit" class="min-h-10 bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-deep">Filter</button>
    </form>

    <div class="mt-6 border border-rule bg-white">
        <div tabindex="0" role="region" aria-labelledby="users-table-caption" class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <caption id="users-table-caption" class="visually-hidden">Administrator accounts</caption>
                <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                    <tr>
                        <th scope="col" class="px-4 py-3">Administrator</th>
                        <th scope="col" class="px-4 py-3">Role</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3">Last Sign-In</th>
                        <th scope="col" class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-rule">
                    @foreach ($users as $adminUser)
                        <tr class="hover:bg-ivory/40">
                            <th scope="row" class="px-4 py-3.5 font-normal">
                                <p class="font-semibold text-forest">{{ $adminUser->name }}</p>
                                <p class="text-xs text-muted">{{ $adminUser->email }}</p>
                            </th>
                            <td class="px-4 py-3.5 text-ink">{{ $adminUser->roleLabel() }}</td>
                            <td class="px-4 py-3.5">
                                @if ($adminUser->is_active)
                                    <span class="bg-gold-soft px-2.5 py-0.5 text-xs font-semibold text-forest">Active</span>
                                @else
                                    <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Inactive</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-muted">
                                {{ $adminUser->last_login_at?->diffForHumans() ?? 'Never' }}
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="inline-flex flex-wrap justify-end gap-2">
                                    @if ($adminUser->role !== \App\Models\User::ROLE_SUPER_ADMIN)
                                        <form
                                            action="{{ route('admin.users.role', $adminUser) }}"
                                            method="POST"
                                            onsubmit="return confirm('Promote {{ e($adminUser->name) }} to Super Administrator?');"
                                        >
                                            @csrf
                                            <input type="hidden" name="role" value="{{ \App\Models\User::ROLE_SUPER_ADMIN }}">
                                            <button type="submit" class="bg-gold px-3 py-1 text-xs font-semibold text-forest-deep hover:bg-gold-deep hover:text-white">
                                                Make Super Admin
                                            </button>
                                        </form>
                                    @elseif (auth()->id() !== $adminUser->id)
                                        <form
                                            action="{{ route('admin.users.role', $adminUser) }}"
                                            method="POST"
                                            onsubmit="return confirm('Change {{ e($adminUser->name) }} to Content Editor?');"
                                        >
                                            @csrf
                                            <input type="hidden" name="role" value="{{ \App\Models\User::ROLE_EDITOR }}">
                                            <button type="submit" class="border border-rule px-3 py-1 text-xs font-semibold text-ink hover:border-forest">
                                                Set as Editor
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('admin.users.edit', $adminUser) }}" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                        Edit
                                    </a>
                                    @if (auth()->id() !== $adminUser->id)
                                        <form action="{{ route('admin.users.toggle-active', $adminUser) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="border border-rule px-3 py-1 text-xs font-semibold text-ink hover:border-forest">
                                                {{ $adminUser->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        @can('delete', $adminUser)
                                            <form
                                                action="{{ route('admin.users.destroy', $adminUser) }}"
                                                method="POST"
                                                onsubmit="return confirm('Remove this administrator account permanently?');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="border border-[#b42318]/40 px-3 py-1 text-xs font-semibold text-[#b42318] hover:bg-[#b42318] hover:text-white">
                                                    Delete
                                                </button>
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-rule px-4 py-3">
            {{ $users->links() }}
        </div>
    </div>
@endsection
