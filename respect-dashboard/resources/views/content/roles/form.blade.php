@php
  $locked = $role->exists && $role->isLocked();
  $granted = collect(old('permissions', $granted))->all();
@endphp

@extends('layouts/layoutMaster')

@section('title', $role->exists ? 'Edit role' : 'New role')

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('[data-permission-group]').forEach(function (toggle) {
        const boxes = document.querySelectorAll('[data-group="' + toggle.dataset.permissionGroup + '"]');
        const refresh = function () {
          const checked = Array.from(boxes).filter(function (b) { return b.checked; }).length;
          toggle.checked = checked === boxes.length;
          toggle.indeterminate = checked > 0 && checked < boxes.length;
        };
        toggle.addEventListener('change', function () {
          boxes.forEach(function (b) { if (!b.disabled) b.checked = toggle.checked; });
          refresh();
        });
        boxes.forEach(function (b) { b.addEventListener('change', refresh); });
        refresh();
      });
    });
  </script>
@endsection

@section('content')
  <nav aria-label="breadcrumb" class="mb-2">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Roles &amp; permissions</a></li>
      <li class="breadcrumb-item active" aria-current="page">{{ $role->exists ? $role->name : 'New role' }}</li>
    </ol>
  </nav>
  <h4 class="mb-6">{{ $role->exists ? ($locked ? $role->name : 'Edit '.$role->name) : 'New role' }}</h4>

  @if ($locked)
    <div class="alert alert-info" role="status">This role always has every permission, including any added later. It cannot be changed.</div>
  @endif

  @if ($errors->any())
    <div class="alert alert-danger" role="alert">
      @foreach ($errors->all() as $error)
        <div>{{ $error }}</div>
      @endforeach
    </div>
  @endif

  <form method="POST" action="{{ $role->exists ? route('roles.update', $role) : route('roles.store') }}">
    @csrf
    @if ($role->exists)
      @method('PUT')
    @endif

    <div class="card mb-6">
      <div class="card-body">
        <div class="row g-5">
          <div class="col-md-5">
            <div class="form-floating form-floating-outline">
              <input type="text" id="role-name" name="name" maxlength="100" required
                     class="form-control @error('name') is-invalid @enderror"
                     value="{{ old('name', $role->exists ? $role->name : '') }}" placeholder="Role name" @disabled($locked)>
              <label for="role-name">Role name</label>
              @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
          </div>
          <div class="col-md-7">
            <div class="form-floating form-floating-outline">
              <input type="text" id="role-description" name="description" maxlength="255"
                     class="form-control @error('description') is-invalid @enderror"
                     value="{{ old('description', $role->description) }}" placeholder="What is this role for?" @disabled($locked)>
              <label for="role-description">Description (optional)</label>
              @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
          </div>
        </div>
        @unless ($locked)
        <p class="form-text mt-4 mb-0">
          A role with <strong>Sign in to the dashboard</strong> can be given to a factory's admins; a role without it,
          to its employees (mobile app only). Roles that enter other factories are offered on neither form.
        </p>
        @endunless
      </div>
    </div>

    <div class="row g-6">
      @foreach ($groups as $group => $permissions)
        @php $groupKey = \Illuminate\Support\Str::slug($group); @endphp
        <div class="col-xl-4 col-md-6">
          <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center py-4">
              <h6 class="mb-0">{{ $group }}</h6>
              @unless ($locked)
                <div class="form-check form-switch mb-0">
                  <input class="form-check-input" type="checkbox" id="group-{{ $groupKey }}" data-permission-group="{{ $groupKey }}">
                  <label class="form-check-label small" for="group-{{ $groupKey }}">All</label>
                </div>
              @endunless
            </div>
            <div class="card-body pt-0">
              @foreach ($permissions as $permission)
                <div class="form-check mb-3">
                  <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                         id="perm-{{ $permission->id }}" data-group="{{ $groupKey }}"
                         @checked($locked || in_array($permission->name, $granted, true)) @disabled($locked)>
                  <label class="form-check-label" for="perm-{{ $permission->id }}">{{ $permission->label }}</label>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endforeach
    </div>

    <div class="d-flex gap-3 mt-6">
      @unless ($locked)
        <button type="submit" class="btn btn-primary">{{ $role->exists ? 'Save role' : 'Create role' }}</button>
      @endunless
      <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">{{ $locked ? 'Back to roles' : 'Cancel' }}</a>
    </div>
  </form>
@endsection
