/**
 * The question editor panel (x-question-editor.panel) for quizzes and satisfaction surveys.
 *
 *  - Adding: several questions can be written in one panel and saved together (one request, all or nothing).
 *  - Editing: one question, saved through the existing single-question endpoint, with option numbers kept
 *    (stored answers refer to them).
 *  - A live phone preview shows the question being edited.
 *
 * The page script keeps the table; it calls `create()` when the panel opens for new questions and `edit(record)`
 * once an existing question is loaded, and gets `onSaved()` after a save.
 */

import './content-editor.scss';
import './question-editor.scss';
import { notifyError, notifySuccess, setBusy } from './dashboard';

const MAX_QUESTIONS = 30;

/** Option number (1-based) of the filled options, in order. */
const filled = values => values.map((value, index) => ({ value: value.trim(), number: index + 1 })).filter(o => o.value !== '');

export function initQuestionEditor({ form, offcanvas, onSaved = () => {} }) {
  if (!form) return null;

  const kind = form.dataset.qeKind; // 'quiz' | 'survey'
  const parentField = form.dataset.qeParentField;
  const parentId = form.dataset.qeParentId;
  const singleUrl = form.dataset.qeSingleUrl;
  const manyUrl = form.dataset.qeManyUrl;
  const maxOptions = Number(form.dataset.qeMaxOptions) || 10;
  const minOptions = Number(form.dataset.qeMinOptions) || 2;
  const defaultOptions = Number(form.dataset.qeDefaultOptions) || 5;
  const isQuiz = kind === 'quiz';

  const root = offcanvas && offcanvas.length ? offcanvas[0] : form.closest('.offcanvas');
  const list = form.querySelector('[data-qe-cards]');
  const template = root.querySelector('[data-qe-template]');
  const addQuestion = form.querySelector('[data-qe-add-question]');
  const submit = form.querySelector('[data-qe-submit]');
  // setBusy() rebuilds the button's HTML, so the label is looked up each time instead of kept.
  const submitLabel = () => submit.querySelector('span');
  const footerHint = form.querySelector('[data-qe-footer-hint]');
  const formError = form.querySelector('[data-qe-form-error]');
  const title = document.getElementById('offcanvasAddUserLabel');
  const preview = name => form.querySelectorAll(`[data-qe-p="${name}"]`);

  let mode = 'create'; // 'create' | 'edit'
  let editingId = null;
  let cardSeq = 0;
  let active = null;

  const cards = () => Array.from(list.querySelectorAll('[data-qe-card]'));

  /* ---------- Option rows ---------- */

  function optionRow(card, value, index) {
    const number = index + 1;
    const row = document.createElement('div');
    row.className = 'qe-option';
    row.dataset.qeOption = '';

    if (isQuiz) {
      // The radio marks the correct answer.
      const radio = document.createElement('input');
      radio.type = 'radio';
      radio.className = 'qe-correct';
      radio.name = `qe-correct-${card.dataset.qeId}`;
      radio.value = String(number);
      radio.title = 'Mark as the correct answer';
      radio.setAttribute('aria-label', `Option ${number} is the correct answer`);
      row.append(radio);
    } else {
      const badge = document.createElement('span');
      badge.className = 'qe-option-number';
      badge.textContent = String(number);
      row.append(badge);
    }

    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'form-control';
    input.maxLength = 255;
    input.value = value ?? '';
    input.placeholder = `Option ${number}${number <= minOptions ? ' (required)' : ''}`;
    input.setAttribute('aria-label', `Option ${number}`);
    input.dataset.qeOptionInput = '';
    row.append(input);

    if (!isQuiz) {
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'btn btn-sm btn-text-secondary qe-option-remove';
      remove.dataset.qeRemoveOption = '';
      remove.title = `Remove option ${number}`;
      remove.setAttribute('aria-label', `Remove option ${number}`);
      remove.innerHTML = '<i class="ri-close-line"></i>';
      row.append(remove);
    }
    return row;
  }

  const optionInputs = card => Array.from(card.querySelectorAll('[data-qe-option-input]'));
  const optionValues = card => optionInputs(card).map(input => input.value);
  const correctNumber = card => Number(card.querySelector('.qe-correct:checked')?.value) || null;

  /** Draw the option rows for `values`, keeping the correct answer (quiz) selected. */
  function renderOptions(card, values, correct = correctNumber(card)) {
    const holder = card.querySelector('[data-qe-options]');
    holder.replaceChildren(...values.map((value, index) => optionRow(card, value, index)));
    if (isQuiz && correct) {
      const radio = holder.querySelector(`.qe-correct[value="${correct}"]`);
      if (radio) radio.checked = true;
    }
    const add = card.querySelector('[data-qe-add-option]');
    if (add) add.disabled = values.length >= maxOptions;
    card.querySelector('[data-qe-options-help]').textContent = isQuiz
      ? 'Tick the correct answer. Two to four options.'
      : `Two to ${maxOptions} options, in the order workers see them.`;
  }

  /* ---------- Question cards ---------- */

  function addCard(values = {}) {
    const card = template.content.firstElementChild.cloneNode(true);
    card.dataset.qeId = String(++cardSeq);
    card.querySelector('[data-qe-question]').value = values.question ?? '';
    const options = values.options ?? Array(isQuiz ? 4 : defaultOptions).fill('');
    list.append(card);
    renderOptions(card, options, values.correct ?? null);
    renumber();
    updateCounter(card);
    autoGrow(card.querySelector('[data-qe-question]'));
    setActive(card);
    return card;
  }

  function renumber() {
    const all = cards();
    all.forEach((card, index) => {
      card.querySelector('[data-qe-number]').textContent = String(index + 1);
      card.querySelector('[data-qe-heading]').textContent = mode === 'edit' ? 'Question' : `Question ${index + 1}`;
      card.querySelector('[data-qe-remove]').hidden = mode === 'edit' || all.length === 1;
    });
    refreshFooter();
    updatePreview();
  }

  function setActive(card) {
    active = card;
    cards().forEach(c => c.classList.toggle('is-active', c === card));
    updatePreview();
  }

  function updateCounter(card) {
    const textarea = card.querySelector('[data-qe-question]');
    card.querySelector('[data-qe-counter]').textContent = `${textarea.value.length.toLocaleString()} / ${textarea.maxLength.toLocaleString()}`;
  }

  function autoGrow(textarea) {
    textarea.style.height = 'auto';
    // Hidden (width 0) panels report a huge height; wait until it is visible.
    if (textarea.offsetParent === null) return;
    textarea.style.height = `${Math.min(textarea.scrollHeight + 2, 220)}px`;
  }

  function refreshFooter() {
    const count = cards().length;
    if (mode === 'edit') {
      submitLabel().textContent = 'Save changes';
      footerHint.textContent = 'Changes show in the app straight away.';
    } else {
      submitLabel().textContent = count === 1 ? 'Save question' : `Save ${count} questions`;
      footerHint.textContent =
        count === 1
          ? 'Need more? Add another question below and save them all together.'
          : `${count} questions will be saved together.`;
    }
    addQuestion.hidden = mode === 'edit';
    addQuestion.disabled = count >= MAX_QUESTIONS;
  }

  /* ---------- Preview ---------- */

  function updatePreview() {
    const all = cards();
    if (!all.length) return;
    const card = active && all.includes(active) ? active : all[0];
    const index = all.indexOf(card);

    preview('step').forEach(el => (el.textContent = `Question ${index + 1} of ${all.length}`));
    preview('progress').forEach(el => (el.style.width = `${((index + 1) / all.length) * 100}%`));
    preview('question').forEach(el => {
      const text = card.querySelector('[data-qe-question]').value.trim();
      el.textContent = text || 'Your question appears here';
      el.classList.toggle('is-placeholder', !text);
    });
    preview('next').forEach(el => (el.textContent = index === all.length - 1 ? 'Finish' : 'Next'));

    const correct = correctNumber(card);
    const rows = optionValues(card).map((value, i) => {
      const row = document.createElement('div');
      row.className = 'qe-poption';
      if (isQuiz && correct === i + 1) row.classList.add('is-correct');
      const mark = document.createElement('span');
      mark.className = 'qe-pmark';
      const label = document.createElement('span');
      label.textContent = value.trim() || `Option ${i + 1}`;
      if (!value.trim()) label.classList.add('is-placeholder');
      row.append(mark, label);
      return row;
    });
    preview('options').forEach(el => el.replaceChildren(...rows.map(row => row.cloneNode(true))));
  }

  /* ---------- Errors ---------- */

  function clearErrors() {
    form.querySelectorAll('[data-qe-error]').forEach(el => {
      el.textContent = '';
      el.classList.remove('d-block');
    });
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    form.querySelectorAll('.qe-card.has-error').forEach(el => el.classList.remove('has-error'));
    formError.hidden = true;
  }

  function showError(card, field, message, control) {
    const el = card.querySelector(`[data-qe-error="${field}"]`);
    if (el) {
      el.textContent = message;
      el.classList.add('d-block');
    }
    control?.classList.add('is-invalid');
    card.classList.add('has-error');
  }

  /* ---------- Reading and checking the form ---------- */

  /** What the form holds as plain data. New questions have their options packed (no gaps in the numbering). */
  function read(card) {
    const options = optionValues(card);
    const correct = correctNumber(card);
    return {
      question: card.querySelector('[data-qe-question]').value.trim(),
      options,
      correct,
    };
  }

  /** Check every question; returns the first card with a problem (and marks all of them). */
  function validate() {
    clearErrors();
    let first = null;
    cards().forEach(card => {
      const data = read(card);
      const questionInput = card.querySelector('[data-qe-question]');
      let bad = false;

      if (data.question === '') {
        showError(card, 'question', 'Please write the question.', questionInput);
        bad = true;
      }

      const given = filled(data.options);
      if (mode === 'edit' && !isQuiz) {
        // Option numbers are kept as they are; the first two must be filled.
        const missing = data.options.slice(0, minOptions).findIndex(value => value.trim() === '');
        if (missing !== -1) {
          showError(card, 'options', `Please enter option ${missing + 1}.`, optionInputs(card)[missing]);
          bad = true;
        }
      } else if (given.length < minOptions) {
        const firstEmpty = optionInputs(card).find(input => input.value.trim() === '');
        showError(card, 'options', `Give at least ${minOptions} options.`, firstEmpty);
        bad = true;
      }

      if (isQuiz) {
        if (!data.correct) {
          showError(card, 'answer', 'Tick the correct answer.');
          bad = true;
        } else if (data.options[data.correct - 1].trim() === '') {
          showError(card, 'answer', 'The correct answer must be one of the options you filled in.');
          bad = true;
        }
      }

      if (bad && !first) first = card;
    });
    return first;
  }

  /** The payload of one new question: filled options only, renumbered from 1. */
  function packed(data) {
    const given = filled(data.options);
    const payload = { question: data.question };
    given.forEach((option, index) => (payload[`option${index + 1}`] = option.value));
    if (isQuiz) payload.answer = given.findIndex(option => option.number === data.correct) + 1;
    return payload;
  }

  /** The payload of an edited question: options keep their numbers (answers already given refer to them). */
  function inPlace(data) {
    const payload = { question: data.question };
    data.options.forEach((value, index) => (payload[`option${index + 1}`] = value.trim()));
    if (isQuiz) payload.answer = data.correct;
    return payload;
  }

  /* ---------- Saving ---------- */

  /** Show the server's messages ("questions.2.option1": ...) on the right question. */
  function showServerErrors(xhr) {
    const errors = xhr?.status === 422 ? xhr.responseJSON?.errors : null;
    if (!errors) return false;
    const all = cards();
    let shown = false;
    Object.entries(errors).forEach(([key, messages]) => {
      const match = key.match(/^questions\.(\d+)\.(\w+)$/);
      const card = match ? all[Number(match[1])] : all[0];
      const field = match ? match[2] : key;
      if (!card) return;
      const slot = field === 'question' ? 'question' : field === 'answer' ? 'answer' : 'options';
      showError(card, slot, String(messages[0]).replace(/questions\.\d+\./, ''));
      shown = true;
    });
    if (shown) {
      const bad = list.querySelector('.has-error');
      bad?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    return shown;
  }

  form.addEventListener('submit', event => {
    event.preventDefault();
    const invalid = validate();
    if (invalid) {
      invalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      invalid.querySelector('.is-invalid')?.focus();
      return;
    }

    setBusy(form, true);
    const done = () => setBusy(form, false);

    if (mode === 'edit') {
      const data = read(cards()[0]);
      $.ajax({
        url: singleUrl,
        type: 'POST',
        data: { id: editingId, [parentField]: parentId, ...inPlace(data) },
        success() {
          $(root).offcanvas('hide');
          notifySuccess('Question saved', '');
          onSaved(1);
        },
        error(xhr) {
          if (!showServerErrors(xhr)) notifyError('Not saved', xhr);
        },
        complete: done
      });
      return;
    }

    const questions = cards().map(card => packed(read(card)));
    $.ajax({
      url: manyUrl,
      type: 'POST',
      contentType: 'application/json',
      data: JSON.stringify({ [parentField]: Number(parentId), questions }),
      success(response) {
        const count = Number(response?.created) || questions.length;
        $(root).offcanvas('hide');
        notifySuccess(count === 1 ? 'Question added' : `${count} questions added`, '');
        onSaved(count);
      },
      error(xhr) {
        if (!showServerErrors(xhr)) notifyError('Not saved', xhr);
      },
      complete: done
    });
  });

  /* ---------- Events ---------- */

  addQuestion.addEventListener('click', () => {
    if (cards().length >= MAX_QUESTIONS) return;
    const card = addCard();
    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    card.querySelector('[data-qe-question]').focus({ preventScroll: true });
  });

  list.addEventListener('input', event => {
    const card = event.target.closest('[data-qe-card]');
    if (!card) return;
    if (event.target.matches('[data-qe-question]')) {
      updateCounter(card);
      autoGrow(event.target);
    }
    event.target.classList.remove('is-invalid');
    setActive(card);
  });

  list.addEventListener('change', event => {
    const card = event.target.closest('[data-qe-card]');
    if (card && event.target.matches('.qe-correct')) {
      card.querySelector('[data-qe-error="answer"]').classList.remove('d-block');
      updatePreview();
    }
  });

  list.addEventListener('focusin', event => {
    const card = event.target.closest('[data-qe-card]');
    if (card && card !== active) setActive(card);
  });

  list.addEventListener('click', event => {
    const card = event.target.closest('[data-qe-card]');
    if (!card) return;

    if (event.target.closest('[data-qe-remove]')) {
      if (cards().length === 1) return;
      const next = card.nextElementSibling ?? card.previousElementSibling;
      card.remove();
      renumber();
      setActive(next);
      return;
    }

    if (event.target.closest('[data-qe-add-option]')) {
      const values = optionValues(card);
      if (values.length >= maxOptions) return;
      renderOptions(card, [...values, '']);
      optionInputs(card).at(-1).focus();
      updatePreview();
      return;
    }

    const removeOption = event.target.closest('[data-qe-remove-option]');
    if (removeOption) {
      const values = optionValues(card);
      if (values.length <= minOptions) return;
      const index = Array.from(card.querySelectorAll('[data-qe-option]')).indexOf(removeOption.closest('[data-qe-option]'));
      values.splice(index, 1);
      renderOptions(card, values);
      updatePreview();
    }
  });

  // Text boxes are measured while the panel is hidden when first filled, so fit them once it is shown.
  root.addEventListener('shown.bs.offcanvas', () => {
    cards().forEach(card => autoGrow(card.querySelector('[data-qe-question]')));
  });

  // When the panel closes, start the next opening from a clean form.
  root.addEventListener('hidden.bs.offcanvas', () => {
    clearErrors();
    list.replaceChildren();
    editingId = null;
    active = null;
  });

  /* ---------- Public ---------- */

  function open(next, title_) {
    mode = next;
    clearErrors();
    list.replaceChildren();
    cardSeq = 0;
    active = null;
    if (title) title.textContent = title_;
  }

  return {
    /** The panel opens to write new questions: one empty question, more can be added. */
    create() {
      open('create', 'Add questions');
      document.getElementById('data_id').value = -1;
      editingId = null;
      addCard();
      refreshFooter();
    },
    /** The panel opens with an existing question loaded from the server. */
    edit(record) {
      open('edit', 'Edit question');
      editingId = record.id;
      document.getElementById('data_id').value = record.id;
      const count = isQuiz ? 4 : maxOptions;
      let options = Array.from({ length: count }, (_, i) => record[`option${i + 1}`] || '');
      if (!isQuiz) {
        // Up to the last filled option, keeping a blank one in between so the numbers (which stored answers
        // refer to) do not move.
        while (options.length > minOptions && options.at(-1) === '') options.pop();
      }
      addCard({ question: record.questions ?? '', options, correct: isQuiz ? Number(record.answer) || null : null });
      refreshFooter();
    }
  };
}
