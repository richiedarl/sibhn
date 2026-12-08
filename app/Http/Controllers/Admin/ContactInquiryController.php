<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactInquiryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ContactInquiry::class);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');

        $query = ContactInquiry::query();

        if (in_array($status, [
            ContactInquiry::STATUS_UNREAD,
            ContactInquiry::STATUS_READ,
            ContactInquiry::STATUS_RESOLVED,
        ], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('organisation', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $inquiries = $query->latest()->paginate(15)->withQueryString();

        return view('admin.inquiries.index', [
            'inquiries' => $inquiries,
            'search' => $search,
            'status' => $status,
            'unreadCount' => ContactInquiry::query()->where('status', ContactInquiry::STATUS_UNREAD)->count(),
        ]);
    }

    public function show(ContactInquiry $inquiry): View
    {
        Gate::authorize('view', $inquiry);

        $inquiry->markAsRead();

        return view('admin.inquiries.show', [
            'inquiry' => $inquiry,
        ]);
    }

    public function updateStatus(Request $request, ContactInquiry $inquiry): RedirectResponse
    {
        Gate::authorize('update', $inquiry);

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                ContactInquiry::STATUS_UNREAD,
                ContactInquiry::STATUS_READ,
                ContactInquiry::STATUS_RESOLVED,
            ])],
        ]);

        match ($validated['status']) {
            ContactInquiry::STATUS_UNREAD => $inquiry->markAsUnread(),
            ContactInquiry::STATUS_READ => $inquiry->forceFill([
                'status' => ContactInquiry::STATUS_READ,
                'read_at' => $inquiry->read_at ?? now(),
                'resolved_at' => null,
            ])->save(),
            ContactInquiry::STATUS_RESOLVED => $inquiry->markAsResolved(),
        };

        return back()->with('status', "Inquiry marked as {$validated['status']}.");
    }

    public function destroy(ContactInquiry $inquiry): RedirectResponse
    {
        Gate::authorize('delete', $inquiry);

        $inquiry->delete();

        return redirect()
            ->route('admin.inquiries.index')
            ->with('status', 'Inquiry removed.');
    }
}
