@php
  $customizerHidden = 'customizer-hide';
@endphp

@extends('layouts/blankLayout')

@section('title', 'Tutorial')

@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/respect-entry.scss'])
@endsection

@section('page-script')
  @include('content.tutorial._script')
@endsection

@section('content')
  <div class="rx-entry">
    <header class="rx-public-bar">
      <a href="{{ url('/') }}" class="rx-wordmark">
        <span class="app-brand-logo">@include('_partials.macros', ['width' => 25, 'withbg' => 'var(--bs-primary)'])</span>
        <span>{{ config('variables.templateName') }}</span>
      </a>
      <a href="{{ route('login') }}" class="btn btn-primary">
        <i class="ri-login-box-line me-1" aria-hidden="true"></i>Sign in
      </a>
    </header>

    <main class="rx-public-main">
      <div class="mb-6">
        <h1 class="h3 mb-1">How to use the Respect admin portal</h1>
        <p class="mb-0 text-body-secondary">Video lessons for factory admins and brands: signing in, managing employees and departments, publishing notices, tips, training, quizzes and surveys, and answering worker grievances.</p>
      </div>

      @include('content.tutorial._viewer')

      <p class="rx-public-note">Employees use the Respect mobile app. This portal is for factory admins, brands and the Respect team.</p>
    </main>

    <footer class="rx-public-footer">&copy; {{ date('Y') }} {{ config('variables.creatorName') }}</footer>
  </div>
@endsection
