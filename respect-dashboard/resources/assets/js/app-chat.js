/**
 * App Chat
 */

'use strict';

document.addEventListener('DOMContentLoaded', function () {
  (function () {
    const chatContactsBody = document.querySelector('.app-chat-contacts .sidebar-body'),
      chatContactListItems = [].slice.call(
        document.querySelectorAll('.chat-contact-list-item:not(.chat-contact-list-item-title)')
      ),
      chatHistoryBody = document.querySelector('.chat-history-body'),
      chatSidebarLeftBody = document.querySelector('.app-chat-sidebar-left .sidebar-body'),
      chatSidebarRightBody = document.querySelector('.app-chat-sidebar-right .sidebar-body'),
      chatUserStatus = [].slice.call(document.querySelectorAll(".form-check-input[name='chat-user-status']")),
      chatSidebarLeftUserAbout = $('.chat-sidebar-left-user-about'),
      formSendMessage = document.querySelector('.form-send-message'),
      messageInput = document.querySelector('.message-input'),
      searchInput = document.querySelector('.chat-search-input'),
      speechToText = $('.speech-to-text'), // ! jQuery dependency for speech to text
      userStatusObj = {
        active: 'avatar-online',
        offline: 'avatar-offline',
        away: 'avatar-away',
        busy: 'avatar-busy'
      };

    // Initialize PerfectScrollbar
    // ------------------------------

    // Chat contacts scrollbar
    if (chatContactsBody) {
      new PerfectScrollbar(chatContactsBody, {
        wheelPropagation: false,
        suppressScrollX: true
      });
    }

    // Chat history scrollbar
    if (chatHistoryBody) {
      new PerfectScrollbar(chatHistoryBody, {
        wheelPropagation: false,
        suppressScrollX: true
      });
    }

    // Sidebar left scrollbar
    if (chatSidebarLeftBody) {
      new PerfectScrollbar(chatSidebarLeftBody, {
        wheelPropagation: false,
        suppressScrollX: true
      });
    }

    // Sidebar right scrollbar
    if (chatSidebarRightBody) {
      new PerfectScrollbar(chatSidebarRightBody, {
        wheelPropagation: false,
        suppressScrollX: true
      });
    }

    // Scroll to bottom function
    function scrollToBottom() {
      chatHistoryBody.scrollTo(0, chatHistoryBody.scrollHeight);
    }
    scrollToBottom();

    // User About Maxlength Init
    if (chatSidebarLeftUserAbout.length) {
      chatSidebarLeftUserAbout.maxlength({
        alwaysShow: true,
        warningClass: 'label label-success bg-success text-white',
        limitReachedClass: 'label label-danger',
        separator: '/',
        validate: true,
        threshold: 120
      });
    }

    // Update user status
    chatUserStatus.forEach(el => {
      el.addEventListener('click', e => {
        let chatLeftSidebarUserAvatar = document.querySelector('.chat-sidebar-left-user .avatar'),
          value = e.currentTarget.value;
        //Update status in left sidebar user avatar
        chatLeftSidebarUserAvatar.removeAttribute('class');
        Helpers._addClass(
          'avatar avatar-xl chat-sidebar-avatar ' + userStatusObj[value] + '',
          chatLeftSidebarUserAvatar
        );
        //Update status in contacts sidebar user avatar
        let chatContactsUserAvatar = document.querySelector('.app-chat-contacts .avatar');
        chatContactsUserAvatar.removeAttribute('class');
        Helpers._addClass('flex-shrink-0 avatar ' + userStatusObj[value] + ' me-3', chatContactsUserAvatar);
      });
    });

    // Select chat or contact
    chatContactListItems.forEach(chatContactListItem => {
      // Bind click event to each chat contact list item
      chatContactListItem.addEventListener('click', e => {
        // Remove active class from chat contact list item
        chatContactListItems.forEach(chatContactListItem => {
          chatContactListItem.classList.remove('active');
        });
        // Add active class to current chat contact list item
        e.currentTarget.classList.add('active');
      });
    });

    // Filter Chats
    if (searchInput) {
      searchInput.addEventListener('keyup', e => {
        let searchValue = e.currentTarget.value.toLowerCase(),
          searchChatListItemsCount = 0,
          searchContactListItemsCount = 0,
          chatListItem0 = document.querySelector('.chat-list-item-0'),
          contactListItem0 = document.querySelector('.contact-list-item-0'),
          searchChatListItems = [].slice.call(
            document.querySelectorAll('#chat-list li:not(.chat-contact-list-item-title)')
          ),
          searchContactListItems = [].slice.call(
            document.querySelectorAll('#contact-list li:not(.chat-contact-list-item-title)')
          );

        // Search in chats
        searchChatContacts(searchChatListItems, searchChatListItemsCount, searchValue, chatListItem0);
        // Search in contacts
        searchChatContacts(searchContactListItems, searchContactListItemsCount, searchValue, contactListItem0);
      });
    }

    // Search chat and contacts function
    function searchChatContacts(searchListItems, searchListItemsCount, searchValue, listItem0) {
      searchListItems.forEach(searchListItem => {
        let searchListItemText = searchListItem.textContent.toLowerCase();
        if (searchValue) {
          if (-1 < searchListItemText.indexOf(searchValue)) {
            searchListItem.classList.add('d-flex');
            searchListItem.classList.remove('d-none');
            searchListItemsCount++;
          } else {
            searchListItem.classList.add('d-none');
          }
        } else {
          searchListItem.classList.add('d-flex');
          searchListItem.classList.remove('d-none');
          searchListItemsCount++;
        }
      });
      // Display no search fount if searchListItemsCount == 0
      if (searchListItemsCount == 0) {
        listItem0.classList.remove('d-none');
      } else {
        listItem0.classList.add('d-none');
      }
    }

    // Send, reply, edit and delete messages (WhatsApp style)
    // ------------------------------
    const chatHistory = document.querySelector('.chat-history'),
      composeContext = document.querySelector('.chat-compose-context'),
      composeTitle = document.querySelector('.chat-compose-title'),
      composeText = document.querySelector('.chat-compose-text'),
      sendButtonLabel = document.querySelector('.send-msg-btn .align-middle');
    // { mode: 'reply' | 'edit', id } while replying to or editing a message
    let compose = null;

    const postChat = (url, data) =>
      $.ajax({
        url: url,
        type: 'POST',
        data: data,
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
      });

    const showError = xhr =>
      Swal.fire({
        icon: 'error',
        title: 'Could not update the chat',
        text: xhr.responseJSON?.message || 'Please try again.',
        customClass: { confirmButton: 'btn btn-primary' },
        buttonsStyling: false
      });

    // Replace a message with the server-rendered version (or append a new one)
    const putMessage = html => {
      const item = $(html.trim())[0];
      const existing = document.getElementById(item.id);
      existing ? existing.replaceWith(item) : chatHistory.appendChild(item);
      return item;
    };

    const setCompose = next => {
      compose = next;
      composeContext.classList.toggle('d-none', !next);
      composeContext.classList.toggle('d-flex', !!next);
      if (sendButtonLabel) sendButtonLabel.textContent = next?.mode === 'edit' ? 'Save' : 'Send';
      if (!next) {
        messageInput.value = '';
        return;
      }
      const message = document.getElementById('msg-' + next.id);
      const text = message.querySelector('.chat-text')?.textContent || '';
      const own = message.classList.contains('chat-message-right');
      composeTitle.textContent = next.mode === 'edit' ? 'Edit message' : 'Replying to ' + (own ? 'yourself' : 'employee');
      composeText.textContent = text;
      messageInput.value = next.mode === 'edit' ? text : '';
      messageInput.focus();
    };

    document.querySelector('.chat-compose-cancel').addEventListener('click', () => setCompose(null));
    messageInput.addEventListener('keydown', e => {
      if (e.key === 'Escape') setCompose(null);
    });

    chatHistory.addEventListener('click', e => {
      const message = e.target.closest('.chat-message');
      if (!message) return;
      const id = message.dataset.id;

      if (e.target.closest('.chat-reply')) setCompose({ mode: 'reply', id: id });
      if (e.target.closest('.chat-edit')) setCompose({ mode: 'edit', id: id });

      if (e.target.closest('.chat-delete')) {
        Swal.fire({
          title: 'Delete this message?',
          text: 'The employee will see "This message was deleted".',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Delete',
          customClass: { confirmButton: 'btn btn-danger me-3', cancelButton: 'btn btn-outline-secondary' },
          buttonsStyling: false
        }).then(result => {
          if (!result.isConfirmed) return;
          postChat('delete-chat', { message_id: id })
            .done(res => {
              putMessage(res.html);
              if (compose?.id === id) setCompose(null);
            })
            .fail(showError);
        });
      }

      // Jump to the quoted message
      const quote = e.target.closest('.chat-quote');
      if (quote) {
        e.preventDefault();
        const target = document.querySelector(quote.getAttribute('href'));
        if (target) {
          target.scrollIntoView({ behavior: 'smooth', block: 'center' });
          target.classList.add('chat-highlight');
          setTimeout(() => target.classList.remove('chat-highlight'), 1500);
        }
      }
    });

    formSendMessage.addEventListener('submit', e => {
      e.preventDefault();
      if (document.getElementById('ticket_status').value === 'closed') return;
      const text = messageInput.value.trim();
      if (!text) return;

      const request =
        compose?.mode === 'edit'
          ? postChat('update-chat', { message_id: compose.id, message: text })
          : postChat('store-chat', {
              ticket_id: $('#ticket_id').val(),
              message: text,
              reply_to_id: compose?.mode === 'reply' ? compose.id : ''
            });

      request
        .done(res => {
          const isNew = compose?.mode !== 'edit';
          putMessage(res.html);
          setCompose(null);
          if (isNew) scrollToBottom();
        })
        .fail(showError);
    });

    // on click of chatHistoryHeaderMenu, Remove data-overlay attribute from chatSidebarLeftClose to resolve overlay overlapping issue for two sidebar
    let chatHistoryHeaderMenu = document.querySelector(".chat-history-header [data-target='#app-chat-contacts']"),
      chatSidebarLeftClose = document.querySelector('.app-chat-sidebar-left .close-sidebar');
    chatHistoryHeaderMenu.addEventListener('click', e => {
      chatSidebarLeftClose.removeAttribute('data-overlay');
    });
    // }

    // Speech To Text
    if (speechToText.length) {
      var SpeechRecognition = SpeechRecognition || webkitSpeechRecognition;
      if (SpeechRecognition !== undefined && SpeechRecognition !== null) {
        var recognition = new SpeechRecognition(),
          listening = false;
        speechToText.on('click', function () {
          const $this = $(this);
          recognition.onspeechstart = function () {
            listening = true;
          };
          if (listening === false) {
            recognition.start();
          }
          recognition.onerror = function (event) {
            listening = false;
          };
          recognition.onresult = function (event) {
            $this.closest('.form-send-message').find('.message-input').val(event.results[0][0].transcript);
          };
          recognition.onspeechend = function (event) {
            listening = false;
            recognition.stop();
          };
        });
      }
    }
  })();
});


