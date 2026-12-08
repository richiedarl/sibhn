@extends('layouts.app')

@section('title', 'Contact Us | Social Impact for Better Humanity Network (SIBHN)')
@section('meta_description', 'Contact Social Impact for Better Humanity Network (SIBHN) at our Umuahia, Abia State offices, call 0803 477 4609 or 0806 350 7043, or send an enquiry online.')

@section('content')
    @php
        $subjects = [
            'Partnership & Institutional Collaboration',
            'Volunteering',
            'Programme Support',
            'Community Intervention Enquiry',
            'General Enquiry',
        ];
        $selectedSubject = old('subject', in_array($preselectedSubject, $subjects, true) ? $preselectedSubject : '');
    @endphp

    {{-- Elegant Light Architectural Typographic Masthead on Soft Sage --}}
    <section class="sibhn-surface-sage border-b-2 border-forest">
        <div class="editorial-container pb-12 pt-10 sm:pb-14 sm:pt-14">
            <x-breadcrumbs
                tone="dark"
                :items="[
                    ['label' => 'Home', 'url' => route('home')],
                    ['label' => 'Contact Us'],
                ]"
            />
            <div class="mt-6 grid items-end gap-8 border-t border-forest/20 pt-8 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <p class="hero-enter eyebrow text-gold-deep" style="--hero-delay: 0ms;">Contact SIBHN</p>
                    <h1 class="hero-enter heading-display mt-3 text-forest" style="--hero-delay: 60ms;">
                        Connect With Our Offices in Umuahia.
                    </h1>
                    <p class="hero-enter mt-4 max-w-2xl text-base leading-relaxed text-ink/80 sm:text-lg" style="--hero-delay: 120ms;">
                        We welcome enquiries from development partners, government agencies, volunteers, schools, and community stakeholders.
                    </p>
                </div>

                <div class="hero-enter lg:col-span-5 lg:border-l lg:border-forest/20 lg:pl-8" style="--hero-delay: 150ms;">
                    <p class="eyebrow text-forest">Direct Telephone Lines</p>
                    <ul class="mt-2.5 flex flex-wrap gap-x-6 gap-y-2">
                        @foreach ($organisation['phones'] as $phone)
                            <li>
                                <a href="{{ $phone['href'] }}" class="font-editorial text-xl font-bold text-forest underline decoration-gold underline-offset-4 transition-colors hover:text-gold-deep">
                                    {{ $phone['display'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-2 text-xs text-muted">
                        Reg. No. {{ $organisation['registration_number'] }} · Umuahia, Abia State, Nigeria
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="sibhn-surface-ivory sibhn-dot-surface">
        <div class="editorial-container py-16 sm:py-20">
            <div class="grid gap-12 lg:grid-cols-12">
                {{-- Contact Information --}}
                <div data-reveal="up" class="space-y-8 lg:col-span-5">
                    <div>
                        <p class="eyebrow text-gold-deep">Office Addresses &amp; Telephone</p>
                        <h2 class="heading-sub mt-2 text-forest">Direct Channels</h2>
                        <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">
                            {{ $organisation['name'] }} ({{ $organisation['acronym'] }}) operates from two offices in Umuahia, Abia State, Nigeria (Registration No. {{ $organisation['registration_number'] }}).
                        </p>
                    </div>

                    <div class="sibhn-card divide-y divide-rule overflow-hidden bg-white">
                        @foreach ($organisation['offices'] as $office)
                            <div class="p-6">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-gold-deep">{{ $office['label'] }}</h3>
                                <p class="mt-2 text-base font-medium leading-relaxed text-ink">
                                    {{ $office['address'] }}
                                </p>
                            </div>
                        @endforeach

                        <div class="p-6">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-forest">Telephone Lines</h3>
                            <ul class="mt-2 space-y-2">
                                @foreach ($organisation['phones'] as $phone)
                                    <li>
                                        <a href="{{ $phone['href'] }}" class="text-lg font-semibold text-forest underline decoration-gold underline-offset-4 transition-colors hover:text-gold-deep">
                                            {{ $phone['display'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <div class="rounded-r-sm border border-rule border-l-4 border-l-gold bg-sand p-5 text-sm leading-relaxed text-ink/85">
                        <p class="font-semibold text-forest">Note on Official Correspondence</p>
                        <p class="mt-1">
                            You may submit an enquiry using the form alongside or speak directly with our team via the telephone numbers listed above.
                        </p>
                    </div>
                </div>

                {{-- Contact Form --}}
                <div data-reveal="up" data-reveal-delay="80" class="lg:col-span-7">
                    <div class="sibhn-card border-t-4 border-t-forest bg-white p-7 sm:p-10">
                        <h2 id="contact-form-heading" class="heading-sub text-forest">Send an Enquiry</h2>
                        <p class="mt-2 text-sm text-muted">
                            Fields marked with <span class="font-semibold text-forest" aria-hidden="true">*</span><span class="visually-hidden">an asterisk</span> are required.
                        </p>

                        @if (session('contact_status'))
                            <div role="status" class="mt-6 rounded-r-sm border-l-4 border-forest bg-sage p-4 text-sm leading-relaxed text-forest">
                                {{ session('contact_status') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div role="alert" class="mt-6 border-l-4 border-[#b42318] bg-[#fef3f2] p-4 text-sm text-[#7a271a]">
                                <p class="font-semibold">Please review the following before submitting:</p>
                                <ul class="mt-2 list-disc space-y-1 pl-5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form
                            action="{{ route('contact.store') }}"
                            method="POST"
                            aria-labelledby="contact-form-heading"
                            class="mt-7 space-y-6"
                        >
                            @csrf

                            {{-- Honeypot anti-spam field hidden from assistive tech and keyboard focus --}}
                            <div class="visually-hidden" aria-hidden="true">
                                <label for="website">Leave this field blank</label>
                                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="full_name" class="text-sm font-semibold text-forest">
                                    Full name <span class="text-[#b42318]" aria-hidden="true">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="full_name"
                                    name="full_name"
                                    value="{{ old('full_name') }}"
                                    autocomplete="name"
                                    required
                                    maxlength="120"
                                    @error('full_name') aria-invalid="true" aria-describedby="full_name_error" @enderror
                                    class="sibhn-field min-h-12 w-full rounded-sm border border-rule bg-ivory/45 px-3.5 py-2.5 text-ink transition-colors placeholder:text-muted/70 focus:border-forest focus:bg-white"
                                >
                                @error('full_name')
                                    <p id="full_name_error" class="text-xs font-medium text-[#b42318]">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="organisation" class="text-sm font-semibold text-forest">
                                    Organisation or Institution <span class="font-normal text-muted">(Optional)</span>
                                </label>
                                <input
                                    type="text"
                                    id="organisation"
                                    name="organisation"
                                    value="{{ old('organisation') }}"
                                    autocomplete="organization"
                                    maxlength="150"
                                    @error('organisation') aria-invalid="true" aria-describedby="organisation_error" @enderror
                                    class="sibhn-field min-h-12 w-full rounded-sm border border-rule bg-ivory/45 px-3.5 py-2.5 text-ink transition-colors placeholder:text-muted/70 focus:border-forest focus:bg-white"
                                >
                                @error('organisation')
                                    <p id="organisation_error" class="text-xs font-medium text-[#b42318]">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="phone" class="text-sm font-semibold text-forest">
                                    Telephone number <span class="text-[#b42318]" aria-hidden="true">*</span>
                                </label>
                                <span id="phone_hint" class="text-xs text-muted">Provide a phone number where our team can reach you.</span>
                                <input
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    value="{{ old('phone') }}"
                                    autocomplete="tel"
                                    inputmode="tel"
                                    required
                                    maxlength="40"
                                    aria-describedby="phone_hint @error('phone') phone_error @enderror"
                                    @error('phone') aria-invalid="true" @enderror
                                    class="sibhn-field min-h-12 w-full rounded-sm border border-rule bg-ivory/45 px-3.5 py-2.5 text-ink transition-colors placeholder:text-muted/70 focus:border-forest focus:bg-white"
                                >
                                @error('phone')
                                    <p id="phone_error" class="text-xs font-medium text-[#b42318]">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="reply_email" class="text-sm font-semibold text-forest">
                                    Your email address <span class="font-normal text-muted">(Optional)</span>
                                </label>
                                <input
                                    type="email"
                                    id="reply_email"
                                    name="reply_email"
                                    value="{{ old('reply_email') }}"
                                    autocomplete="email"
                                    autocorrect="off"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    maxlength="150"
                                    @error('reply_email') aria-invalid="true" aria-describedby="reply_email_error" @enderror
                                    class="sibhn-field min-h-12 w-full rounded-sm border border-rule bg-ivory/45 px-3.5 py-2.5 text-ink transition-colors placeholder:text-muted/70 focus:border-forest focus:bg-white"
                                >
                                @error('reply_email')
                                    <p id="reply_email_error" class="text-xs font-medium text-[#b42318]">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="subject" class="text-sm font-semibold text-forest">
                                    Subject <span class="text-[#b42318]" aria-hidden="true">*</span>
                                </label>
                                <select
                                    id="subject"
                                    name="subject"
                                    required
                                    @error('subject') aria-invalid="true" aria-describedby="subject_error" @enderror
                                    class="sibhn-field min-h-12 w-full rounded-sm border border-rule bg-ivory/45 px-3.5 py-2.5 text-ink transition-colors focus:border-forest focus:bg-white"
                                >
                                    <option value="">Select an enquiry subject</option>
                                    @foreach ($subjects as $subjectOption)
                                        <option value="{{ $subjectOption }}" @selected($selectedSubject === $subjectOption)>
                                            {{ $subjectOption }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('subject')
                                    <p id="subject_error" class="text-xs font-medium text-[#b42318]">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="message" class="text-sm font-semibold text-forest">
                                    Message <span class="text-[#b42318]" aria-hidden="true">*</span>
                                </label>
                                <span id="message_hint" class="text-xs text-muted">Include relevant community details, partnership scope, or availability (minimum 10 characters).</span>
                                <textarea
                                    id="message"
                                    name="message"
                                    rows="5"
                                    required
                                    minlength="10"
                                    maxlength="2500"
                                    aria-describedby="message_hint @error('message') message_error @enderror"
                                    @error('message') aria-invalid="true" @enderror
                                    class="sibhn-field w-full rounded-sm border border-rule bg-ivory/45 px-3.5 py-3 text-ink transition-colors focus:border-forest focus:bg-white"
                                >{{ old('message') }}</textarea>
                                @error('message')
                                    <p id="message_error" class="text-xs font-medium text-[#b42318]">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="pt-2">
                                <x-button type="submit" variant="forest" size="lg" class="w-full sm:w-auto">
                                    <span>Submit Enquiry</span>
                                    <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                                </x-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
