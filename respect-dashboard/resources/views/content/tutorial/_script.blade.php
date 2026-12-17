<script>
  document.addEventListener('DOMContentLoaded', function () {
    // Super admin controls: fill the rename / delete dialogs from the clicked lesson.
    document.querySelectorAll('[data-rename]').forEach(function (button) {
      button.addEventListener('click', function () {
        document.getElementById('rename-video-file').value = button.dataset.file;
        document.getElementById('rename-video-position').value = button.dataset.position || '';
        document.getElementById('rename-video-name').value = button.dataset.title;
      });
    });
    document.querySelectorAll('[data-delete]').forEach(function (button) {
      button.addEventListener('click', function () {
        document.getElementById('delete-video-file').value = button.dataset.file;
        document.getElementById('delete-video-name').textContent = button.dataset.title;
      });
    });
    // Uploads can take a while: show it and stop double submits.
    document.querySelectorAll('form[data-busy]').forEach(function (form) {
      form.addEventListener('submit', function () {
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        submit.textContent = form.dataset.busy;
      });
    });

    const player = document.getElementById('tutorial-player');
    const title = document.getElementById('tutorial-title');
    const position = document.getElementById('tutorial-position');
    const previous = document.getElementById('tutorial-prev');
    const next = document.getElementById('tutorial-next');
    const items = Array.from(document.querySelectorAll('[data-lesson]'));
    if (!player || items.length === 0) return;

    let current = 0;

    function show(index, autoplay) {
      current = Math.max(0, Math.min(items.length - 1, index));
      const item = items[current];
      items.forEach(function (el) {
        const active = el === item;
        el.classList.toggle('active', active);
        el.setAttribute('aria-current', active ? 'true' : 'false');
      });
      player.src = item.dataset.url;
      title.textContent = item.dataset.title;
      position.textContent = 'Lesson ' + (current + 1) + ' of ' + items.length;
      previous.disabled = current === 0;
      next.disabled = current === items.length - 1;
      if (autoplay) player.play().catch(function () {});
    }

    items.forEach(function (el, index) {
      el.addEventListener('click', function (event) {
        // The edit and delete buttons inside a row are not "play".
        if (event.target.closest('[data-rename], [data-delete]')) return;
        show(index, true);
      });
      el.addEventListener('keydown', function (event) {
        if (event.target !== el) return;
        if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault();
          show(index, true);
        }
      });
    });
    previous.addEventListener('click', function () { show(current - 1, true); });
    next.addEventListener('click', function () { show(current + 1, true); });
    // Keep going with the next lesson when one finishes.
    player.addEventListener('ended', function () {
      if (current < items.length - 1) show(current + 1, true);
    });

    show(0, false);
  });
</script>
