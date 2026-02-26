<?php

namespace App\Http\Controllers;

use App\Models\SystemLog;
use App\Models\Server;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function index(Request $request)
    {
        $query = SystemLog::with('server');

        if ($request->filled('level')) {
            $query->where('level', $request->level);
        }
        if ($request->filled('server_id')) {
            $query->where('server_id', $request->server_id);
        }
        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }
        if ($request->filled('search')) {
            $query->where('message', 'like', "%{$request->search}%");
        }
        if ($request->filled('date_from')) {
            $query->where('logged_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('logged_at', '<=', $request->date_to . ' 23:59:59');
        }

        $logs = $query->orderBy('logged_at', 'desc')->paginate(25);
        $servers = Server::pluck('name', 'id');
        $sources = SystemLog::distinct()->pluck('source');
        $levels = ['emergency', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

        return view('logs.index', compact('logs', 'servers', 'sources', 'levels'));
    }
}
