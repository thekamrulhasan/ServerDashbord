<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Server;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $query = Alert::with('server');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }
        if ($request->filled('server_id')) {
            $query->where('server_id', $request->server_id);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', "%{$request->search}%")
                  ->orWhere('message', 'like', "%{$request->search}%");
            });
        }

        $alerts = $query->orderByRaw("FIELD(status, 'active', 'acknowledged', 'resolved', 'muted')")
            ->orderByRaw("FIELD(severity, 'critical', 'high', 'medium', 'low')")
            ->paginate(15);

        $servers = Server::pluck('name', 'id');

        return view('alerts.index', compact('alerts', 'servers'));
    }

    public function acknowledge(Alert $alert)
    {
        $alert->update([
            'status' => 'acknowledged',
            'acknowledged_by' => auth()->id(),
            'acknowledged_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Alert acknowledged.');
    }

    public function resolve(Alert $alert)
    {
        $alert->update([
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Alert resolved.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'server_id' => 'required|exists:servers,id',
            'type' => 'required|string|max:255',
            'severity' => 'required|in:critical,high,medium,low',
            'title' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        $data['status'] = 'active';
        Alert::create($data);

        return redirect()->route('alerts.index')
            ->with('success', 'Alert created successfully.');
    }

    public function destroy(Alert $alert)
    {
        $alert->delete();
        return redirect()->route('alerts.index')
            ->with('success', 'Alert deleted successfully.');
    }
}
