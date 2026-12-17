{{--
  The side panel for adding and editing the questions of a quiz or a satisfaction survey, in the same style as the
  content editor: questions on the left (several can be written and saved in one go), a live phone preview of the
  question screen on the right, a footer that stays in view.

  The page script drives it through initQuestionEditor() (resources/js/shared/question-editor.js).
--}}
@props([
  'formId' => 'addNewQuestionForm',
  // quiz: four options and one correct answer. survey: two to ten options, no right answer.
  'kind',
  'title',
  // What workers see it under in the app, e.g. "Quiz & Learn"
  'appSection',
  // Request field carrying the parent's id ("survey_id" or "happy_id") and its value
  'parentField',
  'parentId',
  // The urls: one question (edit) and several at once (add)
  'singleUrl',
  'manyUrl',
  'accent' => '#1A5FD0',
  'icon' => 'ri-questionnaire-line',
  'maxOptions' => 10,
  'minOptions' => 2,
  'defaultOptions' => 5,
])

<div class="offcanvas offcanvas-end content-editor question-editor" tabindex="-1" id="offcanvasAddUser"
  aria-labelledby="offcanvasAddUserLabel" data-bs-backdrop="static">
  <div class="offcanvas-header ce-header">
    <div class="d-flex align-items-center gap-3 min-w-0">
      <span class="ce-header-icon" style="--ce-accent: {{ $accent }}"><i class="{{ $icon }}"></i></span>
      <div class="min-w-0">
        <h5 id="offcanvasAddUserLabel" class="offcanvas-title mb-0">{{ $title }}</h5>
        <small class="text-body-secondary d-block text-truncate">Workers answer these one at a time under <strong>{{ $appSection }}</strong> in the Respect app.</small>
      </div>
    </div>
    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>

  <form id="{{ $formId }}" class="ce-form" novalidate
    data-qe-kind="{{ $kind }}" data-qe-parent-field="{{ $parentField }}" data-qe-parent-id="{{ $parentId }}"
    data-qe-single-url="{{ $singleUrl }}" data-qe-many-url="{{ $manyUrl }}"
    data-qe-max-options="{{ $maxOptions }}" data-qe-min-options="{{ $minOptions }}" data-qe-default-options="{{ $defaultOptions }}"
    data-qe-section="{{ $appSection }}">
    <input type="hidden" name="id" id="data_id">

    <div class="ce-body">
      <div class="ce-main">
        <div class="qe-cards" data-qe-cards></div>

        <button type="button" class="btn btn-outline-primary qe-add-question" data-qe-add-question>
          <i class="ri-add-circle-line me-1"></i>Add another question
        </button>
        <div class="invalid-feedback d-block" data-qe-form-error hidden></div>
      </div>

      <aside class="ce-preview" aria-label="Preview in the app">
        <div class="ce-preview-head">
          <div>
            <div class="fw-medium text-heading">Live preview</div>
            <small class="text-body-secondary">The question you are editing, as workers see it</small>
          </div>
        </div>

        <div class="ce-phone" style="--ce-accent: {{ $accent }}">
          <div class="ce-phone-screen">
            <div class="ce-status" aria-hidden="true">
              <span>9:41</span>
              <span><i class="ri-signal-wifi-fill"></i><i class="ri-battery-2-fill"></i></span>
            </div>
            <div class="ce-appbar">
              <i class="ri-close-line" aria-hidden="true"></i>
              <span>{{ $appSection }}</span>
              <span></span>
            </div>
            <div class="qe-pscreen">
              <div class="qe-pprogress" aria-hidden="true"><span data-qe-p="progress"></span></div>
              <small class="qe-pstep" data-qe-p="step">Question 1 of 1</small>
              <div class="qe-pquestion" data-qe-p="question"></div>
              <div class="qe-poptions" data-qe-p="options"></div>
              <div class="qe-pnext" aria-hidden="true"><span data-qe-p="next">Next</span></div>
            </div>
          </div>
        </div>
        <p class="ce-preview-note">A close approximation: the app adapts to each phone's screen and language.</p>
      </aside>
    </div>

    <div class="ce-footer">
      <small class="text-body-secondary d-none d-md-block" data-qe-footer-hint></small>
      <div class="d-flex gap-2 ms-auto">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancel</button>
        <button type="submit" class="btn btn-primary data-submit" data-qe-submit><i class="ri-save-3-line me-1"></i><span>Save question</span></button>
      </div>
    </div>
  </form>

  {{-- One question: its text and options. Cloned by the script for every question in the panel. --}}
  <template data-qe-template>
    <section class="ce-section qe-card" data-qe-card>
      <header class="ce-section-head">
        <span class="ce-section-icon qe-number" data-qe-number>1</span>
        <div class="min-w-0">
          <h6 class="mb-0" data-qe-heading>Question 1</h6>
          <small class="text-body-secondary" data-qe-hint></small>
        </div>
        <button type="button" class="btn btn-sm btn-text-danger ms-auto" data-qe-remove title="Remove this question" aria-label="Remove this question">
          <i class="ri-delete-bin-7-line"></i>
        </button>
      </header>
      <div class="ce-section-body">
        <div class="ce-field">
          <div class="ce-label-row">
            <label class="form-label" data-qe-question-label>Question <span class="text-danger" aria-hidden="true">*</span></label>
            <span class="ce-counter" data-qe-counter></span>
          </div>
          <textarea class="form-control" rows="1" maxlength="1000" data-qe-question data-qe-grow
            placeholder="@if ($kind === 'quiz')e.g. What is the first step in the fire safety procedure?@else e.g. How satisfied are you with your work environment?@endif"></textarea>
          <div class="invalid-feedback" data-qe-error="question"></div>
        </div>
        <div class="ce-field">
          <div class="ce-label-row">
            <label class="form-label">Options <span class="text-danger" aria-hidden="true">*</span></label>
            <small class="text-body-secondary" data-qe-options-help></small>
          </div>
          <div class="qe-options" data-qe-options></div>
          @if ($kind === 'survey')
            <button type="button" class="btn btn-sm btn-outline-primary mt-2" data-qe-add-option>
              <i class="ri-add-line me-1"></i>Add option
            </button>
          @endif
          <div class="invalid-feedback" data-qe-error="options"></div>
          <div class="invalid-feedback" data-qe-error="answer"></div>
        </div>
      </div>
    </section>
  </template>
</div>
