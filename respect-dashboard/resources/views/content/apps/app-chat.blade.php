@extends('layouts/layoutMaster')

@section('title', 'Grievance - Responses')

@section('vendor-style')
  @vite([
    'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
  ])
@endsection

@section('page-style')
  @vite('resources/assets/vendor/scss/pages/grievance-chat.scss')
@endsection

@section('vendor-script')
  @vite([
    'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
  ])
@endsection

@section('page-script')
  @vite('resources/assets/js/app-chat.js')
@endsection

@section('content')
@php
  $anonymous = $ticket->isAnonymous();
  $canRespond = auth()->user()?->can('grievances.respond');
  $isOpen = $ticket->status == 'open';
  $created = $ticket->created_at?->copy()->setTimezone($time_zone);
  $evidence = $ticket->imageUrl ? Helper::imageUrl($ticket->imageUrl) : null;
@endphp
<div class="card gc" id="gc"
  data-poll-url="{{ route('app-chat.messages', ['ticket' => \Illuminate\Support\Facades\Crypt::encryptString((string) $ticket->id)]) }}"
  data-server-time="{{ $serverTime }}"
  data-today="{{ now($time_zone)->format('Y-m-d') }}"
  data-yesterday="{{ now($time_zone)->subDay()->format('Y-m-d') }}">

  <!-- Ticket details -->
  <aside class="gc-info" id="gc-info" aria-label="Ticket details">
    <div class="gc-info-head">
      <span class="gc-topic-icon">
        <img src="{{ asset('images/grievance/'.rawurlencode((string) $ticket->topic).'.png') }}" alt="" onerror="this.replaceWith(Object.assign(document.createElement('i'), {className: 'ri-feedback-line'}))">
      </span>
      <div class="min-w-0">
        <h5 class="gc-info-topic">{{ $ticket->topic }}</h5>
        <span class="gc-pill {{ $isOpen ? 'gc-pill--open' : 'gc-pill--closed' }}" id="gc-status-pill">{{ $isOpen ? 'Open' : 'Closed' }}</span>
      </div>
      <button type="button" class="gc-icon-btn gc-info-close d-lg-none" data-gc-toggle-info aria-label="Close details"><i class="ri-close-line"></i></button>
    </div>

    <div class="gc-info-body">
      <h6 class="gc-info-title">{{ $ticket->title }}</h6>
      @if (filled($ticket->details_html))
        {{-- Cleaned by App\Support\Text\RichText when it was saved: a small fixed set of tags, safe to print as it is. --}}
        <div class="gc-info-details gc-rich">{!! \App\Support\Text\RichText::forDisplay($ticket->details_html, fn ($file) => \App\Helpers\Helpers::imageUrl($file)) !!}</div>
      @else
        <p class="gc-info-details">{{ $ticket->details }}</p>
      @endif

      @if ($evidence)
        <a href="{{ $evidence }}" target="_blank" rel="noopener" class="gc-evidence" title="Open the picture">
          <img src="{{ $evidence }}" alt="Picture sent with the grievance" loading="lazy">
          <span><i class="ri-external-link-line"></i>Open picture</span>
        </a>
      @endif

      <dl class="gc-facts">
        <div><dt>Ticket no.</dt><dd>{{ $ticket->ticket_number }}</dd></div>
        <div><dt>Raised</dt><dd>{{ $created?->format('d M Y, H:i') ?? '-' }}</dd></div>
        <div><dt>Raised by</dt><dd>{{ $anonymous ? 'Anonymous' : ($employee?->name ?? 'Unknown employee') }}</dd></div>
        @unless ($anonymous)
          <div><dt>Employee ID</dt><dd>{{ $employee?->companyId ?? '-' }}</dd></div>
        @endunless
      </dl>
    </div>
  </aside>
  <div class="gc-backdrop" data-gc-toggle-info></div>
  <!-- /Ticket details -->

  <!-- Conversation -->
  <section class="gc-main" aria-label="Conversation">
    <header class="gc-head">
      <button type="button" class="gc-icon-btn d-lg-none" data-gc-toggle-info aria-label="Ticket details"><i class="ri-information-line"></i></button>
      @if ($anonymous)
        <span class="gc-avatar"><i class="ri-user-3-line"></i></span>
      @else
        <img class="gc-avatar gc-avatar--photo" src="{{ Helper::imageUrl($employee?->imageUrl, 'user.jpg') }}" alt="">
      @endif
      <div class="gc-head-who">
        <h6>{{ $anonymous ? 'Anonymous' : ($employee?->name ?? 'Unknown employee') }}</h6>
        <small>{{ $anonymous ? 'Employee' : 'Employee ID: '.($employee?->companyId ?? '-') }}</small>
      </div>

      <span class="gc-live" id="gc-live" data-state="live" title="This conversation refreshes by itself">
        <i class="gc-live-dot"></i><span class="gc-live-text">Live</span>
      </span>

      <input type="hidden" id="ticket_id" value="{{ $ticket->id }}">
      <input type="hidden" id="ticket_status" value="{{ $ticket->status }}">
      @if ($isOpen && $canRespond)
        <form method="post" action="{{ route('close-ticket') }}" id="close-ticket-form" class="m-0">
          @csrf
          <input type="hidden" name="ticket_id" value="{{ $ticket->id }}">
          <button type="submit" id="close_ticket" class="btn btn-sm btn-outline-secondary gc-close-btn">
            <i class="ri-checkbox-circle-line me-1"></i><span>Close ticket</span>
          </button>
        </form>
      @endif
    </header>

    <div class="gc-body-wrap">
    <div class="gc-body" id="gc-body">
      <ul class="gc-list" id="gc-list">
        @foreach ($responses as $response)
          @include('content.apps.partials.chat-message')
        @endforeach
      </ul>
      <div class="gc-empty {{ $responses->isEmpty() ? '' : 'd-none' }}" id="gc-empty">
        <i class="ri-chat-smile-3-line"></i>
        <strong>No messages yet</strong>
        <span>{{ $canRespond ? 'Write the first reply below. The employee is notified on their phone.' : 'Replies will show up here.' }}</span>
      </div>
    </div>
      <button type="button" class="gc-jump d-none" id="gc-jump"><i class="ri-arrow-down-line"></i><span>New messages</span></button>
    </div>

    <div class="gc-closed-note {{ $isOpen ? 'd-none' : '' }}" id="gc-closed-note">
      <i class="ri-lock-line"></i> This ticket is closed. The conversation can no longer be changed.
    </div>

    @if ($canRespond)
      <footer class="gc-composer {{ $isOpen ? '' : 'd-none' }}" id="gc-composer">
        {{-- Shown while replying to or editing a message --}}
        <div class="gc-context d-none">
          <i class="gc-context-icon ri-reply-line"></i>
          <div class="min-w-0">
            <strong class="gc-context-title"></strong>
            <span class="gc-context-text"></span>
          </div>
          <button type="button" class="gc-icon-btn gc-context-cancel" aria-label="Cancel"><i class="ri-close-line"></i></button>
        </div>
        <form class="gc-form form-send-message">
          <div class="gc-input-wrap">
            <textarea class="gc-input" id="chat-message-input" rows="1" maxlength="1000" aria-label="Message" autocomplete="off"
              placeholder="Write a reply…" @disabled(! $isOpen)></textarea>
            <span class="gc-count d-none" id="gc-count"></span>
          </div>
          <button type="submit" class="gc-send send-msg-btn" aria-label="Send"><i class="ri-send-plane-2-fill"></i></button>
        </form>
        <p class="gc-hint"><kbd>Enter</kbd> to send &middot; <kbd>Shift</kbd> + <kbd>Enter</kbd> for a new line</p>
      </footer>
    @endif
  </section>
  <!-- /Conversation -->
</div>
@endsection
