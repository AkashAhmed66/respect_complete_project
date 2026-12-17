@extends('layouts/layoutMaster')

@section('title', 'Tutorial')

@section('page-script')
  @include('content.tutorial._script')
@endsection

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-4 mb-6">
    <div>
      <h4 class="mb-1">Tutorial</h4>
      <p class="mb-0 text-body-secondary">Short video lessons on using the dashboard, from signing in to publishing content and answering grievances.</p>
    </div>
    @if ($canManage)
      <button type="button" class="btn btn-primary text-nowrap" data-bs-toggle="offcanvas" data-bs-target="#add-video-panel">
        <i class="ri-upload-2-line me-1" aria-hidden="true"></i>Add video
      </button>
    @endif
  </div>

  @if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-danger" role="alert">
      @foreach ($errors->all() as $error)
        <div>{{ $error }}</div>
      @endforeach
    </div>
  @endif

  @include('content.tutorial._viewer')

  @if ($canManage)
    @include('content.tutorial._manage')
  @endif
@endsection
