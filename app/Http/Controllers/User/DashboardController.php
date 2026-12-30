<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\PharmacyDashboard;

class DashboardController extends Controller
{
    public function index(PharmacyDashboard $dashboard)
    {
        $user = auth('web')->user();

        return view('user.dashboard', ['d' => $dashboard->data($user->tenant)]);
    }
}
