<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ContactInquiry;
use App\Services\PublicContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.contact', [
            'organisation' => PublicContentService::organisation(),
            'preselectedSubject' => (string) $request->query('subject', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot field: bots filling this hidden field are silently acknowledged without saving or logging.
        if ($request->filled('website')) {
            return redirect()
                ->route('contact')
                ->with('contact_status', 'Your message has been received. Thank you for reaching out to SIBHN.');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'organisation' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'reply_email' => ['nullable', 'email', 'max:150'],
            'subject' => ['required', 'string', 'in:Partnership & Institutional Collaboration,Volunteering,Programme Support,Community Intervention Enquiry,General Enquiry'],
            'message' => ['required', 'string', 'min:10', 'max:2500'],
        ], [
            'full_name.required' => 'Please enter your full name.',
            'phone.required' => 'Please provide a telephone number so our team can reach you.',
            'reply_email.email' => 'Please enter a valid email address if you choose to provide one.',
            'subject.required' => 'Please select a subject for your enquiry.',
            'subject.in' => 'Please choose a valid enquiry subject.',
            'message.required' => 'Please enter your message.',
            'message.min' => 'Please provide at least 10 characters in your message.',
        ]);

        if (Schema::hasTable('contact_inquiries')) {
            ContactInquiry::query()->create([
                'full_name' => $validated['full_name'],
                'organisation' => $validated['organisation'] ?? null,
                'phone' => $validated['phone'],
                'reply_email' => $validated['reply_email'] ?? null,
                'subject' => $validated['subject'],
                'message' => $validated['message'],
                'status' => ContactInquiry::STATUS_UNREAD,
            ]);
        }

        Log::info('SIBHN public contact enquiry submitted', [
            'full_name' => $validated['full_name'],
            'organisation' => $validated['organisation'] ?? null,
            'phone' => $validated['phone'],
            'reply_email' => $validated['reply_email'] ?? null,
            'subject' => $validated['subject'],
            'message_length' => mb_strlen($validated['message']),
        ]);

        $organisation = PublicContentService::organisation();
        $phoneText = collect($organisation['phones'])->pluck('display')->implode(' or ');
        $phoneSuffix = $phoneText !== '' ? ' For urgent matters, please call our office lines directly on '.$phoneText.'.' : '';

        return redirect()
            ->route('contact')
            ->with('contact_status', 'Thank you, '.$validated['full_name'].'. Your enquiry on "'.$validated['subject'].'" has been recorded.'.$phoneSuffix);
    }
}
