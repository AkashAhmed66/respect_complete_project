@php
  use Illuminate\Support\Facades\Crypt;
  $customizerHidden = 'customizer-hide';
  $user = auth()->user();
@endphp

@extends('layouts/blankLayout')

@section('title', 'Choose a factory')

@section('page-style')
  @vite([
    'resources/assets/vendor/scss/pages/respect-entry.scss'
  ])
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const search = document.getElementById('factory-search');
      const cards = Array.from(document.querySelectorAll('[data-factory-search]'));
      const noMatch = document.getElementById('factory-no-match');
      const noMatchTerm = document.getElementById('factory-no-match-term');
      if (!search) return;

      search.addEventListener('input', function () {
        const term = search.value.trim().toLowerCase();
        let shown = 0;
        cards.forEach(function (card) {
          const match = card.dataset.factorySearch.includes(term);
          card.hidden = !match;
          if (match) shown++;
        });
        noMatchTerm.textContent = search.value.trim();
        noMatch.hidden = shown > 0;
      });
    });
  </script>
@endsection

@section('content')
  <div class="rx-entry">
    <header class="rx-topbar">
      <a href="{{ url('/') }}" class="rx-wordmark">
        <span class="app-brand-logo">@include('_partials.macros', ['width' => 25, 'withbg' => 'var(--bs-primary)'])</span>
        <span>{{ config('variables.templateName') }}</span>
      </a>

      <div class="rx-topbar-actions">
        @if ($canOpenPlatform)
          <a href="{{ route('super.admin') }}" class="btn btn-sm btn-label-primary">
            <i class="ri-arrow-left-line me-1" aria-hidden="true"></i>Back to super admin
          </a>
        @elseif ($canGoBack)
          <a href="{{ route('factory-back') }}" class="btn btn-sm btn-label-primary">
            <i class="ri-arrow-left-line me-1" aria-hidden="true"></i>Back to dashboard
          </a>
        @endif
        <div class="rx-user">
          <div>
            <strong>{{ $user->name }}</strong>
            <span>{{ $user->role?->name ?? 'User' }}</span>
          </div>
          <form method="POST" action="{{ route('logout') }}" class="m-0">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary">
              <i class="ri-logout-box-r-line me-1" aria-hidden="true"></i>Sign out
            </button>
          </form>
        </div>
      </div>
    </header>

    <main class="rx-chooser">
      <div class="rx-chooser-head">
        <div>
          <h1>Choose a factory</h1>
          <p>Open a factory to manage its content and see its reports. You can switch again from the dashboard.</p>
        </div>
        @if ($factories->count() > 1)
          <div class="rx-search">
            <label for="factory-search" class="visually-hidden">Search factories</label>
            <div class="input-group input-group-merge">
              <span class="input-group-text"><i class="ri-search-line" aria-hidden="true"></i></span>
              <input type="search" id="factory-search" class="form-control" placeholder="Search by name or location" autocomplete="off">
            </div>
          </div>
        @endif
      </div>

      @if ($canOpenPlatform)
        <a href="{{ route('super.admin') }}" class="rx-platform">
          <svg class="rx-platform-thread" viewBox="0 0 300 100" preserveAspectRatio="none" aria-hidden="true">
            <path class="rx-stitch rx-stitch-draw" d="M0 80 C 90 20, 180 110, 300 30" />
          </svg>
          <div class="position-relative">
            <h2>Platform overview</h2>
            <p>Figures and content across all {{ $factories->count() }} factories, and the factory and brand settings.</p>
          </div>
          <i class="ri-arrow-right-line" aria-hidden="true"></i>
        </a>
      @endif

      @if ($factories->isEmpty())
        <div class="rx-empty">
          <h2>No factories assigned yet</h2>
          <p>Ask a Respect administrator to assign a factory to your account, then sign in again.</p>
        </div>
      @else
        <div class="rx-factory-grid">
          @foreach ($factories as $factory)
            <a href="{{ route('brand.setFactoryId', Crypt::encryptString($factory->id)) }}"
               class="rx-factory"
               data-factory-search="{{ \Illuminate\Support\Str::lower($factory->name.' '.$factory->location) }}">
              <img src="{{ $factory->imageUrl ? asset('images/'.$factory->imageUrl) : asset('images/factory.jpg') }}" alt="" loading="lazy">
              <div class="rx-factory-body">
                <h3>{{ $factory->name }}</h3>
                <span class="rx-factory-meta">
                  <i class="ri-map-pin-line" aria-hidden="true"></i>
                  {{ $factory->location ?: 'No location given' }}
                </span>
                <div class="rx-factory-foot">
                  @if ((int) $factory->suspand === 1)
                    <span class="badge bg-label-danger">Suspended</span>
                  @else
                    <span class="rx-factory-workers">{{ number_format((int) $factory->number_of_workers) }} workers</span>
                  @endif
                  <span>Open <i class="ri-arrow-right-s-line" aria-hidden="true"></i></span>
                </div>
              </div>
            </a>
          @endforeach
        </div>
        <div id="factory-no-match" class="rx-empty mt-4" hidden>
          <h2>No factory matches "<span id="factory-no-match-term"></span>"</h2>
          <p>Check the spelling, or search by location instead.</p>
        </div>
      @endif
    </main>
  </div>
@endsection
