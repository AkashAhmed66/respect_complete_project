/**
 * Grievance conversation (content/apps/app-chat.blade.php)
 * Send, reply to, edit and delete messages (WhatsApp style) and close the ticket.
 */

'use strict';

import { setupAjax, notifySuccess, notifyError } from '../../js/shared/dashboard';

const MAX_MESSAGE_LENGTH = 1000;

document.addEventListener('DOMContentLoaded', function () {
  const chatContactsBody = document.querySelector('.app-chat-contacts .sidebar-body'),
    chatHistoryBody = document.querySelector('.chat-history-body'),
    chatHistory = document.querySelector('.chat-history'),
    formSendMessage = document.querySelector('.form-send-message'),
    messageInput = document.querySelector('.message-input'),
    closeTicketForm = document.getElementById('close-ticket-form'),
    ticketStatus = document.getElementById('ticket_status'),
    ticketId = document.getElementById('ticket_id');

  setupAjax();

  // Scrollbars
  [chatContactsBody, chatHistoryBody].forEach(element => {
    if (element && typeof PerfectScrollbar !== 'undefined') {
      new PerfectScrollbar(element, { wheelPropagation: false, suppressScrollX: true });
    }
  });

  function scrollToBottom() {
    if (chatHistoryBody) chatHistoryBody.scrollTo(0, chatHistoryBody.scrollHeight);
  }
  scrollToBottom();

  const isClosed = () => !ticketStatus || ticketStatus.value === 'closed';

  const postChat = (action, data) =>
    $.ajax({
      url: `${baseUrl}app/chat/${action}`,
      type: 'POST',
      data,
      dataType: 'json',
      headers: { Accept: 'application/json' }
    });

  const showError = xhr => notifyError('Could not update the chat', xhr);

  // Replace a message with the server-rendered version (or append a new one)
  const putMessage = html => {
    if (!chatHistory || !html) return null;
    const template = document.createElement('template');
    template.innerHTML = String(html).trim();
    const item = template.content.firstElementChild;
    if (!item) return null;
    const existing = item.id ? document.getElementById(item.id) : null;
    existing ? existing.replaceWith(item) : chatHistory.appendChild(item);
    return item;
  };

  // Quoted messages: jump to the original (works for everyone, also on closed tickets)
  if (chatHistory) {
    chatHistory.addEventListener('click', e => {
      const quote = e.target.closest('.chat-quote');
      if (!quote) return;
      e.preventDefault();
      const target = document.getElementById(String(quote.getAttribute('href') || '').replace(/^#/, ''));
      if (target) {
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        target.classList.add('chat-highlight');
        setTimeout(() => target.classList.remove('chat-highlight'), 1500);
      }
    });
  }

  // Close the ticket (the button is only rendered while the ticket is open)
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
            if (ticketStatus) ticketStatus.value = 'closed';
            notifySuccess('Ticket closed').then(() => window.location.reload());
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
  if (!formSendMessage || !messageInput || !chatHistory) return;

  const composeContext = document.querySelector('.chat-compose-context'),
    composeTitle = document.querySelector('.chat-compose-title'),
    composeText = document.querySelector('.chat-compose-text'),
    composeCancel = document.querySelector('.chat-compose-cancel'),
    sendButton = formSendMessage.querySelector('.send-msg-btn'),
    sendButtonLabel = sendButton ? sendButton.querySelector('.align-middle') : null;

  // { mode: 'reply' | 'edit', id } while replying to or editing a message
  let compose = null;
  let sending = false;

  const setCompose = next => {
    const message = next ? document.getElementById('msg-' + next.id) : null;
    compose = message ? next : null;
    if (composeContext) {
      composeContext.classList.toggle('d-none', !compose);
      composeContext.classList.toggle('d-flex', !!compose);
    }
    if (sendButtonLabel) sendButtonLabel.textContent = compose?.mode === 'edit' ? 'Save' : 'Send';
    if (!compose) {
      messageInput.value = '';
      return;
    }
    const text = message.querySelector('.chat-text')?.textContent || '';
    const own = message.classList.contains('chat-message-right');
    if (composeTitle) composeTitle.textContent = compose.mode === 'edit' ? 'Edit message' : 'Replying to ' + (own ? 'yourself' : 'employee');
    if (composeText) composeText.textContent = text;
    messageInput.value = compose.mode === 'edit' ? text : '';
    messageInput.focus();
  };

  if (composeCancel) composeCancel.addEventListener('click', () => setCompose(null));
  messageInput.addEventListener('keydown', e => {
    if (e.key === 'Escape') setCompose(null);
  });

  chatHistory.addEventListener('click', e => {
    const message = e.target.closest('.chat-message');
    if (!message) return;
    const id = message.dataset.id;

    if (e.target.closest('.chat-reply')) setCompose({ mode: 'reply', id });
    if (e.target.closest('.chat-edit')) setCompose({ mode: 'edit', id });

    if (e.target.closest('.chat-delete')) {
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
            if (compose?.id === id) setCompose(null);
          })
          .fail(showError);
      });
    }
  });

  formSendMessage.addEventListener('submit', e => {
    e.preventDefault();
    if (sending || isClosed()) return;

    const text = messageInput.value.trim();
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
    if (sendButton) sendButton.disabled = true;

    request
      .done(res => {
        putMessage(res && res.html);
        setCompose(null);
        if (!editing) scrollToBottom();
      })
      .fail(showError)
      .always(() => {
        sending = false;
        if (sendButton) sendButton.disabled = false;
      });
  });

  // Speech to text (only where the browser supports it)
  const speechToText = document.querySelector('.speech-to-text');
  if (speechToText) {
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!Recognition) {
      speechToText.classList.add('d-none');
    } else {
      const recognition = new Recognition();
      let listening = false;
      recognition.onspeechstart = () => {
        listening = true;
      };
      recognition.onerror = () => {
        listening = false;
      };
      recognition.onresult = event => {
        messageInput.value = event.results[0][0].transcript;
      };
      recognition.onspeechend = () => {
        listening = false;
        recognition.stop();
      };
      speechToText.addEventListener('click', () => {
        if (!listening) recognition.start();
      });
    }
  }
});
