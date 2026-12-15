@extends('layouts/layoutMaster')

@section('title', 'Grievance - Responses')

@section('vendor-style')
  @vite([
    'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'
  ])
@endsection

@section('page-style')
  @vite('resources/assets/vendor/scss/pages/app-chat.scss')
  <style>
    /* WhatsApp-style message menu: a chevron that appears on hover */
    .chat-message-text .chat-message-menu { position: absolute; top: .15rem; right: .25rem; opacity: 0; transition: opacity .15s; }
    .chat-message-text:hover .chat-message-menu,
    .chat-message-menu.show,
    .chat-message-menu:focus-within { opacity: 1; }
    .chat-message-text:has(.chat-message-menu) { padding-right: 2rem !important; }
    .chat-message-menu .btn { color: inherit; background: transparent; }
    @media (hover: none) { .chat-message-text .chat-message-menu { opacity: .7; } }
    .chat-quote { border-left: 3px solid currentColor; padding: .25rem .5rem; border-radius: .375rem; background: rgba(0, 0, 0, .08); color: inherit; }
    .chat-message-right .chat-quote { background: rgba(255, 255, 255, .18); }
    /* Reply/edit bar floats above the input so the fixed-height chat body does not overflow */
    .chat-history-footer { position: relative; }
    .chat-compose-context { position: absolute; left: 0; right: 0; bottom: 100%; z-index: 2; border-left: 4px solid var(--bs-primary); background: var(--bs-paper-bg, #fff); box-shadow: 0 -.25rem .75rem rgba(0, 0, 0, .08); }
    .chat-history-wrapper:has(.chat-compose-context:not(.d-none)) .chat-history { padding-bottom: 4rem; }
    .chat-message.chat-highlight .chat-message-text { box-shadow: 0 0 0 3px rgba(var(--bs-primary-rgb), .35); }
  </style>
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
  $anonymous = (int) $ticket->anonymus === 0;
  $canRespond = auth()->user()?->can('grievances.respond');
  $isOpen = $ticket->status == 'open';
@endphp
<div class="app-chat card overflow-hidden">
  <div class="row g-0">
    <!-- Ticket details -->
    <div class="col app-chat-contacts app-sidebar flex-grow-0 overflow-hidden border-end" id="app-chat-contacts">
      <div class="sidebar-header h-px-75 px-5 border-bottom d-flex align-items-center">
        <div class="d-flex align-items-center me-6 me-lg-0">
          <div class="flex-shrink-0 avatar me-4">
            <img class="user-avatar rounded-circle" src="{{ asset('images/grievance/'.rawurlencode((string) $ticket->topic).'.png') }}" alt="">
          </div>
          <div class="flex-grow-1">
            <h5 class="mt-4">{{ $ticket->topic }}</h5>
          </div>
        </div>
        <i class="ri-close-line ri-24px cursor-pointer position-absolute top-50 end-0 translate-middle fs-4 d-lg-none d-block" data-overlay data-bs-toggle="sidebar" data-target="#app-chat-contacts"></i>
      </div>
      <div class="sidebar-body p-4 bg-gray-100 rounded-lg shadow-md">
        <div>
          <div>
            @if ($ticket->imageUrl)
              <img src="{{ asset('images/'.rawurlencode((string) $ticket->imageUrl)) }}" alt="Grievance picture" class="w-100 h-100 rounded-full object-cover">
            @endif
            <p class="text-sm text-gray-600 mt-1">Ticket No: {{ $ticket->ticket_number }}</p>
          </div>
          <div class="mt-4">
            <h3 class="text-lg font-semibold text-gray-800">{{ $ticket->title }}</h3>
            <p class="text-sm text-gray-600 mt-1" style="white-space: pre-wrap;">{{ $ticket->details }}</p>
          </div>
        </div>
      </div>
    </div>
    <!-- /Ticket details -->

    <!-- Chat History -->
    <div class="col app-chat-history">
      <div class="chat-history-wrapper">
        <div class="chat-history-header border-bottom">
          <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex overflow-hidden align-items-center">
              <i class="ri-menu-line ri-24px cursor-pointer d-lg-none d-block me-4" data-bs-toggle="sidebar" data-overlay data-target="#app-chat-contacts"></i>
              <div class="flex-shrink-0 avatar">
                @if ($anonymous)
                  <span class="avatar-initial rounded-circle bg-label-secondary"><i class="ri-user-line"></i></span>
                @else
                  <img src="{{ $employee?->imageUrl ? asset('images/'.rawurlencode((string) $employee->imageUrl)) : asset('images/user.jpg') }}" alt="" class="rounded-circle">
                @endif
              </div>
              <div class="chat-contact-info flex-grow-1 ms-4">
                @if ($anonymous)
                  <h6 class="m-0 fw-normal">Anonymous</h6>
                  <small class="user-status text-body">Employee</small>
                @else
                  <h6 class="m-0 fw-normal">{{ $employee?->name ?? 'Unknown employee' }}</h6>
                  <small class="user-status text-body">Employee Id: {{ $employee?->companyId ?? '-' }}</small>
                @endif
              </div>
            </div>
            <div class="d-flex align-items-center">
              <input type="hidden" id="ticket_id" value="{{ $ticket->id }}">
              <input type="hidden" id="ticket_status" value="{{ $ticket->status }}">
              @if ($isOpen && $canRespond)
                <form method="post" action="{{ route('close-ticket') }}" id="close-ticket-form">
                  @csrf
                  <input type="hidden" name="ticket_id" value="{{ $ticket->id }}">
                  <button type="submit" id="close_ticket" class="btn btn-primary d-flex">
                    <span class="align-middle">Close Ticket</span>
                    <i class="ri-close-line ri-16px ms-md-2 ms-0"></i>
                  </button>
                </form>
              @elseif (! $isOpen)
                <span class="badge rounded-pill bg-label-secondary">Closed</span>
              @endif
            </div>
          </div>
        </div>
        <div class="chat-history-body">
          <ul class="list-unstyled chat-history">
            @foreach ($responses as $response)
              @include('content.apps.partials.chat-message')
            @endforeach
          </ul>
        </div>
        <!-- Chat message form -->
        @if ($canRespond)
        <div class="chat-history-footer">
          {{-- Shown while replying to or editing a message --}}
          <div class="chat-compose-context d-none align-items-center mb-1 px-3 py-2 rounded">
            <div class="flex-grow-1 overflow-hidden">
              <small class="fw-medium d-block chat-compose-title"></small>
              <small class="d-block text-truncate chat-compose-text"></small>
            </div>
            <button type="button" class="btn btn-sm btn-icon rounded-pill chat-compose-cancel" aria-label="Cancel"><i class="ri-close-line ri-18px"></i></button>
          </div>
          <form class="form-send-message d-flex justify-content-between align-items-center">
            <input class="form-control message-input me-4 shadow-none" id="chat-message-input" aria-label="Message" maxlength="1000" autocomplete="off"
              placeholder="{{ $isOpen ? 'Type your message here...' : 'This ticket is closed.' }}" @disabled(! $isOpen)>
            @if ($isOpen)
              <div class="message-actions d-flex align-items-center">
                <button type="button" class="btn btn-sm btn-text-secondary btn-icon rounded-pill speech-to-text me-2 text-heading" aria-label="Dictate"><i class="ri-mic-line ri-20px"></i></button>
                <button type="submit" class="btn btn-primary d-flex send-msg-btn">
                  <span class="align-middle">Send</span>
                  <i class="ri-send-plane-line ri-16px ms-md-2 ms-0"></i>
                </button>
              </div>
            @endif
          </form>
        </div>
        @endif
      </div>
    </div>
    <!-- /Chat History -->

    <div class="app-overlay"></div>
  </div>
</div>
@endsection
