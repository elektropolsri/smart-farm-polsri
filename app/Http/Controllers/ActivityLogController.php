<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;
use Yajra\DataTables\Facades\DataTables;

class ActivityLogController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if (!auth()->user()->can('view activity logs')) {
            abort(403, 'You do not have permission to view activity logs.');
        }

        if ($request->ajax()) {
            $logs = Activity::with('causer')->latest();
            
            return DataTables::of($logs)
                ->addColumn('causer_name', function ($log) {
                    return $log->causer ? $log->causer->name : 'System';
                })
                ->addColumn('created_at_formatted', function ($log) {
                    return $log->created_at->format('Y-m-d H:i:s');
                })
                ->addColumn('properties', function ($log) {
                    return json_encode($log->properties);
                })
                ->make(true);
        }

        return view('pages.activity-logs.index');
    }
}
