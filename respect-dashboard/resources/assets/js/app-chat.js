/**
 * Grievance conversation (content/apps/app-chat.blade.php)
 *
 * - Send, reply to, edit and delete messages, close the ticket.
 * - Keeps itself up to date by POLLING (no websocket): every few seconds it asks the server what changed since the
 *   last answer, only while the tab is visible, backing off when the server cannot be reached.
 */

'use strict';

import { setupAjax, notifySuccess, notifyError } from '../../js/shared/dashboard';

const MAX_MESSAGE_LENGTH = 1000;
const POLL_MS = 4000; // how often a visible tab asks for news
const POLL_MAX_MS = 30000; // the longest wait after repeated failures
const STICK_PX = 120; // within this distance of the bottom the list follows new messages

document.addEventListener('DOMContentLoaded', function () {
  const root = document.getElementById('gc');
  if (!root) return;

  const body = document.getElementById('gc-body'),
    list = document.getElementById('gc-list'),
    empty = document.getElementById('gc-empty'),
    jump = document.getElementById('gc-jump'),
    live = document.getElementById('gc-live'),
    liveText = live ? live.querySelector('.gc-live-text') : null,
    closeTicketForm = document.getElementById('close-ticket-form'),
    ticketStatus = document.getElementById('ticket_status'),
    ticketId = document.getElementById('ticket_id'),
    statusPill = document.getElementById('gc-status-pill'),
    closedNote = document.getElementById('gc-closed-note'),
    composer = document.getElementById('gc-composer'),
    baseTitle = document.title;

  setupAjax();

  const isClosed = () => !ticketStatus || ticketStatus.value === 'closed';
  const nearBottom = () => body.scrollHeight - body.scrollTop - body.clientHeight < STICK_PX;
  const scrollToBottom = (smooth = false) => body.scrollTo({ top: body.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });

  // ---- Small screens: ticket details panel ----
  root.querySelectorAll('[data-gc-toggle-info]').forEach(el => el.addEventListener('click', () => root.classList.toggle('gc--info-open')));

  // ---- Day separators ("Today", "Yesterday", "12 Mar 2026") ----
  const dayLabel = day => {
    if (day === root.dataset.today) return 'Today';
    if (day === root.dataset.yesterday) return 'Yesterday';
    const [y, m, d] = day.split('-').map(Number);
    return new Date(Date.UTC(y, m - 1, d)).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
  };

  const syncDays = () => {
    list.querySelectorAll('.gc-day').forEach(el => el.remove());
    let last = null;
    list.querySelectorAll('.gc-msg').forEach(message => {
      const day = message.dataset.day;
      if (!day || day === last) return;
      last = day;
      const separator = document.createElement('li');
      separator.className = 'gc-day';
      separator.textContent = dayLabel(day);
      list.insertBefore(separator, message);
    });
    if (empty) empty.classList.toggle('d-none', list.querySelector('.gc-msg') !== null);
  };

  // ---- Messages in the list ----
  const newestId = () => Array.from(list.querySelectorAll('.gc-msg')).reduce((max, el) => Math.max(max, Number(el.dataset.id) || 0), 0);

  const toElement = html => {
    const template = document.createElement('template');
    template.innerHTML = String(html || '').trim();
    return template.content.firstElementChild;
  };

  /**
   * Put one server-rendered message in the list: replace it when it changed (edited, deleted), skip it when it is
   * the same, otherwise add it in order. Returns 'added', 'changed' or null.
   */
  const putMessage = html => {
    const item = toElement(html);
    if (!item || !item.id) return null;
    const existing = document.getElementById(item.id);
    if (existing) {
      if (existing.dataset.v === item.dataset.v) return null;
      existing.replaceWith(item);
      return 'changed';
    }
    // Normally the newest message; a catch-up after a pause can bring older ids, so keep the list ordered.
    const id = Number(item.dataset.id);
    const next = Array.from(list.querySelectorAll('.gc-msg')).find(el => Number(el.dataset.id) > id);
    next ? list.insertBefore(item, next) : list.appendChild(item);
    return 'added';
  };

  syncDays();
  scrollToBottom();

  // ---- Quoted messages: jump to the original ----
  list.addEventListener('click', e => {
    const quote = e.target.closest('.gc-quote');
    if (!quote) return;
    e.preventDefault();
    const target = document.getElementById(String(quote.getAttribute('href') || '').replace(/^#/, ''));
    if (target) {
      target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      target.classList.add('gc-highlight');
      setTimeout(() => target.classList.remove('gc-highlight'), 1500);
    }
  });

  // ---- "New messages" pill and the unread count in the tab title ----
  let unread = 0;
  const showUnread = () => {
    if (jump) {
      jump.classList.toggle('d-none', unread === 0);
      const label = jump.querySelector('span');
      if (label) label.textContent = unread === 1 ? '1 new message' : `${unread} new messages`;
    }
    document.title = unread > 0 ? `(${unread}) ${baseTitle}` : baseTitle;
  };
  const clearUnread = () => {
    unread = 0;
    showUnread();
  };
  if (jump) {
    jump.addEventListener('click', () => {
      scrollToBottom(true);
      clearUnread();
    });
  }
  body.addEventListener('scroll', () => {
    if (unread && nearBottom() && !document.hidden) clearUnread();
  });

  // ---- The ticket was closed (here or by someone else) ----
  const showClosed = () => {
    if (ticketStatus) ticketStatus.value = 'closed';
    if (statusPill) {
      statusPill.textContent = 'Closed';
      statusPill.className = 'gc-pill gc-pill--closed';
    }
    if (closeTicketForm) closeTicketForm.remove();
    if (composer) composer.classList.add('d-none');
    if (closedNote) closedNote.classList.remove('d-none');
    // Menus on the messages are for open tickets only.
    list.querySelectorAll('.gc-menu').forEach(menu => menu.remove());
    setLive('off', 'Closed');
  };

  // ---- Live indicator ----
  function setLive(state, text) {
    if (!live) return;
    live.dataset.state = state;
    if (liveText) liveText.textContent = text;
  }

  // ---- Polling ----
  let serverTime = root.dataset.serverTime || '';
  let pollTimer = null;
  let polling = false;
  let failures = 0;

  const schedule = delay => {
    clearTimeout(pollTimer);
    if (isClosed()) return;
    pollTimer = setTimeout(poll, delay);
  };

  function poll() {
    if (polling || isClosed()) return;
    if (document.hidden) {
      setLive('paused', 'Paused');
      return; // the visibilitychange handler restarts it
    }
    polling = true;

    $.ajax({
      url: root.dataset.pollUrl,
      type: 'GET',
      dataType: 'json',
      cache: false,
      data: { after: newestId(), since: serverTime },
      headers: { Accept: 'application/json' }
    })
      .done(res => {
        failures = 0;
        setLive('live', 'Live');
        if (res.server_time) serverTime = res.server_time;

        const stick = nearBottom();
        let fresh = 0;
        let changed = false;
        (res.messages || []).forEach(message => {
          const result = putMessage(message.html);
          if (!result) return;
          changed = true;
          const item = document.getElementById('msg-' + message.id);
          if (result === 'added' && item) {
            item.classList.add('gc-msg--new');
            if (item.classList.contains('gc-msg--in')) fresh += 1;
          }
          // The message being edited or replied to was deleted meanwhile.
          if (compose && compose.id === String(message.id) && item && item.classList.contains('gc-msg--deleted')) setCompose(null);
        });

        if (changed) {
          syncDays();
          if (stick) scrollToBottom(true);
        }
        if (fresh > 0 && (!stick || document.hidden)) {
          unread += fresh;
          showUnread();
        }
        if (res.status === 'closed' && !isClosed()) showClosed();

        // A full page of changes means there is more waiting: ask again straight away.
        schedule(res.more ? 300 : POLL_MS);
      })
      .fail(xhr => {
        failures += 1;
        if (xhr.status === 401 || xhr.status === 419) {
          setLive('off', 'Signed out');
          return; // the session ended: stop asking
        }
        if (xhr.status === 404 || xhr.status === 403) {
          setLive('off', 'Unavailable');
          return;
        }
        setLive('retry', 'Reconnecting…');
        schedule(Math.min(POLL_MS * 2 ** failures, POLL_MAX_MS));
      })
      .always(() => {
        polling = false;
      });
  }

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      clearTimeout(pollTimer);
      if (!isClosed()) setLive('paused', 'Paused');
      return;
    }
    if (unread && nearBottom()) clearUnread();
    if (!isClosed()) {
      setLive('live', 'Live');
      poll(); // catch up at once when the tab comes back
    }
  });
  window.addEventListener('online', () => !isClosed() && poll());

  if (isClosed()) {
    setLive('off', 'Closed');
  } else {
    schedule(POLL_MS);
  }

  // ---- Server calls ----
  const postChat = (action, data) =>
    $.ajax({
      url: `${baseUrl}app/chat/${action}`,
      type: 'POST',
      data,
      dataType: 'json',
      headers: { Accept: 'application/json' }
    });

  const showError = xhr => notifyError('Could not update the chat', xhr);

  // ---- Close the ticket (the button is only rendered while the ticket is open) ----
  if (closeTicketForm) {
    let closing = false;
    closeTicketForm.addEventListener('submit', e => {
      e.preventDefault();
      if (closing) return;

      Swal.fire({
        title: 'Close this ticket?',
        text: 'The employee can no longer reply, and the conversation cannot be changed.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Close ticket',
        cancelButtonText: 'Keep it open',
        customClass: { confirmButton: 'btn btn-primary me-3', cancelButton: 'btn btn-label-secondary' },
        buttonsStyling: false
      }).then(result => {
        if (!result.isConfirmed) return;
        closing = true;
        const button = closeTicketForm.querySelector('[type="submit"]');
        if (button) button.disabled = true;

        postChat('close-ticket', { ticket_id: ticketId ? ticketId.value : '' })
          .done(() => {
            showClosed();
            notifySuccess('Ticket closed');
          })
          .fail(xhr => {
            closing = false;
            if (button) button.disabled = false;
            notifyError('Ticket not closed', xhr);
          });
      });
    });
  }

  // Everything below needs the message form (only rendered for users who may respond).
  const form = document.querySelector('.form-send-message'),
    input = document.getElementById('chat-message-input');
  let compose = null; // { mode: 'reply' | 'edit', id } while replying to or editing a message
  function setCompose() {} // replaced below when the form exists
  if (!form || !input) return;

  const context = document.querySelector('.gc-context'),
    contextTitle = document.querySelector('.gc-context-title'),
    contextText = document.querySelector('.gc-context-text'),
    contextIcon = document.querySelector('.gc-context-icon'),
    contextCancel = document.querySelector('.gc-context-cancel'),
    sendButton = form.querySelector('.send-msg-btn'),
    counter = document.getElementById('gc-count');
  let sending = false;

  const refreshSend = () => {
    if (sendButton) sendButton.disabled = sending || input.value.trim() === '';
  };

  // The box grows with the text (up to the CSS max-height) and shows a counter near the limit.
  const fit = () => {
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight + 2, 144) + 'px';
    const length = input.value.length;
    if (counter) {
      counter.classList.toggle('d-none', length < MAX_MESSAGE_LENGTH * 0.8);
      counter.classList.toggle('gc-count--limit', length >= MAX_MESSAGE_LENGTH);
      counter.textContent = `${length}/${MAX_MESSAGE_LENGTH}`;
    }
    refreshSend();
  };
  input.addEventListener('input', fit);

  setCompose = next => {
    const message = next ? document.getElementById('msg-' + next.id) : null;
    compose = message ? next : null;
    if (context) {
      context.classList.toggle('d-none', !compose);
    }
    if (sendButton) sendButton.querySelector('i').className = compose?.mode === 'edit' ? 'ri-check-line' : 'ri-send-plane-2-fill';
    if (!compose) {
      input.value = '';
      fit();
      return;
    }
    const text = message.querySelector('.gc-text')?.textContent || '';
    const own = message.classList.contains('gc-msg--out');
    if (contextIcon) contextIcon.className = 'gc-context-icon ' + (compose.mode === 'edit' ? 'ri-edit-line' : 'ri-reply-line');
    if (contextTitle) contextTitle.textContent = compose.mode === 'edit' ? 'Edit message' : 'Replying to ' + (own ? 'yourself' : 'the employee');
    if (contextText) contextText.textContent = text;
    input.value = compose.mode === 'edit' ? text : '';
    fit();
    input.focus();
    input.setSelectionRange(input.value.length, input.value.length);
  };

  if (contextCancel) contextCancel.addEventListener('click', () => setCompose(null));

  list.addEventListener('click', e => {
    const message = e.target.closest('.gc-msg');
    if (!message) return;
    const id = message.dataset.id;

    if (e.target.closest('.gc-reply')) setCompose({ mode: 'reply', id });
    if (e.target.closest('.gc-edit')) setCompose({ mode: 'edit', id });

    if (e.target.closest('.gc-delete')) {
      Swal.fire({
        title: 'Delete this message?',
        text: 'The employee will see "This message was deleted".',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Delete',
        cancelButtonText: 'Keep it',
        customClass: { confirmButton: 'btn btn-danger me-3', cancelButton: 'btn btn-label-secondary' },
        buttonsStyling: false
      }).then(result => {
        if (!result.isConfirmed) return;
        postChat('delete-chat', { message_id: id })
          .done(res => {
            putMessage(res && res.html);
            syncDays();
            if (compose && compose.id === id) setCompose(null);
          })
          .fail(showError);
      });
    }
  });

  // Enter sends, Shift+Enter adds a line, Escape leaves reply/edit mode.
  input.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      setCompose(null);
    } else if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
      e.preventDefault();
      form.requestSubmit();
    }
  });

  form.addEventListener('submit', e => {
    e.preventDefault();
    if (sending || isClosed()) return;

    const text = input.value.trim();
    if (!text) return;
    if (text.length > MAX_MESSAGE_LENGTH) {
      notifyError('Message too long', `A message can have at most ${MAX_MESSAGE_LENGTH} characters.`);
      return;
    }

    const editing = compose?.mode === 'edit';
    const request = editing
      ? postChat('update-chat', { message_id: compose.id, message: text })
      : postChat('store-chat', {
          ticket_id: ticketId ? ticketId.value : '',
          message: text,
          reply_to_id: compose?.mode === 'reply' ? compose.id : ''
        });

    sending = true;
    refreshSend();

    request
      .done(res => {
        const result = putMessage(res && res.html);
        syncDays();
        setCompose(null);
        if (!editing) {
          // A poll may have shown the message a moment before this answer arrived: scroll either way.
          if (result === 'added' && list.lastElementChild) list.lastElementChild.classList.add('gc-msg--new');
          scrollToBottom(true);
          clearUnread();
        }
        input.focus();
      })
      .fail(showError)
      .always(() => {
        sending = false;
        refreshSend();
      });
  });

  fit();
  if (!isClosed()) input.focus({ preventScroll: true });
});
