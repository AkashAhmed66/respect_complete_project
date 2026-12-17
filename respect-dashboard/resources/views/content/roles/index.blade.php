@extends('layouts/layoutMaster')

@section('title', 'Roles & permissions')

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-4 mb-6">
    <div>
      <h4 class="mb-1">Roles &amp; permissions</h4>
      <p class="mb-0 text-body-secondary">A role decides what its accounts can see and change. Each account has one role.</p>
    </div>
    <a href="{{ route('roles.create') }}" class="btn btn-primary">
      <i class="ri-add-line me-1"></i>New role
    </a>
  </div>

  @if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
  @endif
  @if (session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
  @endif

  <div class="row g-6">
    @foreach ($roles as $role)
      <div class="col-xl-4 col-lg-6 col-md-6">
        <div class="card h-100">
          <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <h5 class="mb-0">{{ $role->name }}</h5>
              <div class="d-flex gap-1 flex-shrink-0">
                @if ($role->isLocked())
                  <span class="badge bg-label-dark" title="This role always has every permission">All access</span>
                @endif
                @if ($role->is_system)
                  <span class="badge bg-label-secondary" title="Built-in roles cannot be deleted">Built-in</span>
                @endif
              </div>
            </div>
            <p class="text-body-secondary mb-4">{{ $role->description ?: 'No description.' }}</p>

            <div class="d-flex gap-6 mb-4">
              <div>
                <span class="d-block h5 mb-0">{{ $role->users_count }}</span>
                <small class="text-body-secondary">{{ \Illuminate\Support\Str::plural('account', $role->users_count) }}</small>
              </div>
              <div>
                <span class="d-block h5 mb-0">{{ $role->isLocked() ? $permissionTotal : $role->permissions_count }} / {{ $permissionTotal }}</span>
                <small class="text-body-secondary">permissions</small>
              </div>
            </div>

            <div class="d-flex gap-2 mt-auto">
              @if ($role->isLocked())
                <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-outline-secondary">View</a>
              @else
                <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-outline-primary">Edit permissions</a>
              @endif
              @unless ($role->is_system)
                <form method="POST" action="{{ route('roles.destroy', $role) }}" class="ms-auto"
                      onsubmit="return confirm('Delete the role “{{ e($role->name) }}”? This cannot be undone.');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-text-danger" @disabled($role->users_count > 0)
                          title="{{ $role->users_count > 0 ? 'Move its accounts to another role first' : 'Delete this role' }}">
                    Delete
                  </button>
                </form>
              @endunless
            </div>
          </div>
        </div>
      </div>
    @endforeach
  </div>
@endsection
