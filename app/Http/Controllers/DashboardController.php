<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $devices = Device::where('is_active', true)->orderBy('name')->get();
        return view('pages.dashboard.index', compact('devices'));
    }
}
