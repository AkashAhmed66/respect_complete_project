@extends('layouts/layoutMaster')

@section('title', 'Grievance - Responses')

@section('vendor-style')
  @vite([
    'resources/assets/vendor/libs/bootstrap-maxlength/bootstrap-maxlength.scss',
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
    'resources/assets/vendor/libs/bootstrap-maxlength/bootstrap-maxlength.js',
    'resources/assets/vendor/libs/sweetalert2/sweetalert2.js'
  ])
@endsection

@section('page-script')
  @vite('resources/assets/js/app-chat.js')
  <script>
    // close_ticket
    document.getElementById('close_ticket').addEventListener('click', function() {
      // /app/chat/close-ticket
      var ticket_id = document.getElementById('ticket_id').value;
      var formData = new FormData();
      formData.append('ticket_id', ticket_id);

      $.ajax({
          data: formData,
          url: `close-ticket/`,
          type: 'POST',
          processData: false,
          contentType: false,
          headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') // Get CSRF token from meta tag
          },
          success: function (status) {
            console.log('status', status)
          },
          error: function (err) {
            console.log('err', err)
          }
        });
    });
  </script>
@endsection

@section('content')
<div class="app-chat card overflow-hidden">
  <div class="row g-0">
    <!-- Sidebar Left -->
    <div class="col app-chat-sidebar-left app-sidebar overflow-hidden" id="app-chat-sidebar-left">
      <div class="chat-sidebar-left-user sidebar-header d-flex flex-column justify-content-center align-items-center flex-wrap px-5 pt-12">
        <div class="avatar avatar-xl avatar-online chat-sidebar-avatar">
          <img src="{{ asset('assets/img/avatars/1.png')}}" alt="Avatar" class="rounded-circle">
        </div>
        <h5 class="mt-4 mb-0">John Doe</h5>
        <span>UI/UX Designer</span>
        <i class="ri-close-line ri-24px cursor-pointer close-sidebar" data-bs-toggle="sidebar" data-overlay data-target="#app-chat-sidebar-left"></i>
      </div>
      <div class="sidebar-body px-5 pb-5">
        <div class="my-6">
          <label for="chat-sidebar-left-user-about" class="text-uppercase text-muted mb-1">About</label>
          <textarea id="chat-sidebar-left-user-about" class="form-control chat-sidebar-left-user-about" rows="3" maxlength="120">Hey there, we're just writing to let you know that you've been subscribed to a repository on GitHub.</textarea>
        </div>
        <div class="my-6">
          <p class="text-uppercase text-muted mb-1">Status</p>
          <div class="d-grid gap-2 pt-2 text-heading ms-2">
            <div class="form-check form-check-success">
              <input name="chat-user-status" class="form-check-input" type="radio" value="active" id="user-active" checked>
              <label class="form-check-label" for="user-active">Active</label>
            </div>
            <div class="form-check form-check-warning">
              <input name="chat-user-status" class="form-check-input" type="radio" value="away" id="user-away">
              <label class="form-check-label" for="user-away">Away</label>
            </div>
            <div class="form-check form-check-danger">
              <input name="chat-user-status" class="form-check-input" type="radio" value="busy" id="user-busy">
              <label class="form-check-label" for="user-busy">Do not Disturb</label>
            </div>
            <div class="form-check form-check-secondary">
              <input name="chat-user-status" class="form-check-input" type="radio" value="offline" id="user-offline">
              <label class="form-check-label" for="user-offline">Offline</label>
            </div>
          </div>
        </div>
        <div class="my-6">
          <p class="text-uppercase text-muted mb-1">Settings</p>
          <ul class="list-unstyled d-grid gap-4 ms-2 pt-2 text-heading">
            <li class="d-flex justify-content-between align-items-center">
              <div>
                <i class='ri-lock-password-line me-1 ri-22px'></i>
                <span class="align-middle">Two-step Verification</span>
              </div>
              <div class="form-check form-switch mb-0 me-1">
                <input type="checkbox" class="form-check-input" checked />
              </div>
            </li>
            <li class="d-flex justify-content-between align-items-center">
              <div>
                <i class='ri-notification-line me-1 ri-22px'></i>
                <span class="align-middle">Notification</span>
              </div>
              <div class="form-check form-switch mb-0 me-1">
                <input type="checkbox" class="form-check-input" />
              </div>
            </li>
            <li>
              <i class="ri-user-add-line me-1 ri-22px"></i>
              <span class="align-middle">Invite Friends</span>
            </li>
            <li>
              <i class="ri-delete-bin-7-line me-1 ri-22px"></i>
              <span class="align-middle">Delete Account</span>
            </li>
          </ul>
        </div>
        <div class="d-flex mt-6">
          <button class="btn btn-primary w-100" data-bs-toggle="sidebar" data-overlay data-target="#app-chat-sidebar-left">Logout<i class='ri-logout-box-r-line ri-16px ms-2'></i></button>
        </div>
      </div>
    </div>
    <!-- /Sidebar Left-->

    <!-- Chat & Contacts -->
    <div class="col app-chat-contacts app-sidebar flex-grow-0 overflow-hidden border-end" id="app-chat-contacts">
      <div class="sidebar-header h-px-75 px-5 border-bottom d-flex align-items-center">
        <div class="d-flex align-items-center me-6 me-lg-0">
          <div class="flex-shrink-0 avatar me-4" data-bs-toggle="sidebar" data-overlay="app-overlay-ex" data-target="#app-chat-sidebar-left">
            <img class="user-avatar rounded-circle cursor-pointer" src="{{ asset('images/grievance/'.$ticket->topic.'.png')}}" alt="Avatar">
          </div>
          <div class="flex-grow-1 input-group input-group-sm input-group-merge rounded-pill">
            <h5 class="mt-4">{{$ticket->topic}}</h5>
            {{-- <span class="input-group-text" id="basic-addon-search31"></span> --}}
            {{-- <input type="text" class="form-control chat-search-input" placeholder="Search..." aria-label="Search..." aria-describedby="basic-addon-search31"> --}}
          </div>
        </div>
        <i class="ri-close-line ri-24px cursor-pointer position-absolute top-50 end-0 translate-middle fs-4 d-lg-none d-block" data-overlay data-bs-toggle="sidebar" data-target="#app-chat-contacts"></i>
      </div>
      <div class="sidebar-body p-4 bg-gray-100 rounded-lg shadow-md">
        <div>
          <div>
            <img src={{'https://infinitycsr.nbm-intl.com/public/images/'.$ticket->imageUrl}} alt="Image description" class="w-100 h-100 rounded-full object-cover">
            <p class="text-sm text-gray-600 mt-1">Ticket No: {{$ticket->ticket_number}}</p>
          </div>
          <div class="mt-4">
            <h3 class="text-lg font-semibold text-gray-800">{{$ticket->title}}</h3>
            <p class="text-sm text-gray-600 mt-1">{{$ticket->details}}</p>
          </div>
        </div>
      </div>
    </div>
    <!-- /Chat contacts -->

    <!-- Chat History -->
    <div class="col app-chat-history">
      <div class="chat-history-wrapper">
        <div class="chat-history-header border-bottom">
          <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex overflow-hidden align-items-center">
              <i class="ri-menu-line ri-24px cursor-pointer d-lg-none d-block me-4" data-bs-toggle="sidebar" data-overlay data-target="#app-chat-contacts"></i>
              <div class="flex-shrink-0 avatar avatar-online">
                @if($ticket->anonymus == 0)
                  <img src="{{ asset('assets/img/avatars/3.png')}}" alt="Avatar" class="rounded-circle" data-bs-toggle="sidebar" data-overlay data-target="#app-chat-sidebar-right">
                @endif
                @if($ticket->anonymus == 1)
                  <img src="{{ $employee?->imageUrl ? 'https://infinitycsr.nbm-intl.com/public/images/'.$employee->imageUrl : asset('assets/img/avatars/3.png') }}" alt="Avatar" class="rounded-circle" data-bs-toggle="sidebar" data-overlay data-target="#app-chat-sidebar-right">
                @endif
              </div>
              <div class="chat-contact-info flex-grow-1 ms-4">
                @if($ticket->anonymus == 0)
                  <h6 class="m-0 fw-normal">Anonymous</h6>
                @endif
                @if($ticket->anonymus == 1)
                  <h6 class="m-0 fw-normal">{{$employee?->name ?? 'Unknown employee'}}</h6>
                @endif
                @if($ticket->anonymus == 0)
                  <small class="user-status text-body">Employee</small>
                @endif
                @if($ticket->anonymus == 1)
                  <small class="user-status text-body">Employee Id: {{$employee?->companyId ?? '-'}}</small>
                @endif
                
              </div>
            </div>
            <div class="d-flex align-items-center">
              <i class="ri-search-line ri-20px cursor-pointer d-sm-inline-flex d-none me-1 btn btn-sm btn-text-secondary btn-icon rounded-pill"></i>
              <div class="d-flex align-items-center">
                <form method="post" action="{{route('close-ticket')}}">
                  @csrf
                  <input type='hidden' id='ticket_id' name='ticket_id' value={{$ticket->id}}>
                  @if ($ticket->status == 'open')
                    <button type='submit' id='close_ticket' class="btn btn-primary d-flex send-msg-btn">
                      <span class="align-middle">Close Ticket</span>
                      <i class="ri-close-line ri-16px ms-md-2 ms-0"></i>
                    </button>
                  @endif
                </form>
              </div>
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
        <div class="chat-history-footer">
          {{-- Shown while replying to or editing a message --}}
          <div class="chat-compose-context d-none align-items-center mb-1 px-3 py-2 rounded">
            <div class="flex-grow-1 overflow-hidden">
              <small class="fw-medium d-block chat-compose-title"></small>
              <small class="d-block text-truncate chat-compose-text"></small>
            </div>
            <button type="button" class="btn btn-sm btn-icon rounded-pill chat-compose-cancel" aria-label="Cancel"><i class="ri-close-line ri-18px"></i></button>
          </div>
          <form class="form-send-message d-flex justify-content-between align-items-center ">
            <input type="hidden" id="ticket_status" value="{{ $ticket->status }}">
            <input class="form-control message-input me-4 shadow-none" placeholder="Type your message here..." id='massege'>
            <div class="message-actions d-flex align-items-center">
              <i class="btn btn-sm btn-text-secondary btn-icon rounded-pill speech-to-text ri-mic-line ri-20px cursor-pointer text-heading"></i>
              <label for="attach-doc" class="form-label mb-0">
                <i class="ri-attachment-2 ri-20px cursor-pointer btn btn-sm btn-text-secondary btn-icon rounded-pill me-2 ms-1 text-heading"></i>
                <input type="file" id="attach-doc" hidden>
              </label>
              @if ($ticket->status == 'open')
                <button class="btn btn-primary d-flex send-msg-btn">
                  <span class="align-middle">Send</span>
                  <i class="ri-send-plane-line ri-16px ms-md-2 ms-0"></i>
                </button>
              @endif
            </div>
          </form>
        </div>
      </div>
    </div>
    <!-- /Chat History -->

    <div class="app-overlay"></div>
  </div>
</div>
@endsection
