<?php

namespace App\Http\Controllers\pages;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;

class AccountSettingsAccount extends Controller
{
  public function index()
  {
    $user = User::where('id', auth()->user()->id)->first();
    return view('content.pages.pages-account-settings-account', [
      'user' => $user
    ]);
  }
}
