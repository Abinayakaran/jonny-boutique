<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Account security page: change password, set up / manage two-factor authentication.
 * The actual actions are Fortify endpoints (password confirmation required for 2FA changes).
 */
class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        return view('admin.security', ['user' => $request->user()]);
    }
}
