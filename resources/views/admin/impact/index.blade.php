@extends('layouts.admin')

@section('title', 'Impact Records')
@section('page_title', 'Impact Records')

@section('content')
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <p class="text-sm text-muted">
            Manage documented chronological community outreaches and featured justice-sector interventions.
        </p>
        <a href="{{ route('admin.impact.create') }}" class="inline-flex items-center justify-center bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
            + Add Impact Record
        </a>
    </div>

    <form method="GET" action="{{ route('admin.impact.index') }}" class="mt-6 flex flex-wrap items-center gap-3 border border-rule bg-white p-4">
        <label for="q" class="visually-hidden">Search impact records</label>
        <input
            type="search"
            id="q"
            name="q"
            value="{{ $search }}"
            placeholder="Search by title or location..."
            class="min-h-10 flex-1 border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest"
        >
        <label for="filter" class="visually-hidden">Filter type</label>
        <select id="filter" name="filter" class="min-h-10 border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
            <option value="all" @selected($filter === 'all')>All Active</option>
            <option value="timeline" @selected($filter === 'timeline')>Timeline Outreaches</option>
            <option value="justice" @selected($filter === 'justice')>Justice-Sector Featured</option>
            <option value="archived" @selected($filter === 'archived')>Archived</option>
        </select>
        <button type="submit" class="min-h-10 bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-deep">Filter</button>
    </form>

    <div class="mt-6 border border-rule bg-white">
        @if ($records->isEmpty())
            <div class="p-10 text-center text-sm text-muted">
                No impact records found.
            </div>
        @else
            <div tabindex="0" role="region" aria-labelledby="impact-table-caption" class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <caption id="impact-table-caption" class="visually-hidden">Documented impact records</caption>
                    <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                        <tr>
                            <th scope="col" class="px-4 py-3">Year / Type</th>
                            <th scope="col" class="px-4 py-3">Intervention</th>
                            <th scope="col" class="px-4 py-3">Documented Reach</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rule">
                        @foreach ($records as $record)
                            <tr class="hover:bg-ivory/40">
                                <td class="px-4 py-3.5 font-semibold text-forest">
                                    {{ $record->record_type === 'justice_featured' ? 'Justice Sector' : ($record->year ?? '—') }}
                                </td>
                                <th scope="row" class="px-4 py-3.5 font-normal">
                                    <p class="font-semibold text-forest">{{ $record->title }}</p>
                                    <p class="text-xs text-muted">{{ $record->location ?: $record->lga_community }}</p>
                                </th>
                                <td class="px-4 py-3.5 text-muted">{{ $record->beneficiary_figure ?: 'Not specified' }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($record->trashed())
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Archived</span>
                                    @elseif ($record->is_published)
                                        <span class="bg-gold-soft px-2.5 py-0.5 text-xs font-semibold text-forest">Published</span>
                                    @else
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Unpublished</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-2">
                                        @if ($record->trashed())
                                            <form action="{{ route('admin.impact.restore', $record->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                    Restore
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.impact.edit', $record) }}" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                Edit
                                            </a>
                                            <form
                                                action="{{ route('admin.impact.destroy', $record) }}"
                                                method="POST"
                                                onsubmit="return confirm('Archive this impact record?');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="border border-[#b42318]/40 px-3 py-1 text-xs font-semibold text-[#b42318] hover:bg-[#b42318] hover:text-white">
                                                    Archive
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-rule px-4 py-3">
                {{ $records->links() }}
            </div>
        @endif
    </div>
@endsection
