@php
  use Illuminate\Support\Facades\Crypt;
  $configData = Helper::appClasses();
  $customizerHidden = 'customizer-hide';
@endphp

@extends('layouts/blankLayout')

@section('title', 'Organizations - Page')

@section('vendor-style')
  @vite([
    'resources/assets/vendor/libs/@form-validation/form-validation.scss'
  ])
@endsection

@section('page-style')
  @vite([
    'resources/assets/vendor/scss/pages/page-auth.scss'
  ])
  <style>
    /* Professional Background Styling */
    .professional-bg-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 25%, #dee2e6 50%, #f1f3f4 75%, #ffffff 100%);
      z-index: -3;
    }
    
    .professional-bg-overlay::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: 
        radial-gradient(circle at 20% 80%, rgba(102, 108, 255, 0.08) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(102, 108, 255, 0.06) 0%, transparent 50%),
        radial-gradient(circle at 40% 40%, rgba(102, 108, 255, 0.04) 0%, transparent 50%);
      z-index: -2;
    }
    
    /* Brand SVG Watermark Patterns */
    .professional-bg-overlay::after {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      opacity: 0.15;
      background-image: 
        url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23666cff' stroke-width='2' opacity='0.8'%3E%3C!-- Document/Report --%3E%3Crect x='15' y='10' width='20' height='28' rx='2'/%3E%3Cline x1='18' y1='16' x2='32' y2='16'/%3E%3Cline x1='18' y1='21' x2='32' y2='21'/%3E%3Cline x1='18' y1='26' x2='28' y2='26'/%3E%3C!-- Communication Bubble --%3E%3Ccircle cx='60' cy='20' r='12'/%3E%3Cpath d='M52,30 L60,36 L68,30'/%3E%3C!-- Grievance Scale --%3E%3Cpath d='M20,65 L40,65 M30,55 L30,75'/%3E%3Ccircle cx='25' cy='67' r='4'/%3E%3Ccircle cx='35' cy='67' r='4'/%3E%3C!-- Bar Chart --%3E%3Crect x='60' y='55' width='4' height='15'/%3E%3Crect x='67' y='50' width='4' height='20'/%3E%3Crect x='74' y='45' width='4' height='25'/%3E%3Cline x1='55' y1='75' x2='85' y2='75'/%3E%3C/g%3E%3C/svg%3E"),
        url("data:image/svg+xml,%3Csvg width='120' height='120' viewBox='0 0 120 120' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23666cff' stroke-width='2' opacity='0.7'%3E%3C!-- Email/Message --%3E%3Crect x='25' y='30' width='30' height='20' rx='2'/%3E%3Cpath d='M25,30 L40,40 L55,30'/%3E%3C!-- Feedback Loop --%3E%3Ccircle cx='80' cy='35' r='12' fill='none'/%3E%3Cpath d='M72,28 Q80,20 88,28 Q80,35 72,28' fill='none'/%3E%3Cpolygon points='70,30 75,25 75,35' fill='%23666cff' opacity='0.7'/%3E%3C!-- Pie Chart --%3E%3Ccircle cx='40' cy='80' r='15' fill='none'/%3E%3Cpath d='M40,65 L40,80 L52,72 A15,15 0 0,0 40,65' fill='%23666cff' opacity='0.6'/%3E%3C!-- Network Nodes --%3E%3Ccircle cx='75' cy='75' r='5'/%3E%3Ccircle cx='90' cy='85' r='5'/%3E%3Ccircle cx='75' cy='95' r='5'/%3E%3Cline x1='75' y1='75' x2='90' y2='85'/%3E%3Cline x1='75' y1='95' x2='90' y2='85'/%3E%3C/g%3E%3C/svg%3E");
      background-size: 250px 250px, 300px 300px;
      background-position: 0 0, 150px 100px;
      z-index: -10;
    }
    
    /* Additional Brand Elements */
    .brand-watermark {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      opacity: 0.08;
      z-index: -10;
      pointer-events: none;
    }
    
    .brand-watermark svg {
      width: 600px;
      height: 600px;
    }
    
    /* Floating Brand Icons */
    .floating-icons {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      overflow: hidden;
      z-index: -10;
      pointer-events: none;
    }
    
    .floating-icon {
      position: absolute;
      opacity: 0.12;
      animation: float 25s infinite linear;
    }
    
    .floating-icon:nth-child(1) {
      top: 15%;
      left: 10%;
      animation-delay: 0s;
      font-size: 2rem;
    }
    
    .floating-icon:nth-child(2) {
      top: 70%;
      right: 15%;
      animation-delay: 10s;
      font-size: 1.8rem;
    }
    
    .floating-icon:nth-child(3) {
      top: 45%;
      left: 5%;
      animation-delay: 5s;
      font-size: 1.6rem;
    }
    
    .floating-icon:nth-child(4) {
      bottom: 25%;
      right: 8%;
      animation-delay: 15s;
      font-size: 1.9rem;
    }
    
    /* Interactive Brand Elements */
    .interactive-brand-elements {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      z-index: -5;
      pointer-events: none;
    }
    
    .brand-element {
      position: absolute;
      opacity: 0.15;
      transition: all 0.3s ease;
      cursor: pointer;
      pointer-events: none;
      border-radius: 50%;
      padding: 8px;
    }
    
    .brand-element:hover {
      opacity: 0.8;
      transform: scale(1.2);
      background: rgba(102, 108, 255, 0.1);
    }
    
    .brand-element:focus {
      opacity: 1;
      transform: scale(1.3);
      background: rgba(102, 108, 255, 0.2);
      outline: 2px solid rgba(102, 108, 255, 0.5);
      outline-offset: 4px;
    }
    
    .brand-element:active {
      transform: scale(0.95);
      background: rgba(102, 108, 255, 0.3);
    }
    
    /* Brand Element Positions */
    .brand-element.top-left {
      top: 8%;
      left: 5%;
      animation: pulse 4s infinite ease-in-out;
    }
    
    .brand-element.top-right {
      top: 12%;
      right: 8%;
      animation: pulse 4s infinite ease-in-out 1s;
    }
    
    .brand-element.bottom-left {
      bottom: 15%;
      left: 8%;
      animation: pulse 4s infinite ease-in-out 2s;
    }
    
    .brand-element.bottom-right {
      bottom: 20%;
      right: 10%;
      animation: pulse 4s infinite ease-in-out 3s;
    }
    
    .brand-element.center-left {
      top: 45%;
      left: 3%;
      animation: pulse 4s infinite ease-in-out 0.5s;
    }
    
    .brand-element.center-right {
      top: 55%;
      right: 5%;
      animation: pulse 4s infinite ease-in-out 1.5s;
    }
    
    @keyframes pulse {
      0%, 100% {
        opacity: 0.12;
        transform: scale(1);
      }
      50% {
        opacity: 0.22;
        transform: scale(1.02);
      }
    }
    
    @keyframes float {
      0% {
        transform: translateY(0px) rotate(0deg);
      }
      50% {
        transform: translateY(-20px) rotate(180deg);
      }
      100% {
        transform: translateY(0px) rotate(360deg);
      }
    }
    
    /* Enhanced Card Styling */
    .card {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(102, 108, 255, 0.1);
      box-shadow: 
        0 10px 40px rgba(102, 108, 255, 0.1),
        0 2px 8px rgba(0, 0, 0, 0.05);
      border-radius: 16px;
      max-width: 600px; /* Increased from default */
      width: 100%;
    }
    
    /* Main Container Width Adjustments */
    .authentication-wrapper.authentication-basic .authentication-inner {
      max-width: 650px; /* Increased from 450px */
    }
    
    @media (min-width: 768px) {
      .authentication-wrapper.authentication-basic .authentication-inner {
        max-width: 700px; /* Even wider on larger screens */
      }
      
      .card {
        max-width: 650px;
      }
    }
    
    @media (min-width: 1200px) {
      .authentication-wrapper.authentication-basic .authentication-inner {
        max-width: 800px; /* Maximum width for very large screens */
      }
      
      .card {
        max-width: 750px;
      }
    }
    
    /* Professional Factory List Styling */
    .factory-item {
      background: rgba(255, 255, 255, 0.8);
      border: 1px solid rgba(102, 108, 255, 0.08);
      border-radius: 12px;
      padding: 20px; /* Increased padding for better use of space */
      margin-bottom: 16px; /* Increased margin */
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }
    
    .factory-item::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 4px;
      height: 100%;
      background: linear-gradient(to bottom, #666cff, #5a67d8);
      opacity: 0;
      transition: opacity 0.3s ease;
    }
    
    .factory-item:hover {
      background: rgba(102, 108, 255, 0.04);
      border-color: rgba(102, 108, 255, 0.2);
      transform: translateY(-2px);
      box-shadow: 0 8px 25px rgba(102, 108, 255, 0.15);
    }
    
    .factory-item:hover::before {
      opacity: 1;
    }
    
    /* Enhanced Factory Item Layout */
    .factory-item .d-flex {
      align-items: center;
      gap: 20px; /* Increased gap between elements */
    }
    
    .factory-item .factory-image {
      width: 60px !important; /* Larger image */
      height: 60px !important;
      margin-right: 0 !important; /* Remove margin as we use gap */
    }
    
    .factory-item .flex-grow-1 h6 {
      font-size: 1.1rem; /* Slightly larger text */
      margin-bottom: 6px;
    }
    
    .factory-item .flex-grow-1 small {
      font-size: 0.9rem;
    }
    
    /* Professional Button Styling */
    .btn-success {
      background: linear-gradient(45deg, #28a745, #20c997);
      border: none;
      border-radius: 8px;
      box-shadow: 0 4px 15px rgba(40, 167, 69, 0.2);
      transition: all 0.3s ease;
    }
    
    .btn-success:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
    }
    
    .btn-danger {
      background: linear-gradient(45deg, #dc3545, #e74c3c);
      border: none;
      border-radius: 8px;
      box-shadow: 0 4px 15px rgba(220, 53, 69, 0.2);
      transition: all 0.3s ease;
    }
    
    .btn-danger:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 20px rgba(220, 53, 69, 0.3);
    }
    
    /* Enhanced Factory Image */
    .factory-image {
      border: 2px solid rgba(102, 108, 255, 0.1);
      transition: all 0.3s ease;
    }
    
    .factory-item:hover .factory-image {
      border-color: rgba(102, 108, 255, 0.3);
      box-shadow: 0 4px 12px rgba(102, 108, 255, 0.2);
    }
    
    /* Professional Text Styling */
    .text-heading {
      color: #2c3e50;
      font-weight: 600;
    }
    
    .text-muted {
      color: #6c757d !important;
    }
    
    /* Authentication Image Enhancement */
    .authentication-image {
      opacity: 0.6;
      filter: brightness(1.1) contrast(0.9);
    }
    
    /* Responsive Adjustments */
    @media (max-width: 768px) {
      .professional-bg-overlay {
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
      }
      
      .professional-bg-overlay::after {
        background-size: 150px 150px, 180px 180px;
        opacity: 0.12;
      }
      
      .card {
        margin: 10px;
        border-radius: 12px;
        max-width: 100%; /* Full width on mobile */
      }
      
      .authentication-wrapper.authentication-basic .authentication-inner {
        max-width: 100%; /* Full width on mobile */
        padding: 0 15px;
      }
      
      .factory-item {
        padding: 16px; /* Reduced padding on mobile */
        margin-bottom: 12px;
      }
      
      .factory-item .d-flex {
        gap: 15px; /* Reduced gap on mobile */
      }
      
      .factory-item .factory-image {
        width: 50px !important; /* Smaller image on mobile */
        height: 50px !important;
      }
      
      .factory-item .flex-grow-1 h6 {
        font-size: 1rem; /* Standard size on mobile */
      }
      
      .brand-watermark svg {
        width: 400px;
        height: 400px;
      }
      
      .floating-icon {
        opacity: 0.1;
      }
      
      .floating-icon:nth-child(1) { font-size: 1.8rem; }
      .floating-icon:nth-child(2) { font-size: 1.6rem; }
      .floating-icon:nth-child(3) { font-size: 1.4rem; }
      .floating-icon:nth-child(4) { font-size: 1.7rem; }
      
      /* Mobile Interactive Elements */
      .brand-element {
        opacity: 0.12;
        padding: 6px;
      }
      
      .brand-element svg {
        width: 25px !important;
        height: 25px !important;
      }
      
      .brand-element.top-left { top: 20%; left: 10%; }
      .brand-element.top-right { top: 18%; right: 12%; }
      .brand-element.center-left { top: 50%; left: 5%; }
      .brand-element.center-right { top: 55%; right: 8%; }
      .brand-element.bottom-left { bottom: 25%; left: 10%; }
      .brand-element.bottom-right { bottom: 35%; right: 15%; }
    }
    
    @keyframes rotate {
      from {
        transform: rotate(0deg);
      }
      to {
        transform: rotate(360deg);
      }
    }
  </style>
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
  <div class="position-relative">
    <!-- Professional Background Overlay -->
    <div class="professional-bg-overlay"></div>
    
    <!-- Brand Watermark -->
    <div class="brand-watermark">
      <svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
        <!-- Minimal Grievance & Communication Theme -->
        <g fill="none" stroke="#666cff" stroke-width="2" opacity="0.7">
          <!-- Document/Report -->
          <rect x="30" y="20" width="25" height="35" rx="2"/>
          <line x1="35" y1="28" x2="50" y2="28"/>
          <line x1="35" y1="35" x2="50" y2="35"/>
          <line x1="35" y1="42" x2="45" y2="42"/>
          
          <!-- Communication Bubble -->
          <circle cx="75" cy="35" r="15"/>
          <path d="M65,47 L75,55 L85,47"/>
          
          <!-- Simple Chart -->
          <rect x="35" y="70" width="4" height="15"/>
          <rect x="42" y="65" width="4" height="20"/>
          <rect x="49" y="60" width="4" height="25"/>
          <line x1="30" y1="90" x2="60" y2="90"/>
        </g>
      </svg>
    </div>
    
    <!-- Floating Brand Icons -->
    <div class="floating-icons">
      <div class="floating-icon">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="#666cff">
          <!-- Document/Report Icon -->
          <path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.89 2 2 2h12c1.11 0 2-.9 2-2V8l-6-6zm4 18H6V4h7v5h5v11z" opacity="0.6"/>
          <path d="M8 10h8v2H8zm0 4h8v2H8z" opacity="0.4"/>
        </svg>
      </div>
      <div class="floating-icon">
        <svg width="35" height="35" viewBox="0 0 24 24" fill="#666cff">
          <!-- Communication/Chat Icon -->
          <path d="M20 2H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h4l4 4 4-4h4c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z" opacity="0.5"/>
        </svg>
      </div>
      <div class="floating-icon">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="#666cff">
          <!-- Grievance/Alert Icon -->
          <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z" opacity="0.5"/>
        </svg>
      </div>
      <div class="floating-icon">
        <svg width="38" height="38" viewBox="0 0 24 24" fill="#666cff">
          <!-- Analytics/Chart Icon -->
          <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z" opacity="0.6"/>
        </svg>
      </div>
    </div>
    
    <!-- Interactive Brand Elements -->
    <div class="interactive-brand-elements">
      <!-- Minimal Background Elements -->
      <div class="brand-element top-left">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="#666cff">
          <!-- Chart/Analytics Icon -->
          <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z"/>
        </svg>
      </div>
      
      <div class="brand-element bottom-right">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="#666cff">
          <!-- Grievance/Report Icon -->
          <path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.89 2 2 2h12c1.11 0 2-.9 2-2V8l-6-6zm4 18H6V4h7v5h5v11z"/>
        </svg>
      </div>
      
      <div class="brand-element center-left">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="#666cff">
          <!-- Communication/Message Icon -->
          <path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
        </svg>
      </div>
      
      <div class="brand-element top-right">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="#666cff">
          <!-- Feedback/Loop Icon -->
          <path d="M12 6v3l4-4-4-4v3c-4.42 0-8 3.58-8 8 0 1.57.46 3.03 1.24 4.26L6.7 14.8c-.45-.83-.7-1.79-.7-2.8 0-3.31 2.69-6 6-6zm6.76 1.74L17.3 9.2c.44.84.7 1.79.7 2.8 0 3.31-2.69 6-6 6v-3l-4 4 4 4v-3c4.42 0 8-3.58 8-8 0-1.57-.46-3.03-1.24-4.26z"/>
        </svg>
      </div>
      
      <div class="brand-element bottom-left">
        <svg width="29" height="29" viewBox="0 0 24 24" fill="#666cff">
          <!-- Complaint/Issue Icon -->
          <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
        </svg>
      </div>
      
      <div class="brand-element center-right">
        <svg width="31" height="31" viewBox="0 0 24 24" fill="#666cff">
          <!-- Dashboard/Monitor Icon -->
          <path d="M21 2H3c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h7l-2 3v1h8v-1l-2-3h7c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 12H3V4h18v10z"/>
        </svg>
      </div>
    </div>
    
    <div class="authentication-wrapper authentication-basic container-p-y p-4 p-sm-0">
      <div class="authentication-inner py-6">

        <!-- Login -->
        <div class="card p-md-7 p-1">
          <!-- Logo -->
          <div class="app-brand justify-content-center mt-5">
            <a href="{{url('/')}}" class="app-brand-link gap-2">
              <span class="app-brand-logo demo">@include('_partials.macros',["width"=>10,"withbg"=>'var(--bs-primary)'])</span>
              <span class="app-brand-text demo text-heading fw-semibold">{{config('variables.templateName')}}</span>
            </a>
          </div>
          <!-- /Logo -->

          <div class="card-body mt-1">
            <div class="text-center mb-4">
              <h4 class="mb-2 text-heading">Welcome to Grievance and Learning App</h4>
              <p class="text-muted">Select your organization to continue</p>
            </div>
            
            <div class="mt-4">
                @if(auth()->user()->roleId == 1)
                  <div class="mb-4">
                    <a class="btn btn-success d-flex align-items-center justify-content-center" href="{{ route('super.admin') }}">
                      <i class="ri-shield-user-line me-2 ri-16px"></i>
                      <span>Super Admin Dashboard</span>
                    </a>
                  </div>
                @endif
                @foreach($factories as $factory)
                    @php
                        $encryptedData = Crypt::encryptString($factory->id);
                    @endphp
                    <a href="{{ route('brand.setFactoryId', $encryptedData) }}" style="text-decoration: none; color: inherit;">
                        <div class="factory-item">
                            <div class="d-flex align-items-center">
                                <!-- Factory Image -->
                                <img 
                                    src="{{ $factory->image ?? asset('images/factory.jpg') }}" 
                                    alt="image" 
                                    class="factory-image rounded-circle overflow-hidden me-3 flex justify-center align-center" 
                                >
                        
                                <!-- Factory Information -->
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 text-heading">{{ $factory->name }}</h6>
                                    <small class="text-muted">{{ $factory->location ?? 'No location provided' }}</small>
                                </div>
                                
                                <!-- Arrow Icon -->
                                <i class="ri-arrow-right-s-line text-muted fs-4"></i>
                            </div>
                        </div>
                    </a>
                @endforeach
          </div>
        </div>
        <div class="mt-4 px-4 pt-3 pb-2">
            <a class="btn btn-danger d-flex align-items-center justify-content-center w-100" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
              <i class="ri-logout-box-r-line me-2 ri-16px"></i>
              <span>Logout</span>
            </a>
            <form method="POST" id="logout-form" action="{{ route('logout') }}">
                @csrf
            </form>
        </div>
        {{-- <img alt="mask" src="{{asset('assets/img/illustrations/auth-basic-login-mask-'.$configData['style'].'.png') }}" class="authentication-image d-none d-lg-block" data-app-light-img="illustrations/auth-basic-login-mask-light.png" data-app-dark-img="illustrations/auth-basic-login-mask-dark.png" /> --}}
      </div>
    </div>
  </div>
@endsection
