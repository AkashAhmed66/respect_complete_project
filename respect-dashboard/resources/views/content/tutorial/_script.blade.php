<script>
  document.addEventListener('DOMContentLoaded', function () {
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
      el.addEventListener('click', function () { show(index, true); });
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
