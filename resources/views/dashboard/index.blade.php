@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Overview</li>
@endsection

@section('content')
<!-- Stat Cards -->
<div class="row">
    <div class="col-lg-3 col-md-6 col-sm-6 mb-4">
        <div class="stat-card animate-fade-in-up animate-delay-1" style="background: var(--gradient-1);">
            <i class="fas fa-server stat-icon"></i>
            <div class="stat-value">{{ $onlineServers }}/{{ $totalServers }}</div>
            <div class="stat-label">Servers Online</div>
            <div class="stat-trend"><i class="fas fa-arrow-up mr-1"></i>{{ $totalServers > 0 ? round(($onlineServers/$totalServers)*100) : 0 }}% uptime</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 col-sm-6 mb-4">
        <div class="stat-card animate-fade-in-up animate-delay-2" style="background: var(--gradient-3);">
            <i class="fas fa-rocket stat-icon"></i>
            <div class="stat-value">{{ $totalDeployments }}</div>
            <div class="stat-label">Total Deployments</div>
            <div class="stat-trend"><i class="fas fa-check mr-1"></i>{{ $successDeployments }} successful</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 col-sm-6 mb-4">
        <div class="stat-card animate-fade-in-up animate-delay-3" style="background: var(--gradient-5);">
            <i class="fas fa-exclamation-triangle stat-icon"></i>
            <div class="stat-value">{{ $activeAlerts }}</div>
            <div class="stat-label">Active Alerts</div>
            <div class="stat-trend"><i class="fas fa-fire mr-1"></i>{{ $criticalAlerts }} critical</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 col-sm-6 mb-4">
        <div class="stat-card animate-fade-in-up animate-delay-4" style="background: var(--gradient-4);">
            <i class="fas fa-file-alt stat-icon"></i>
            <div class="stat-value">{{ $recentLogs }}</div>
            <div class="stat-label">Error Logs</div>
            <div class="stat-trend"><i class="fas fa-bug mr-1"></i>Errors & Critical</div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row">
    <!-- Deployment Chart -->
    <div class="col-lg-8 mb-4">
        <div class="card animate-fade-in-up">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-chart-line mr-2 text-primary"></i>Deployment Activity</h3>
                <span class="badge badge-primary">Last 7 Days</span>
            </div>
            <div class="card-body">
                <canvas id="deploymentChart" height="100"></canvas>
            </div>
        </div>
    </div>

    <!-- Server Status -->
    <div class="col-lg-4 mb-4">
        <div class="card animate-fade-in-up">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="fas fa-server mr-2 text-info"></i>Server Status</h3>
            </div>
            <div class="card-body">
                <canvas id="serverChart" height="180"></canvas>
                <div class="row mt-3">
                    <div class="col-6 text-center">
                        <span class="status-dot online"></span>
                        <small class="text-muted">Online: {{ $serverStatus['online'] }}</small>
                    </div>
                    <div class="col-6 text-center">
                        <span class="status-dot offline"></span>
                        <small class="text-muted">Offline: {{ $serverStatus['offline'] }}</small>
                    </div>
                    <div class="col-6 text-center mt-2">
                        <span class="status-dot maintenance"></span>
                        <small class="text-muted">Maint: {{ $serverStatus['maintenance'] }}</small>
                    </div>
                    <div class="col-6 text-center mt-2">
                        <span class="status-dot degraded"></span>
                        <small class="text-muted">Degraded: {{ $serverStatus['degraded'] }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Resource Metrics -->
<div class="row">
    <div class="col-lg-4 mb-4">
        <div class="card animate-fade-in-up border-left-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted font-weight-bold" style="font-size: 0.8rem;">AVG CPU USAGE</span>
                    <span class="font-weight-bold text-primary">{{ number_format($avgMetrics->avg_cpu ?? 0, 1) }}%</span>
                </div>
                <div class="progress">
                    <div class="progress-bar bg-primary" style="width: {{ $avgMetrics->avg_cpu ?? 0 }}%"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-4">
        <div class="card animate-fade-in-up border-left-success">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted font-weight-bold" style="font-size: 0.8rem;">AVG MEMORY USAGE</span>
                    <span class="font-weight-bold text-success">{{ number_format($avgMetrics->avg_memory ?? 0, 1) }}%</span>
                </div>
                <div class="progress">
                    <div class="progress-bar bg-success" style="width: {{ $avgMetrics->avg_memory ?? 0 }}%"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-4">
        <div class="card animate-fade-in-up border-left-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted font-weight-bold" style="font-size: 0.8rem;">AVG DISK USAGE</span>
                    <span class="font-weight-bold text-warning">{{ number_format($avgMetrics->avg_disk ?? 0, 1) }}%</span>
                </div>
                <div class="progress">
                    <div class="progress-bar bg-warning" style="width: {{ $avgMetrics->avg_disk ?? 0 }}%"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="row">
    <!-- Recent Deployments -->
    <div class="col-lg-7 mb-4">
        <div class="card animate-fade-in-up">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-rocket mr-2 text-info"></i>Recent Deployments</h3>
                <a href="{{ route('deployments.index') }}" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Project</th>
                                <th>Server</th>
                                <th>Branch</th>
                                <th>Status</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentDeployments as $deploy)
                            <tr>
                                <td>
                                    <a href="{{ route('deployments.show', $deploy) }}" class="font-weight-bold text-dark">
                                        {{ $deploy->project_name }}
                                    </a>
                                    <br><small class="text-muted">{{ Str::limit($deploy->commit_hash, 8) }}</small>
                                </td>
                                <td><small>{{ $deploy->server->name ?? 'N/A' }}</small></td>
                                <td><code style="font-size: 0.75rem;">{{ $deploy->branch }}</code></td>
                                <td><span class="badge badge-{{ $deploy->status_badge }}">{{ ucfirst($deploy->status) }}</span></td>
                                <td><small class="text-muted">{{ $deploy->created_at->diffForHumans() }}</small></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Alerts -->
    <div class="col-lg-5 mb-4">
        <div class="card animate-fade-in-up">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-exclamation-triangle mr-2 text-danger"></i>Active Alerts</h3>
                <a href="{{ route('alerts.index') }}" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;">View All</a>
            </div>
            <div class="card-body p-0">
                @forelse($recentAlerts as $alert)
                <div class="d-flex align-items-center p-3" style="border-bottom: 1px solid #e2e8f0;">
                    <div class="mr-3">
                        <span class="badge badge-{{ $alert->severity_badge }}" style="width: 28px; height: 28px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-exclamation"></i>
                        </span>
                    </div>
                    <div class="flex-grow-1">
                        <div class="font-weight-bold" style="font-size: 0.85rem;">{{ $alert->title }}</div>
                        <small class="text-muted">{{ $alert->server->name ?? 'N/A' }} · {{ $alert->created_at->diffForHumans() }}</small>
                    </div>
                    <span class="badge badge-{{ $alert->severity_badge }}">{{ ucfirst($alert->severity) }}</span>
                </div>
                @empty
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-check-circle fa-2x mb-2" style="color: var(--success);"></i>
                    <p class="mb-0">No active alerts</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Deployment Chart
    const deployData = @json($deploymentStats);
    new Chart(document.getElementById('deploymentChart'), {
        type: 'bar',
        data: {
            labels: deployData.map(d => d.date),
            datasets: [
                {
                    label: 'Successful',
                    data: deployData.map(d => d.success),
                    backgroundColor: 'rgba(16, 185, 129, 0.8)',
                    borderRadius: 6,
                    borderSkipped: false,
                },
                {
                    label: 'Failed',
                    data: deployData.map(d => d.failed),
                    backgroundColor: 'rgba(239, 68, 68, 0.8)',
                    borderRadius: 6,
                    borderSkipped: false,
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top', labels: { usePointStyle: true, padding: 20, font: { family: 'Inter' } } }
            },
            scales: {
                x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 11 } } },
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' }, ticks: { stepSize: 1, font: { family: 'Inter', size: 11 } } }
            }
        }
    });

    // Server Status Doughnut
    const serverData = @json($serverStatus);
    new Chart(document.getElementById('serverChart'), {
        type: 'doughnut',
        data: {
            labels: ['Online', 'Offline', 'Maintenance', 'Degraded'],
            datasets: [{
                data: [serverData.online, serverData.offline, serverData.maintenance, serverData.degraded],
                backgroundColor: ['#10b981', '#ef4444', '#f59e0b', '#06b6d4'],
                borderWidth: 0,
                hoverOffset: 8,
            }]
        },
        options: {
            responsive: true,
            cutout: '70%',
            plugins: {
                legend: { display: false }
            }
        }
    });
});
</script>
@endpush
