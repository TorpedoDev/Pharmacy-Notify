<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\AdminDashboard;

class AdminDashboardController extends Controller
{
    public function index(AdminDashboard $dashboard)
    {
        return view('admin.dashboard', ['d' => $dashboard->data()]);
    }
}
