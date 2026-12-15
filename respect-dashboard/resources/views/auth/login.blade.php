@php
  $customizerHidden = 'customizer-hide';
@endphp

@extends('layouts/blankLayout')

@section('title', 'Sign in')

@section('vendor-style')
  @vite([
    'resources/assets/vendor/libs/@form-validation/form-validation.scss'
  ])
@endsection

@section('page-style')
  @vite([
    'resources/assets/vendor/scss/pages/respect-entry.scss'
  ])
@endsection

@section('vendor-script')
  @vite([
    'resources/assets/vendor/libs/@form-validation/popular.js',
    'resources/assets/vendor/libs/@form-validation/bootstrap5.js',
    'resources/assets/vendor/libs/@form-validation/auto-focus.js'
  ])
@endsection

@section('page-script')
  @vite([
    'resources/assets/js/pages-auth.js'
  ])
@endsection

@section('content')
  <div class="rx-entry rx-login">
    <aside class="rx-brand" aria-label="About Respect">
      <svg class="rx-brand-thread" viewBox="0 0 500 900" preserveAspectRatio="none" aria-hidden="true">
        <path class="rx-stitch rx-stitch-draw" d="M-20 118 C 200 98, 330 138, 520 108" />
      </svg>

      <a href="{{ url('/') }}" class="rx-wordmark">
        <span class="app-brand-logo">@include('_partials.macros', ['width' => 25, 'withbg' => 'var(--bs-primary)'])</span>
        <span>{{ config('variables.templateName') }}</span>
      </a>

      <div class="rx-brand-copy">
        <h1>Every voice on the factory floor, heard and answered.</h1>
        <svg class="rx-stitch-rule" viewBox="0 0 120 8" aria-hidden="true">
          <path class="rx-stitch" d="M2 4 H118" />
        </svg>
        <p>The admin portal for the Respect worker app. Reach every department, answer every grievance and see how your people are doing.</p>

        <ul class="rx-capabilities">
          <li>
            <i class="ri-megaphone-line" aria-hidden="true"></i>
            <div><strong>Share what matters</strong><span>Notices, tips and training reach the right departments on their phones.</span></div>
          </li>
          <li>
            <i class="ri-chat-heart-line" aria-hidden="true"></i>
            <div><strong>Answer grievances</strong><span>Reply to workers and keep each conversation on record until it is resolved.</span></div>
          </li>
          <li>
            <i class="ri-bar-chart-box-line" aria-hidden="true"></i>
            <div><strong>Measure wellbeing</strong><span>Run quizzes and satisfaction surveys, then read the results by factory.</span></div>
          </li>
        </ul>
      </div>

      @if (is_file(public_path('images/qrcode/qrcode.jpg')))
        <div class="rx-app-card">
          <img src="{{ asset('images/qrcode/qrcode.jpg') }}" alt="QR code to get the Respect mobile app" width="112" height="112">
          <div>
            <h3>Get the Respect app</h3>
            <p>Workers: scan the code with your phone's camera to install the app and share your voice.</p>
          </div>
          <div class="rx-store" aria-label="Available on Google Play">
            @include('_partials.play-store-icon', ['size' => 36])
            <span>Google Play</span>
          </div>
        </div>
      @endif

      <p class="rx-brand-footer mb-0">&copy; {{ date('Y') }} {{ config('variables.creatorName') }}</p>
    </aside>

    <main class="rx-form-side">
      <div class="rx-form">
        <a href="{{ url('/') }}" class="rx-wordmark rx-form-logo">
          <span class="app-brand-logo">@include('_partials.macros', ['width' => 25, 'withbg' => 'var(--bs-primary)'])</span>
          <span>{{ config('variables.templateName') }}</span>
        </a>

        <h2>Sign in</h2>
        <p class="rx-lede">Use the email and password your administrator gave you.</p>

        @foreach (['suspand', 'employee'] as $flash)
          @if (session($flash))
            <div class="alert alert-danger" role="alert">{{ session($flash) }}</div>
          @endif
        @endforeach
        @if (session('status'))
          <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            @foreach ($errors->all() as $error)
              <div>{{ $error }}</div>
            @endforeach
          </div>
        @endif

        <form id="formAuthentication" action="{{ route('login') }}" method="POST" novalidate>
          @csrf
          <div class="form-floating form-floating-outline mb-5">
            <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="name@company.com" autocomplete="username" autofocus required>
            <label for="email">Email</label>
          </div>
          {{-- Each field's row needs .mb-5: pages-auth.js finds rows by that class (rowSelector) and fails without it. --}}
          <div class="mb-5">
            <div class="form-password-toggle">
              <div class="input-group input-group-merge">
                <div class="form-floating form-floating-outline">
                  <input type="password" id="password" class="form-control" name="password" placeholder="Password" autocomplete="current-password" required>
                  <label for="password">Password</label>
                </div>
                <span class="input-group-text cursor-pointer" role="button" tabindex="0" aria-label="Show or hide the password"><i class="ri-eye-off-line"></i></span>
              </div>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-5">
            <div class="form-check mb-0">
              <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
              <label class="form-check-label" for="remember">Keep me signed in</label>
            </div>
            <a href="{{ route('password.request') }}">Forgot password?</a>
          </div>
          <button class="btn btn-primary w-100" type="submit">Sign in</button>
        </form>

        <p class="rx-note">Employees use the Respect mobile app. This portal is for factory admins, brands and the Respect team.</p>
      </div>
    </main>
  </div>
@endsection
