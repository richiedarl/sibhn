@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Administrator' : 'Add Administrator')
@section('page_title', $isEdit ? 'Edit Administrator' : 'Add Administrator')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-forest hover:underline">&larr; Back to Administrators</a>
    </div>

    <form
        action="{{ $isEdit ? route('admin.users.update', $user) : route('admin.users.store') }}"
        method="POST"
        class="max-w-2xl space-y-6 border border-rule bg-white p-6 sm:p-8"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div>
            <label for="name" class="block text-sm font-semibold text-forest">Full Name *</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-forest">Email Address *</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
        </div>

        <div>
            <label for="role" class="block text-sm font-semibold text-forest">Role *</label>
            <select id="role" name="role" required class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3 py-2 text-sm">
                <option value="editor" @selected(old('role', $user->role) === 'editor')>Content Editor (Programmes, Stories, Impact, Media, Inquiries)</option>
                <option value="super_admin" @selected(old('role', $user->role) === 'super_admin')>Super Administrator (Full Access + Settings &amp; Administrators)</option>
            </select>
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="password" class="block text-sm font-semibold text-forest">
                    {{ $isEdit ? 'New Password (leave blank to keep current)' : 'Password * (min 10 chars, letters & numbers)' }}
                </label>
                <input type="password" id="password" name="password" {{ $isEdit ? '' : 'required' }} autocomplete="new-password" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-forest">Confirm Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" {{ $isEdit ? '' : 'required' }} autocomplete="new-password" class="mt-1.5 min-h-11 w-full border border-rule px-3 py-2 text-sm">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-rule pt-6">
            <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-forest">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="h-4 w-4 accent-forest">
                <span>Account active</span>
            </label>

            <button type="submit" class="bg-forest px-6 py-3 text-sm font-semibold text-white hover:bg-forest-deep">
                {{ $isEdit ? 'Save Administrator' : 'Create Administrator' }}
            </button>
        </div>
    </form>
@endsection
