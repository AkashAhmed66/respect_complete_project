@extends('layouts/layoutMaster')

@section('title', 'Tutorial')

@section('page-script')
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
@endsection

@section('content')
  <div class="mb-6">
    <h4 class="mb-1">Tutorial</h4>
    <p class="mb-0 text-body-secondary">Short video lessons on using the dashboard, from signing in to publishing content and answering grievances.</p>
  </div>

  @if ($lessons->isEmpty())
    <div class="card">
      <div class="card-body text-center py-10">
        <i class="ri-film-line ri-48px text-body-secondary mb-2"></i>
        <h5 class="mb-1">No tutorial videos yet</h5>
        <p class="mb-0 text-body-secondary">Videos placed in <code>public/videos</code> appear here.</p>
      </div>
    </div>
  @else
    <div class="row g-6">
      <div class="col-xl-8">
        <div class="card">
          <div class="ratio ratio-16x9 bg-black rounded-top">
            <video id="tutorial-player" controls preload="metadata" controlsList="nodownload">
              Your browser does not support the video tag.
            </video>
          </div>
          <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
              <h5 id="tutorial-title" class="mb-1"></h5>
              <span id="tutorial-position" class="text-body-secondary"></span>
            </div>
            <div class="d-flex gap-2">
              <button type="button" id="tutorial-prev" class="btn btn-outline-secondary">
                <i class="ri-arrow-left-s-line me-1" aria-hidden="true"></i>Previous
              </button>
              <button type="button" id="tutorial-next" class="btn btn-primary">
                Next<i class="ri-arrow-right-s-line ms-1" aria-hidden="true"></i>
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-4">
        <div class="card h-100">
          <div class="card-header pb-2">
            <h5 class="card-title mb-0">Lessons</h5>
          </div>
          <div class="list-group list-group-flush rx-lessons">
            @foreach ($lessons as $lesson)
              <button type="button" class="list-group-item list-group-item-action d-flex align-items-center gap-3"
                      data-lesson data-url="{{ $lesson['url'] }}" data-title="{{ $lesson['title'] }}">
                <span class="rx-lesson-number">{{ $lesson['number'] }}</span>
                <span class="flex-grow-1 text-start">{{ $lesson['title'] }}</span>
                <i class="ri-play-circle-line ri-22px rx-lesson-play" aria-hidden="true"></i>
              </button>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  @endif
@endsection
