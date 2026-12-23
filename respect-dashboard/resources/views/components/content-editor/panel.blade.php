{{--
  The side panel used to publish content to the worker app (notices, tips, trainings, quizzes,
  satisfaction surveys): the form on the left, a live phone preview of how it looks in the app on
  the right, and a footer that stays in view with Cancel and the submit button.

  The page script drives it through initContentEditor() (resources/js/shared/content-editor.js).
--}}
@props([
  'formId',
  // notice | tip | training | quiz | survey: picks the preview's layout and colour
  'module',
  'title',
  // What workers see it under in the app, e.g. "Notice"
  'appSection',
  // The picture the app shows when none is uploaded (a file in public/images)
  'defaultImage' => null,
  'accent' => '#1A5FD0',
  'icon' => 'ri-file-text-line',
  'publishLabel' => 'Publish',
  // The name put in "Published by" for a new item (a super admin's items go out as the Super Admin)
  'defaultAuthor' => null,
])

<div class="offcanvas offcanvas-end content-editor" tabindex="-1" id="offcanvasAddUser"
  aria-labelledby="offcanvasAddUserLabel">
  <div class="offcanvas-header ce-header">
    <div class="d-flex align-items-center gap-3 min-w-0">
      <span class="ce-header-icon" style="--ce-accent: {{ $accent }}"><i class="{{ $icon }}"></i></span>
      <div class="min-w-0">
        <h5 id="offcanvasAddUserLabel" class="offcanvas-title mb-0">{{ $title }}</h5>
        <small class="text-body-secondary d-block text-truncate">Workers see this under <strong>{{ $appSection }}</strong> in the Respect app.</small>
      </div>
    </div>
    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>

  <form id="{{ $formId }}" class="ce-form" novalidate data-ce-module="{{ $module }}"
    data-ce-default-image="{{ $defaultImage ? asset('images/'.$defaultImage) : '' }}"
    data-ce-default-name="{{ $defaultImage }}"
    data-ce-publish-label="{{ $publishLabel }}" data-ce-default-author="{{ $defaultAuthor }}">
    <div class="ce-body">
      <div class="ce-main">
        {{ $slot }}
      </div>

      <aside class="ce-preview" aria-label="Preview in the app">
        <div class="ce-preview-head">
          <div>
            <div class="fw-medium text-heading">Live preview</div>
            <small class="text-body-secondary">How workers see it in the app</small>
          </div>
          <div class="btn-group btn-group-sm" role="group" aria-label="Preview screen">
            <button type="button" class="btn btn-outline-secondary" data-ce-view="list">In the list</button>
            <button type="button" class="btn btn-outline-secondary" data-ce-view="detail">Opened</button>
          </div>
        </div>

        <div class="ce-phone" style="--ce-accent: {{ $accent }}">
          <div class="ce-phone-screen">
            <div class="ce-status" aria-hidden="true">
              <span>9:41</span>
              <span><i class="ri-signal-wifi-fill"></i><i class="ri-battery-2-fill"></i></span>
            </div>
            <div class="ce-appbar">
              <i class="ri-arrow-left-line" aria-hidden="true"></i>
              <span>{{ $appSection }}</span>
              <span></span>
            </div>

            {{-- The list, with this item on top as a new (unread) card --}}
            <div class="ce-screen" data-ce-screen="list">
              <div class="ce-card is-new">
                <span class="ce-card-bar"></span>
                <img class="ce-card-img" data-ce-p="image" alt="">
                <div class="ce-card-texts">
                  <div class="ce-card-title" data-ce-p="title"></div>
                  <div class="ce-card-desc" data-ce-p="summary"></div>
                  <div class="ce-card-meta"><span data-ce-p="when">Today</span><span class="ce-new">New</span></div>
                </div>
                <i class="ri-arrow-right-s-line ce-card-chevron" aria-hidden="true"></i>
              </div>
              @for ($i = 0; $i < 3; $i++)
                <div class="ce-card is-ghost" aria-hidden="true">
                  <span class="ce-card-bar"></span>
                  <span class="ce-card-img"></span>
                  <div class="ce-card-texts"><span class="ce-ghost-line"></span><span class="ce-ghost-line short"></span></div>
                </div>
              @endfor
            </div>

            {{-- The item opened --}}
            <div class="ce-screen" data-ce-screen="detail">
              <div class="ce-hero">
                <img data-ce-p="hero" alt="">
                <span class="ce-play" data-ce-p="play" hidden><i class="ri-play-fill"></i></span>
              </div>
              <div class="ce-sheet">
                <span class="ce-chip" data-ce-p="category" hidden></span>
                <div class="ce-title" data-ce-p="title"></div>
                <div class="ce-meta" data-ce-p="meta"></div>
                <div class="ce-stitch" aria-hidden="true"></div>
                <div class="ce-text" data-ce-p="description"></div>
                <div class="ce-ends" data-ce-p="ends" hidden><i class="ri-calendar-event-line"></i><span></span></div>
              </div>
              <div class="ce-link" data-ce-p="link" hidden>
                <i class="ri-external-link-line"></i>
                <div class="min-w-0"><div class="fw-medium">Open link</div><small class="text-truncate d-block"></small></div>
              </div>
              <div class="ce-action" data-ce-p="action" hidden></div>
            </div>
          </div>
        </div>
        <p class="ce-preview-note">A close approximation: the app adapts to each phone's screen and language.</p>
      </aside>
    </div>

    <div class="ce-footer">
      <small class="text-body-secondary d-none d-md-block" data-ce-footer-hint></small>
      <div class="d-flex gap-2 ms-auto">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
        <button type="submit" class="btn btn-primary data-submit"><i class="ri-send-plane-line me-1"></i>{{ $publishLabel }}</button>
      </div>
    </div>
  </form>
</div>
