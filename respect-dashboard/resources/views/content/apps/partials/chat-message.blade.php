{{-- One chat message. Used for the initial page and for AJAX send/edit/delete. --}}
@php
  $own = $response->from == 'admin';
  $deleted = (bool) $response->is_deleted;
  $canAct = $ticket->status == 'open' && !$deleted && auth()->user()?->can('grievances.respond');
  $quote = $response->replyTo;
@endphp
<li class="chat-message {{ $own ? 'chat-message-right' : '' }}" id="msg-{{ $response->id }}" data-id="{{ $response->id }}">
  <div class="d-flex overflow-hidden">
    @unless ($own)
      <div class="user-avatar flex-shrink-0 me-4">
        <div class="avatar avatar-sm">
          <span class="avatar-initial rounded-circle bg-label-secondary" title="Employee"><i class="ri-user-line"></i></span>
        </div>
      </div>
    @endunless
    <div class="chat-message-wrapper flex-grow-1">
      <div class="chat-message-text position-relative">
        @if ($canAct)
          <div class="dropdown chat-message-menu">
            <button type="button" class="btn btn-sm btn-icon rounded-pill p-0" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Message options">
              <i class="ri-arrow-down-s-line ri-18px"></i>
            </button>
            <ul class="dropdown-menu {{ $own ? 'dropdown-menu-end' : '' }}">
              <li><button type="button" class="dropdown-item chat-reply"><i class="ri-reply-line me-2"></i>Reply</button></li>
              @if ($own)
                <li><button type="button" class="dropdown-item chat-edit"><i class="ri-edit-line me-2"></i>Edit</button></li>
                <li><button type="button" class="dropdown-item text-danger chat-delete"><i class="ri-delete-bin-line me-2"></i>Delete</button></li>
              @endif
            </ul>
          </div>
        @endif

        @if ($quote && !$deleted)
          <a href="#msg-{{ $quote->id }}" class="chat-quote d-block mb-1 text-decoration-none">
            <small class="fw-medium d-block">{{ $quote->from == 'admin' ? 'You' : 'Employee' }}</small>
            <small class="d-block text-truncate">{{ $quote->is_deleted ? \App\Models\TicketResponse::DELETED_TEXT : $quote->response }}</small>
          </a>
        @endif

        @if ($deleted)
          <p class="mb-0 fst-italic opacity-75"><i class="ri-forbid-line me-1"></i>{{ \App\Models\TicketResponse::DELETED_TEXT }}</p>
        @else
          <p class="mb-0 text-break chat-text" style="white-space: pre-wrap;">{{ $response->response }}</p>
        @endif
      </div>
      <div class="{{ $own ? 'text-end' : '' }} text-muted mt-1">
        @if ($own)
          <i class="ri-check-double-line ri-14px text-success me-1"></i>
        @endif
        @if ($response->edited_at && !$deleted)
          <small class="me-1 fst-italic">Edited</small>
        @endif
        <small>{{ $response->created_at?->setTimezone($time_zone)->format('Y-m-d H:i:s') }}</small>
      </div>
    </div>
    @if ($own)
      <div class="user-avatar flex-shrink-0 ms-4">
        <div class="avatar avatar-sm">
          <span class="avatar-initial rounded-circle bg-label-primary" title="Factory"><i class="ri-shield-user-line"></i></span>
        </div>
      </div>
    @endif
  </div>
</li>
