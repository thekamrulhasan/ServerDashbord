<?php

namespace App\Http\Controllers;

use App\Models\Server;
use App\Models\ServerMetric;
use App\Services\SshService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ServerController extends Controller
{
    public function index(Request $request)
    {
        $query = Server::with('latestMetric');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('environment')) {
            $query->where('environment', $request->environment);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('hostname', 'like', "%{$request->search}%")
                  ->orWhere('ip_address', 'like', "%{$request->search}%");
            });
        }

        $servers = $query->orderBy('name')->paginate(15);
        return view('servers.index', compact('servers'));
    }

    public function show(Server $server)
    {
        $server->load('latestMetric');

        // Get metrics for the last 24 hours
        $metrics = ServerMetric::where('server_id', $server->id)
            ->where('recorded_at', '>=', Carbon::now()->subHours(24))
            ->orderBy('recorded_at')
            ->get();

        $recentDeployments = $server->deployments()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $activeAlerts = $server->alerts()
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->get();

        $recentLogs = $server->logs()
            ->whereIn('level', ['warning', 'error', 'critical', 'emergency'])
            ->orderBy('logged_at', 'desc')
            ->take(5)
            ->get();

        return view('servers.show', compact('server', 'metrics', 'recentDeployments', 'activeAlerts', 'recentLogs'));
    }

    public function edit(Server $server)
    {
        return response()->json($server);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'hostname' => 'required|string|max:255|unique:servers',
            'ip_address' => 'required|ip',
            'status' => 'required|in:online,offline,maintenance,degraded',
            'os' => 'nullable|string|max:255',
            'cpu_cores' => 'nullable|integer|min:1',
            'ram_gb' => 'nullable|numeric|min:0',
            'disk_gb' => 'nullable|numeric|min:0',
            'environment' => 'required|in:production,staging,development,testing',
            'description' => 'nullable|string',
            'ssh_user' => 'nullable|string|max:255',
            'ssh_password' => 'nullable|string',
            'ssh_key' => 'nullable|string',
            'ssh_port' => 'nullable|integer|min:1|max:65535',
        ]);

        $data['created_by'] = auth()->id();
        Server::create($data);

        return redirect()->route('servers.index')
            ->with('success', 'Server created successfully.');
    }

    public function update(Request $request, Server $server)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'hostname' => 'required|string|max:255|unique:servers,hostname,' . $server->id,
            'ip_address' => 'required|ip',
            'status' => 'required|in:online,offline,maintenance,degraded',
            'os' => 'nullable|string|max:255',
            'cpu_cores' => 'nullable|integer|min:1',
            'ram_gb' => 'nullable|numeric|min:0',
            'disk_gb' => 'nullable|numeric|min:0',
            'environment' => 'required|in:production,staging,development,testing',
            'description' => 'nullable|string',
            'ssh_user' => 'nullable|string|max:255',
            'ssh_password' => 'nullable|string',
            'ssh_key' => 'nullable|string',
            'ssh_port' => 'nullable|integer|min:1|max:65535',
        ]);

        $server->update($data);

        return redirect()->route('servers.show', $server)
            ->with('success', 'Server updated successfully.');
    }

    public function destroy(Server $server)
    {
        $server->delete();
        return redirect()->route('servers.index')
            ->with('success', 'Server deleted successfully.');
    }

    // API endpoint for metrics
    public function metrics(Server $server, Request $request)
    {
        $hours = $request->get('hours', 24);
        $metrics = ServerMetric::where('server_id', $server->id)
            ->where('recorded_at', '>=', Carbon::now()->subHours($hours))
            ->orderBy('recorded_at')
            ->get();

        return response()->json($metrics);
    }

    // SSH connectivity test
    public function testSsh(Server $server)
    {
        $host = $server->ip_address;
        $port = $server->ssh_port ?: 22;
        $timeout = 5;

        $start = microtime(true);
        $connection = @fsockopen($host, $port, $errno, $errstr, $timeout);
        $latency = round((microtime(true) - $start) * 1000, 1);

        if ($connection) {
            fclose($connection);
            return response()->json([
                'success' => true,
                'latency' => $latency,
                'message' => "SSH port {$port} is reachable on {$host}. Latency: {$latency}ms",
            ]);
        }

        return response()->json([
            'success' => false,
            'latency' => null,
            'message' => "Cannot reach SSH port {$port} on {$host}: {$errstr} (Error #{$errno})",
        ]);
    }

    // SSH remote command execution for monitoring
    public function sshExec(Server $server, Request $request)
    {
        try {
            $sshService = new SshService();
            $data = $sshService->getMonitoringData($server);

            return response()->json([
                'success' => true,
                'data'    => $data,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage(),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error'   => 'SSH connection failed: ' . $e->getMessage(),
            ], 200);
        }
    }

    // Fetch system logs via SSH
    public function systemLogs(Server $server)
    {
        try {
            $sshService = new SshService();
            $logs = $sshService->getSystemLogs($server);

            return response()->json([
                'success' => true,
                'logs'    => $logs,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage(),
            ], 200);
        }
    }
}

