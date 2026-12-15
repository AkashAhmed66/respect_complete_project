@php
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
$containerNav = ($configData['contentLayout'] === 'compact') ? 'container-xxl' : 'container-fluid';
$navbarDetached = ($navbarDetached ?? '');
@endphp

<!-- Navbar -->
@if(isset($navbarDetached) && $navbarDetached == 'navbar-detached')
<nav class="layout-navbar {{$containerNav}} navbar navbar-expand-xl {{$navbarDetached}} align-items-center bg-navbar-theme" id="layout-navbar">
  @endif
  @if(isset($navbarDetached) && $navbarDetached == '')
  <nav class="layout-navbar navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar">
    <div class="{{$containerNav}}">
      @endif

      <!--  Brand demo (display only for navbar-full and hide on below xl) -->
      @if(isset($navbarFull))
        <div class="navbar-brand app-brand demo d-none d-xl-flex py-0 me-6">
          <a href="{{url('/')}}" class="app-brand-link gap-2">
            <span class="app-brand-logo demo">@include('_partials.macros',["width"=>25,"withbg"=>'var(--bs-primary)'])</span>
            <span class="app-brand-text demo menu-text fw-semibold">{{config('variables.templateName')}}</span>
          </a>
          @if(isset($menuHorizontal))
            <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-xl-none">
              <i class="ri-close-fill align-middle"></i>
            </a>
          @endif
        </div>
      @endif

      <!-- ! Not required for layout-without-menu -->
      @if(!isset($navbarHideToggle))
        <div class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0{{ isset($menuHorizontal) ? ' d-xl-none ' : '' }} {{ isset($contentNavbar) ?' d-xl-none ' : '' }}">
          <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
            <i class="ri-menu-fill ri-22px"></i>
          </a>
        </div>
      @endif

      <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
        @php
          $navUser = auth()->user();
          $navContext = app(\App\Support\Tenancy\FactoryContext::class);
          $navAvatar = $navUser?->imageUrl ? asset('images/'.$navUser->imageUrl) : asset('images/user.jpg');
        @endphp

        @if ($navUser)
          <!-- Current factory -->
          <div class="navbar-nav align-items-center">
            <div class="nav-item d-flex align-items-center gap-2 text-truncate">
              <i class="ri-building-2-line ri-20px text-body-secondary" aria-hidden="true"></i>
              <span class="fw-medium text-heading text-truncate">{{ $navContext->factory()?->name ?? ($navContext->isPlatform() ? 'All Factories' : 'No factory selected') }}</span>
              @if ($navContext->canSwitchFactories())
                <a href="{{ route('factory-brand-management') }}" class="btn btn-sm btn-text-primary ms-1 d-none d-sm-inline-flex">Switch</a>
              @endif
              @if (! $navContext->isPlatform() && $navContext->canAccessAll())
                <a href="{{ route('super.admin') }}" class="btn btn-sm btn-label-primary ms-1 d-none d-sm-inline-flex">
                  <i class="ri-arrow-left-line me-1" aria-hidden="true"></i>Back to super admin
                </a>
              @endif
            </div>
          </div>
          <!-- /Current factory -->
        @endif

        <ul class="navbar-nav flex-row align-items-center ms-auto">
          @if($configData['hasCustomizer'] == true)
            <!-- Style Switcher -->
            <li class="nav-item dropdown-style-switcher dropdown me-1 me-xl-0">
              <a class="nav-link btn btn-text-secondary rounded-pill btn-icon dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown" aria-label="Theme">
                <i class='ri-22px'></i>
              </a>
              <ul class="dropdown-menu dropdown-menu-end dropdown-styles">
                <li>
                  <a class="dropdown-item" href="javascript:void(0);" data-theme="light">
                    <span class="align-middle"><i class='ri-sun-line ri-22px me-3'></i>Light</span>
                  </a>
                </li>
                <li>
                  <a class="dropdown-item" href="javascript:void(0);" data-theme="dark">
                    <span class="align-middle"><i class="ri-moon-clear-line ri-22px me-3"></i>Dark</span>
                  </a>
                </li>
              </ul>
            </li>
            <!-- / Style Switcher -->
          @endif

          @if ($navUser)
          <!-- User -->
          <li class="nav-item navbar-dropdown dropdown-user dropdown">
            <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown" aria-label="Account menu">
              <div class="avatar avatar-online">
                <img src="{{ $navAvatar }}" alt="" class="rounded-circle">
              </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li>
                <a class="dropdown-item" href="{{ route('pages-account-settings-account') }}">
                  <div class="d-flex">
                    <div class="flex-shrink-0 me-2">
                      <div class="avatar avatar-online">
                        <img src="{{ $navAvatar }}" alt="" class="rounded-circle">
                      </div>
                    </div>
                    <div class="flex-grow-1">
                      <span class="fw-medium d-block small">{{ $navUser->name }}</span>
                      <small class="text-muted">{{ $navUser->role?->name ?? 'User' }}</small>
                    </div>
                  </div>
                </a>
              </li>
              <li>
                <div class="dropdown-divider"></div>
              </li>
              <li>
                <a class="dropdown-item" href="{{ route('pages-account-settings-account') }}">
                  <i class="ri-user-3-line ri-22px me-3"></i><span class="align-middle">My profile</span>
                </a>
              </li>
              <li>
                <a class="dropdown-item" href="{{ route('pages-account-settings-security') }}">
                  <i class="ri-lock-password-line ri-22px me-3"></i><span class="align-middle">Password</span>
                </a>
              </li>
              @if (! $navContext->isPlatform() && $navContext->canAccessAll())
                <li>
                  <a class="dropdown-item" href="{{ route('super.admin') }}">
                    <i class="ri-arrow-left-line ri-22px me-3"></i><span class="align-middle">Back to super admin</span>
                  </a>
                </li>
              @endif
              @if ($navContext->canSwitchFactories())
                <li>
                  <a class="dropdown-item" href="{{ route('factory-brand-management') }}">
                    <i class="ri-swap-line ri-22px me-3"></i><span class="align-middle">Switch factory</span>
                  </a>
                </li>
              @endif
              <li>
                <div class="dropdown-divider"></div>
              </li>
              <li>
                <form method="POST" action="{{ route('logout') }}" class="d-grid px-4 pt-2 pb-1">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-danger d-flex justify-content-center">
                    <small class="align-middle">Sign out</small>
                    <i class="ri-logout-box-r-line ms-2 ri-16px"></i>
                  </button>
                </form>
              </li>
            </ul>
          </li>
          <!--/ User -->
          @endif
        </ul>
      </div>
      @if(!isset($navbarDetached))
    </div>
    @endif
  </nav>
  <!-- / Navbar -->
