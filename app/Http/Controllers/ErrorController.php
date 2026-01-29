<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ErrorController extends Controller
{
    public function CheckFeature()
    {
        return view('errors.check-membership-feature');
    }

    public function NoActiveMembership()
    {
        return view('errors.no-active-membership');
    }

    public function Unauthorized()
    {
        return view('errors.unauthorized');
    }
}
