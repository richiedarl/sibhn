@extends('layouts.admin')

@section('title', 'Inquiry Details')
@section('page_title', 'Contact Inquiry Details')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.inquiries.index') }}" class="text-sm font-semibold text-forest hover:underline">&larr; Back to Contact Inquiries</a>
    </div>

    <div class="grid gap-8 lg:grid-cols-12">
        <article class="border border-rule bg-white p-6 sm:p-8 lg:col-span-8">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rule pb-5">
                <div>
                    <p class="eyebrow text-gold-deep">{{ $inquiry->subject }}</p>
                    <h2 class="heading-sub mt-1 text-forest">{{ $inquiry->full_name }}</h2>
                    @if ($inquiry->organisation)
                        <p class="text-sm text-muted">{{ $inquiry->organisation }}</p>
                    @endif
                </div>
                <span @class([
                    'px-3 py-1 text-xs font-semibold uppercase',
                    'bg-[#fef3f2] text-[#b42318]' => $inquiry->status === 'unread',
                    'bg-sage text-ink' => $inquiry->status === 'read',
                    'bg-gold-soft text-forest' => $inquiry->status === 'resolved',
                ])>
                    {{ $inquiry->status }}
                </span>
            </div>

            <div class="mt-6 whitespace-pre-line text-base leading-relaxed text-ink">
                {{ $inquiry->message }}
            </div>
        </article>

        <aside class="space-y-6 lg:col-span-4">
            <div class="border border-rule bg-white p-6">
                <h3 class="text-sm font-bold uppercase tracking-wider text-forest">Sender Details</h3>
                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="text-xs uppercase text-muted">Telephone</dt>
                        <dd class="mt-0.5 font-semibold text-forest">{{ $inquiry->phone ?: 'Not provided' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase text-muted">Reply Email</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $inquiry->reply_email ?: 'Not provided' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase text-muted">Submitted</dt>
                        <dd class="mt-0.5 text-muted">{{ $inquiry->created_at?->format('M j, Y · H:i') }}</dd>
                    </div>
                    @if ($inquiry->resolved_at)
                        <div>
                            <dt class="text-xs uppercase text-muted">Resolved</dt>
                            <dd class="mt-0.5 text-muted">{{ $inquiry->resolved_at->format('M j, Y · H:i') }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="border border-rule bg-white p-6 space-y-3">
                <h3 class="text-sm font-bold uppercase tracking-wider text-forest">Update Status</h3>
                <form action="{{ route('admin.inquiries.status', $inquiry) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="resolved">
                    <button type="submit" class="w-full bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
                        Mark as Resolved
                    </button>
                </form>

                <form action="{{ route('admin.inquiries.status', $inquiry) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="unread">
                    <button type="submit" class="w-full border border-rule px-4 py-2 text-xs font-semibold text-ink hover:border-forest">
                        Mark as Unread
                    </button>
                </form>

                @can('delete', $inquiry)
                    <form
                        action="{{ route('admin.inquiries.destroy', $inquiry) }}"
                        method="POST"
                        onsubmit="return confirm('Delete this inquiry record?');"
                        class="pt-2 border-t border-rule"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full border border-[#b42318]/40 px-4 py-2 text-xs font-semibold text-[#b42318] hover:bg-[#b42318] hover:text-white">
                            Delete Inquiry
                        </button>
                    </form>
                @endcan
            </div>
        </aside>
    </div>
@endsection
