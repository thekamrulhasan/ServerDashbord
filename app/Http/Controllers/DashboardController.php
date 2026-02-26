<?php

namespace App\Http\Controllers;

use App\Models\Server;
use App\Models\Deployment;
use App\Models\Alert;
use App\Models\SystemLog;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $totalServers = Server::count();
        $onlineServers = Server::where('status', 'online')->count();
        $totalDeployments = Deployment::count();
        $successDeployments = Deployment::where('status', 'success')->count();
        $activeAlerts = Alert::where('status', 'active')->count();
        $criticalAlerts = Alert::where('status', 'active')->where('severity', 'critical')->count();
        $recentLogs = SystemLog::where('level', 'error')
            ->orWhere('level', 'critical')
            ->count();

        // Deployment stats for chart (last 7 days)
        $deploymentStats = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $deploymentStats[] = [
                'date' => $date->format('M d'),
                'success' => Deployment::where('status', 'success')
                    ->whereDate('created_at', $date)->count(),
                'failed' => Deployment::where('status', 'failed')
                    ->whereDate('created_at', $date)->count(),
            ];
        }

        // Server status distribution
        $serverStatus = [
            'online' => Server::where('status', 'online')->count(),
            'offline' => Server::where('status', 'offline')->count(),
            'maintenance' => Server::where('status', 'maintenance')->count(),
            'degraded' => Server::where('status', 'degraded')->count(),
        ];

        // Recent deployments
        $recentDeployments = Deployment::with(['server', 'user'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // Recent alerts
        $recentAlerts = Alert::with('server')
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // Average server metrics
        $avgMetrics = \DB::table('server_metrics')
            ->select(
                \DB::raw('AVG(cpu_usage) as avg_cpu'),
                \DB::raw('AVG(memory_usage) as avg_memory'),
                \DB::raw('AVG(disk_usage) as avg_disk')
            )
            ->where('recorded_at', '>=', Carbon::now()->subHour())
            ->first();

        return view('dashboard.index', compact(
            'totalServers', 'onlineServers', 'totalDeployments', 'successDeployments',
            'activeAlerts', 'criticalAlerts', 'recentLogs', 'deploymentStats',
            'serverStatus', 'recentDeployments', 'recentAlerts', 'avgMetrics'
        ));
    }
}
