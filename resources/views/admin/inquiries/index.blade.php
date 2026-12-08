@extends('layouts.admin')

@section('title', 'Contact Inquiries')
@section('page_title', 'Contact Inquiries')

@section('content')
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <p class="text-sm text-muted">
            Public enquiries submitted through the SIBHN Contact Us form. {{ $unreadCount }} unread.
        </p>
    </div>

    <form method="GET" action="{{ route('admin.inquiries.index') }}" class="mt-6 flex flex-wrap items-center gap-3 border border-rule bg-white p-4">
        <label for="q" class="visually-hidden">Search inquiries</label>
        <input type="search" id="q" name="q" value="{{ $search }}" placeholder="Search by name, organisation, phone, or subject..." class="min-h-10 flex-1 border border-rule bg-ivory/40 px-3 py-2 text-sm">
        <label for="status" class="visually-hidden">Filter status</label>
        <select id="status" name="status" class="min-h-10 border border-rule bg-ivory/40 px-3 py-2 text-sm">
            <option value="all" @selected($status === 'all')>All Statuses</option>
            <option value="unread" @selected($status === 'unread')>Unread</option>
            <option value="read" @selected($status === 'read')>Read</option>
            <option value="resolved" @selected($status === 'resolved')>Resolved</option>
        </select>
        <button type="submit" class="min-h-10 bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-deep">Filter</button>
    </form>

    <div class="mt-6 border border-rule bg-white">
        @if ($inquiries->isEmpty())
            <div class="p-10 text-center text-sm text-muted">
                No contact inquiries found.
            </div>
        @else
            <div tabindex="0" role="region" aria-labelledby="inquiries-table-caption" class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <caption id="inquiries-table-caption" class="visually-hidden">Contact inquiries</caption>
                    <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                        <tr>
                            <th scope="col" class="px-4 py-3">Sender</th>
                            <th scope="col" class="px-4 py-3">Subject</th>
                            <th scope="col" class="px-4 py-3">Submitted</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rule">
                        @foreach ($inquiries as $inquiry)
                            <tr class="hover:bg-ivory/40 {{ $inquiry->status === 'unread' ? 'bg-gold-soft/20' : '' }}">
                                <th scope="row" class="px-4 py-3.5 font-normal">
                                    <p class="font-semibold text-forest">{{ $inquiry->full_name }}</p>
                                    <p class="text-xs text-muted">{{ $inquiry->organisation ?: $inquiry->phone }}</p>
                                </th>
                                <td class="px-4 py-3.5 text-ink">{{ $inquiry->subject }}</td>
                                <td class="px-4 py-3.5 text-xs text-muted">{{ $inquiry->created_at?->format('Y-m-d H:i') }}</td>
                                <td class="px-4 py-3.5">
                                    <span @class([
                                        'px-2.5 py-0.5 text-xs font-semibold uppercase',
                                        'bg-[#fef3f2] text-[#b42318]' => $inquiry->status === 'unread',
                                        'bg-sage text-ink' => $inquiry->status === 'read',
                                        'bg-gold-soft text-forest' => $inquiry->status === 'resolved',
                                    ])>
                                        {{ $inquiry->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('admin.inquiries.show', $inquiry) }}" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                        Open
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-rule px-4 py-3">
                {{ $inquiries->links() }}
            </div>
        @endif
    </div>
@endsection
