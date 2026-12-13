<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use Illuminate\Http\Request;

class AdminAuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AdminAuditLog::query()
            ->with('user:id,name,email')
            ->latest('id');

        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($subquery) use ($search) {
                $subquery
                    ->where('path', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(
            min(max($request->integer('per_page', 15), 1), 100)
        );

        return response()->json($logs);
    }

    public function summary()
    {
        return response()->json([
            'total' => AdminAuditLog::count(),
            'today' => AdminAuditLog::whereDate('created_at', today())->count(),
            'creations' => AdminAuditLog::where('method', 'POST')->count(),
            'updates' => AdminAuditLog::whereIn('method', ['PUT', 'PATCH'])->count(),
            'deletions' => AdminAuditLog::where('method', 'DELETE')->count(),
        ]);
    }
}
