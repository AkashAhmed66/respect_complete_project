@php
  use Illuminate\Support\Facades\Crypt;
  use Illuminate\Support\Str;
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Choose a factory')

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
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-4 mb-6 rx-page-head">
    <div class="rx-head-text">
      <h4 class="mb-1">Choose a factory</h4>
      <p class="mb-0 text-body-secondary">Open a factory to manage its content and see its reports. You can switch again from the top bar.</p>
    </div>
    <div class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-3 flex-shrink-0 rx-page-actions">
      @if ($factories->count() > 1)
        <div class="rx-search-box">
          <label for="factory-search" class="visually-hidden">Search factories</label>
          <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="ri-search-line" aria-hidden="true"></i></span>
            <input type="search" id="factory-search" class="form-control" placeholder="Search by name or location" autocomplete="off">
          </div>
        </div>
      @endif
      @if ($canOpenPlatform)
        <a href="{{ route('super.admin') }}" class="btn btn-label-primary text-nowrap">
          <i class="ri-arrow-left-line me-1" aria-hidden="true"></i>Back to super admin
        </a>
      @elseif ($canGoBack)
        <a href="{{ route('dashboard-analytics') }}" class="btn btn-label-primary text-nowrap">
          <i class="ri-arrow-left-line me-1" aria-hidden="true"></i>Back to dashboard
        </a>
      @endif
    </div>
  </div>

  @if ($canOpenPlatform)
    <a href="{{ route('super.admin') }}" class="card bg-label-primary mb-6 text-decoration-none rx-card-link">
      <div class="card-body d-flex align-items-center justify-content-between gap-4">
        <div class="d-flex align-items-center gap-4">
          <span class="avatar avatar-lg"><span class="avatar-initial rounded bg-primary"><i class="ri-global-line ri-24px"></i></span></span>
          <div>
            <h5 class="mb-1 text-heading">Platform overview</h5>
            <p class="mb-0 text-body">Figures and content across all {{ $factories->count() }} factories, and the factory and brand settings.</p>
          </div>
        </div>
        <i class="ri-arrow-right-line ri-24px text-primary" aria-hidden="true"></i>
      </div>
    </a>
  @endif

  @if ($factories->isEmpty())
    <div class="card">
      <div class="card-body text-center py-10">
        <h5 class="mb-1">No factories assigned yet</h5>
        <p class="mb-0 text-body-secondary">Ask a Respect administrator to assign a factory to your account, then sign in again.</p>
      </div>
    </div>
  @else
    <div class="row g-6">
      @foreach ($factories as $factory)
        <div class="col-xl-3 col-lg-4 col-md-6" data-factory-search="{{ Str::lower($factory->name.' '.$factory->location) }}">
          <a href="{{ route('brand.setFactoryId', Crypt::encryptString($factory->id)) }}" class="card h-100 text-decoration-none rx-card-link">
            <img class="card-img-top rx-factory-image" src="{{ $factory->imageUrl ? asset('images/'.$factory->imageUrl) : asset('images/factory.jpg') }}" alt="" loading="lazy">
            <div class="card-body d-flex flex-column">
              <h5 class="mb-1 text-heading">{{ $factory->name }}</h5>
              <span class="text-body-secondary mb-4">
                <i class="ri-map-pin-line me-1" aria-hidden="true"></i>{{ $factory->location ?: 'No location given' }}
              </span>
              <div class="d-flex align-items-center justify-content-between mt-auto">
                @if ((int) $factory->suspand === 1)
                  <span class="badge bg-label-danger">Suspended</span>
                @else
                  <span class="text-body-secondary">{{ number_format((int) $factory->workers_count) }} {{ Str::plural('worker', (int) $factory->workers_count) }}</span>
                @endif
                <span class="text-primary fw-medium">Open<i class="ri-arrow-right-s-line" aria-hidden="true"></i></span>
              </div>
            </div>
          </a>
        </div>
      @endforeach
    </div>
    <div id="factory-no-match" class="card mt-6" hidden>
      <div class="card-body text-center py-10">
        <h5 class="mb-1">No factory matches "<span id="factory-no-match-term"></span>"</h5>
        <p class="mb-0 text-body-secondary">Check the spelling, or search by location instead.</p>
      </div>
    </div>
  @endif
@endsection
