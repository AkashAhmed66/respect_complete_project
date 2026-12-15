@extends('layouts/layoutMaster')

@section('title', 'Tutorial')

@section('page-script')
  @include('content.tutorial._script')
@endsection

@section('content')
  <div class="mb-6">
    <h4 class="mb-1">Tutorial</h4>
    <p class="mb-0 text-body-secondary">Short video lessons on using the dashboard, from signing in to publishing content and answering grievances.</p>
  </div>

  @include('content.tutorial._viewer')
@endsection
