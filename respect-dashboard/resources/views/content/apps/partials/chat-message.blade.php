{{-- One chat message. Used for the first page load, for send/edit/delete answers and for the polling updates. --}}
@php
  $own = $response->from == 'admin';
  $deleted = (bool) $response->is_deleted;
  $canAct = $ticket->status == 'open' && !$deleted && auth()->user()?->can('grievances.respond');
  $quote = $response->replyTo;
  $sentAt = $response->created_at?->copy()->setTimezone($time_zone);
@endphp
{{-- data-v changes whenever the message is edited or deleted, so the page knows when to redraw it. --}}
<li class="gc-msg {{ $own ? 'gc-msg--out' : 'gc-msg--in' }} {{ $deleted ? 'gc-msg--deleted' : '' }}" id="msg-{{ $response->id }}"
  data-id="{{ $response->id }}" data-day="{{ $sentAt?->format('Y-m-d') }}" data-v="{{ $response->updated_at?->getTimestamp() }}-{{ (int) $deleted }}">
  @unless ($own)
    <span class="gc-avatar gc-avatar--sm" title="Employee"><i class="ri-user-3-line"></i></span>
  @endunless
  <div class="gc-bubble">
    @if ($canAct)
      <div class="dropdown gc-menu">
        <button type="button" class="gc-menu-btn" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="Message options">
          <i class="ri-arrow-down-s-line"></i>
        </button>
        <ul class="dropdown-menu {{ $own ? 'dropdown-menu-end' : '' }}">
          <li><button type="button" class="dropdown-item gc-reply"><i class="ri-reply-line me-2"></i>Reply</button></li>
          @if ($own)
            <li><button type="button" class="dropdown-item gc-edit"><i class="ri-edit-line me-2"></i>Edit</button></li>
            <li><button type="button" class="dropdown-item text-danger gc-delete"><i class="ri-delete-bin-line me-2"></i>Delete</button></li>
          @endif
        </ul>
      </div>
    @endif

    @if ($quote && !$deleted)
      <a href="#msg-{{ $quote->id }}" class="gc-quote">
        <span class="gc-quote-who">{{ $quote->from == 'admin' ? 'You' : 'Employee' }}</span>
        <span class="gc-quote-text">{{ $quote->is_deleted ? \App\Models\TicketResponse::DELETED_TEXT : $quote->response }}</span>
      </a>
    @endif

    @if ($deleted)
      <p class="gc-text gc-text--deleted"><i class="ri-forbid-line"></i>{{ \App\Models\TicketResponse::DELETED_TEXT }}</p>
    @else
      <p class="gc-text">{{ $response->response }}</p>
    @endif

    <div class="gc-meta" title="{{ $sentAt?->format('d M Y, H:i:s') }}">
      @if ($response->edited_at && !$deleted)<span class="gc-edited">Edited</span>@endif
      <time>{{ $sentAt?->format('H:i') }}</time>
      @if ($own && !$deleted)<i class="ri-check-double-line gc-tick" aria-label="Sent"></i>@endif
    </div>
  </div>
  @if ($own)
    <span class="gc-avatar gc-avatar--sm gc-avatar--brand" title="Factory"><i class="ri-shield-user-line"></i></span>
  @endif
</li>
