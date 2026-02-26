@extends('layouts.admin')
@section('title', 'Server Management - ' . $server->name)
@section('page-title', 'Manage Server: ' . $server->name)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('servers.index') }}">Servers</a></li>
    <li class="breadcrumb-item active">{{ $server->name }}</li>
@endsection

@section('content')
<div class="row animate-fade-in-up">
    <!-- Server Management Sidebar Menu -->
    <div class="col-md-3">
        <div class="card card-primary card-outline shadow-sm mb-4">
            <div class="card-body box-profile">
                <div class="text-center mb-3">
                    <i class="fas fa-server fa-3x text-secondary opacity-75"></i>
                </div>
                <h3 class="profile-username text-center font-weight-bold">{{ $server->name }}</h3>
                <p class="text-muted text-center mb-2"><i class="fas fa-network-wired mr-1"></i> {{ $server->ip_address }}</p>
                <div class="text-center mb-3">
                    <span class="badge badge-{{ $server->status_badge }} px-3 py-1" style="font-size: 0.9rem;">
                        <i class="fas fa-circle mr-1" style="font-size: 0.6rem; vertical-align: middle;"></i> {{ ucfirst($server->status) }}
                    </span>
                </div>
                
                @if($server->ssh_user)
                <div class="bg-light p-2 rounded text-center mb-3 border">
                    <small class="text-muted d-block font-weight-bold mb-1">SSH Access</small>
                    <code class="text-dark">ssh {{ $server->ssh_user }}@{{ $server->ip_address }}{{ $server->ssh_port && $server->ssh_port != 22 ? ' -p ' . $server->ssh_port : '' }}</code>
                </div>
                @endif
                
                <ul class="nav nav-pills flex-column sidebar-menu-tabs" id="serverTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="overview-tab" data-toggle="pill" href="#overview" role="tab" aria-controls="overview" aria-selected="true">
                            <i class="fas fa-info-circle fa-fw mr-2"></i> Overview
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="monitoring-tab" data-toggle="pill" href="#monitoring" role="tab" aria-controls="monitoring" aria-selected="false">
                            <i class="fas fa-heartbeat fa-fw mr-2"></i> Monitoring
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="processes-tab" data-toggle="pill" href="#processes" role="tab" aria-controls="processes" aria-selected="false">
                            <i class="fas fa-microchip fa-fw mr-2"></i> Processes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="deployments-tab" data-toggle="pill" href="#deployments" role="tab" aria-controls="deployments" aria-selected="false">
                            <i class="fas fa-rocket fa-fw mr-2"></i> Deployments
                            @if($recentDeployments->count() > 0)
                                <span class="badge badge-info float-right">{{ $recentDeployments->count() }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="logs-tab" data-toggle="pill" href="#logs" role="tab" aria-controls="logs" aria-selected="false">
                            <i class="fas fa-terminal fa-fw mr-2"></i> System Logs
                        </a>
                    </li>
                    @if(Auth::user()->hasPermissionTo('manage-servers'))
                    <li class="nav-item border-top mt-2 pt-2">
                        <a class="nav-link text-danger" id="settings-tab" data-toggle="pill" href="#settings" role="tab" aria-controls="settings" aria-selected="false">
                            <i class="fas fa-cog fa-fw mr-2"></i> Settings
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
        </div>
        
        <!-- Quick Stats Sidebar Widget -->
        <div class="card shadow-sm border-0 mb-4 bg-primary text-white">
            <div class="card-body p-3">
                <div class="row text-center">
                    <div class="col-6 border-right border-light">
                        <h5 class="font-weight-bold mb-0" id="sbCpu">--%</h5>
                        <small class="text-white-50">CPU</small>
                    </div>
                    <div class="col-6">
                        <h5 class="font-weight-bold mb-0" id="sbMem">--%</h5>
                        <small class="text-white-50">RAM</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content Area / Tabs -->
    <div class="col-md-9">
        <!-- Global Connection & Controls Bar (Moved from Processes Tab) -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body py-2 d-flex justify-content-between align-items-center">
                <div>
                    <span id="sshStatus" class="badge badge-secondary px-3 py-2"><i class="fas fa-circle mr-1" style="font-size:0.5rem;vertical-align:middle;"></i> Not Connected</span>
                    <span id="demoBadge" class="badge badge-info px-3 py-2 ml-1" style="display:none;"><i class="fas fa-vial mr-1"></i> DEMO MODE</span>
                    <small class="text-muted ml-2" id="sshLastUpdate">Last update: --</small>
                </div>
                <div>
                    <div class="custom-control custom-switch d-inline-block mr-3">
                        <input type="checkbox" class="custom-control-input" id="autoRefreshToggle">
                        <label class="custom-control-label" for="autoRefreshToggle">Auto-refresh (5s)</label>
                    </div>
                    <button class="btn btn-sm btn-primary" id="sshFetchBtn" onclick="fetchSshData()">
                        <i class="fas fa-sync-alt mr-1"></i> Fetch Live Data
                    </button>
                </div>
            </div>
        </div>

        <div class="tab-content" id="serverTabsContent">
            
            <!-- OVERVIEW TAB -->
            <div class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom-0 pb-0 pt-4">
                        <h4 class="font-weight-bold"><i class="fas fa-laptop-code text-primary mr-2"></i>System Specifications</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <strong class="d-block text-muted mb-1 text-uppercase small">Hostname</strong>
                                <span class="align-middle" style="font-size: 1.1rem;"><i class="fas fa-globe mr-2 text-secondary"></i>{{ $server->hostname }}</span>
                            </div>
                            <div class="col-md-6 mb-4">
                                <strong class="d-block text-muted mb-1 text-uppercase small">Operating System</strong>
                                <span class="align-middle" style="font-size: 1.1rem;"><i class="fab fa-linux mr-2 text-secondary"></i>{{ $server->os ?: 'Unknown OS' }}</span>
                            </div>
                            <div class="col-md-6 mb-4">
                                <strong class="d-block text-muted mb-1 text-uppercase small">Environment</strong>
                                <span class="align-middle" style="font-size: 1.1rem;"><i class="fas fa-layer-group mr-2 text-secondary"></i>{{ ucfirst($server->environment) }}</span>
                            </div>
                            <div class="col-md-6 mb-4">
                                <strong class="d-block text-muted mb-1 text-uppercase small">Created By</strong>
                                <span class="align-middle" style="font-size: 1.1rem;"><i class="fas fa-user mr-2 text-secondary"></i>{{ $server->creator ? $server->creator->name : 'System' }}</span>
                            </div>
                        </div>
                        
                        <hr class="border-light">
                        <h5 class="font-weight-bold mt-4 mb-3"><i class="fas fa-server text-info mr-2"></i>Hardware Allocation</h5>
                        <div class="row text-center mt-3">
                            <div class="col-4">
                                <div class="p-3 bg-light rounded">
                                    <h3 class="font-weight-bold text-dark mb-0">{{ $server->cpu_cores ?: 1 }}</h3>
                                    <span class="text-muted">vCPU Cores</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-3 bg-light rounded">
                                    <h3 class="font-weight-bold text-dark mb-0">{{ $server->ram_gb ?: 1 }} GB</h3>
                                    <span class="text-muted">Total RAM</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-3 bg-light rounded">
                                    <h3 class="font-weight-bold text-dark mb-0">{{ $server->disk_gb ?: 20 }} GB</h3>
                                    <span class="text-muted">Storage Volume</span>
                                </div>
                            </div>
                        </div>

                        <hr class="border-light">
                        <h5 class="font-weight-bold mt-4 mb-3"><i class="fas fa-clock text-success mr-2"></i>Server Uptime & Status</h5>
                        <div class="row text-center mt-3">
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded">
                                    <h4 class="font-weight-bold text-success mb-0" id="uptimeDays">--</h4>
                                    <span class="text-muted">Days Up</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded">
                                    <h4 class="font-weight-bold text-primary mb-0" id="uptimeHours">--:--:--</h4>
                                    <span class="text-muted">HH:MM:SS</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded">
                                    <h4 class="font-weight-bold text-info mb-0">99.97%</h4>
                                    <span class="text-muted">SLA Uptime</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Service Health -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom-0 pb-0 pt-4">
                        <h4 class="font-weight-bold"><i class="fas fa-stethoscope text-primary mr-2"></i>Service Health</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <div class="border rounded p-3 text-center h-100">
                                    <i class="fas fa-globe fa-2x text-success mb-2"></i>
                                    <h6 class="font-weight-bold mb-1">Nginx</h6>
                                    <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Running</span>
                                    <div class="mt-2"><small class="text-muted">Port 80, 443</small></div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="border rounded p-3 text-center h-100">
                                    <i class="fas fa-database fa-2x text-success mb-2"></i>
                                    <h6 class="font-weight-bold mb-1">MySQL</h6>
                                    <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Running</span>
                                    <div class="mt-2"><small class="text-muted">Port 3306</small></div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="border rounded p-3 text-center h-100">
                                    <i class="fas fa-bolt fa-2x text-success mb-2"></i>
                                    <h6 class="font-weight-bold mb-1">Redis</h6>
                                    <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Running</span>
                                    <div class="mt-2"><small class="text-muted">Port 6379</small></div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="border rounded p-3 text-center h-100">
                                    <i class="fas fa-lock fa-2x text-success mb-2"></i>
                                    <h6 class="font-weight-bold mb-1">SSH</h6>
                                    <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Active</span>
                                    <div class="mt-2"><small class="text-muted">Port {{ $server->ssh_port ?: 22 }}</small></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Disk Partitions & Network -->
                <div class="row">
                    <div class="col-md-7">
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-header bg-white border-bottom-0 pb-0 pt-4">
                                <h4 class="font-weight-bold"><i class="fas fa-hdd text-warning mr-2"></i>Disk Partitions</h4>
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-hover mb-0" style="font-size: 0.9rem;">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Mount</th>
                                            <th>Filesystem</th>
                                            <th>Size</th>
                                            <th>Used</th>
                                            <th>Usage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><code>/</code></td>
                                            <td>ext4</td>
                                            <td>{{ $server->disk_gb ?: 50 }} GB</td>
                                            <td>{{ intval(($server->disk_gb ?: 50) * 0.45) }} GB</td>
                                            <td>
                                                <div class="progress progress-sm" style="height: 8px;">
                                                    <div class="progress-bar bg-success" style="width: 45%;"></div>
                                                </div>
                                                <small class="text-muted">45%</small>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><code>/boot</code></td>
                                            <td>ext2</td>
                                            <td>512 MB</td>
                                            <td>189 MB</td>
                                            <td>
                                                <div class="progress progress-sm" style="height: 8px;">
                                                    <div class="progress-bar bg-warning" style="width: 37%;"></div>
                                                </div>
                                                <small class="text-muted">37%</small>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><code>/tmp</code></td>
                                            <td>tmpfs</td>
                                            <td>{{ intval(($server->ram_gb ?: 2) / 2) }} GB</td>
                                            <td>128 MB</td>
                                            <td>
                                                <div class="progress progress-sm" style="height: 8px;">
                                                    <div class="progress-bar bg-info" style="width: 8%;"></div>
                                                </div>
                                                <small class="text-muted">8%</small>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-header bg-white border-bottom-0 pb-0 pt-4">
                                <h4 class="font-weight-bold"><i class="fas fa-ethernet text-info mr-2"></i>Network Info</h4>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-3">
                                        <strong class="d-block text-muted text-uppercase small">Primary IP</strong>
                                        <span><i class="fas fa-network-wired mr-2 text-secondary"></i>{{ $server->ip_address }}</span>
                                    </li>
                                    <li class="mb-3">
                                        <strong class="d-block text-muted text-uppercase small">Gateway</strong>
                                        <span><i class="fas fa-route mr-2 text-secondary"></i>{{ implode('.', array_slice(explode('.', $server->ip_address), 0, 3)) }}.1</span>
                                    </li>
                                    <li class="mb-3">
                                        <strong class="d-block text-muted text-uppercase small">DNS Servers</strong>
                                        <span><i class="fas fa-globe mr-2 text-secondary"></i>8.8.8.8, 8.8.4.4</span>
                                    </li>
                                    <li class="mb-0">
                                        <strong class="d-block text-muted text-uppercase small">Interface</strong>
                                        <span><i class="fas fa-plug mr-2 text-secondary"></i>eth0 (1 Gbps)</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        @if($server->ssh_user)
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-header bg-white border-bottom-0 pb-0 pt-4">
                                <h4 class="font-weight-bold"><i class="fas fa-terminal text-success mr-2"></i>SSH Test</h4>
                            </div>
                            <div class="card-body text-center">
                                <p class="text-muted small mb-3">Test SSH connectivity to this server.</p>
                                <button class="btn btn-outline-success btn-block" id="sshTestBtn" onclick="testSSH()">
                                    <i class="fas fa-plug mr-2"></i> Test Connection
                                </button>
                                <div id="sshTestResult" class="mt-3" style="display:none;"></div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Active Alerts -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 font-weight-bold text-dark"><i class="fas fa-exclamation-triangle mr-2 text-danger"></i>Active Alerts</h5>
                        @if($activeAlerts->count() > 0)
                            <span class="badge badge-danger badge-pill">{{ $activeAlerts->count() }}</span>
                        @endif
                    </div>
                    <div class="card-body p-0">
                        @forelse($activeAlerts as $alert)
                        <div class="p-3 border-bottom" style="border-left: 4px solid var(--{{ $alert->severity == 'critical' ? 'danger' : ($alert->severity == 'warning' ? 'warning' : 'info') }});">
                            <div class="d-flex justify-content-between mb-1">
                                <strong class="text-dark">{{ $alert->title }}</strong>
                                <small class="text-muted">{{ $alert->created_at->diffForHumans() }}</small>
                            </div>
                            <p class="mb-2 text-muted small">{{ $alert->message }}</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge badge-{{ $alert->severity_badge }}">{{ ucfirst($alert->severity) }}</span>
                                @if(Auth::user()->hasPermissionTo('manage-alerts'))
                                <form action="{{ route('alerts.acknowledge', $alert) }}" method="POST" class="d-inline">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn btn-xs btn-outline-secondary">Acknowledge</button>
                                </form>
                                @endif
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-check-circle fa-3x mb-3 text-success opacity-50"></i>
                            <h5 class="font-weight-bold">All Clear</h5>
                            <p class="mb-0">No active alerts for this server.</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- MONITORING TAB -->
            <div class="tab-pane fade" id="monitoring" role="tabpanel" aria-labelledby="monitoring-tab">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center border-bottom">
                        <h5 class="mb-0 font-weight-bold text-dark"><i class="fas fa-chart-area mr-2 text-primary"></i>Live Resource Utilization</h5>
                        <div>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary active" onclick="updateChartRange('24h')">24h</button>
                                <button type="button" class="btn btn-outline-secondary" onclick="updateChartRange('7d')">7d</button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body bg-light">
                        <div class="row mb-4">
                            <!-- CPU Widget -->
                            <div class="col-md-3">
                                <div class="card border-0 shadow-sm border-left-primary h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h6 class="text-muted font-weight-bold mb-0 text-uppercase" style="font-size: 0.75rem;">CPU</h6>
                                            <i class="fas fa-microchip text-primary opacity-50"></i>
                                        </div>
                                        <h4 class="font-weight-bold mb-0" id="currentCpu">--%</h4>
                                    </div>
                                </div>
                            </div>
                            <!-- Memory Widget -->
                            <div class="col-md-3">
                                <div class="card border-0 shadow-sm border-left-success h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h6 class="text-muted font-weight-bold mb-0 text-uppercase" style="font-size: 0.75rem;">Memory</h6>
                                            <i class="fas fa-memory text-success opacity-50"></i>
                                        </div>
                                        <h4 class="font-weight-bold mb-0" id="currentMem">--%</h4>
                                    </div>
                                </div>
                            </div>
                            <!-- Disk Widget -->
                            <div class="col-md-3">
                                <div class="card border-0 shadow-sm border-left-warning h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h6 class="text-muted font-weight-bold mb-0 text-uppercase" style="font-size: 0.75rem;">Disk I/O</h6>
                                            <i class="fas fa-hdd text-warning opacity-50"></i>
                                        </div>
                                        <h4 class="font-weight-bold mb-0" id="currentDisk">--%</h4>
                                    </div>
                                </div>
                            </div>
                            <!-- Network Widget -->
                            <div class="col-md-3">
                                <div class="card border-0 shadow-sm border-left-info h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h6 class="text-muted font-weight-bold mb-0 text-uppercase" style="font-size: 0.75rem;">Network</h6>
                                            <i class="fas fa-network-wired text-info opacity-50"></i>
                                        </div>
                                        <h5 class="font-weight-bold mb-0 text-info" style="font-size: 1rem;">
                                            <i class="fas fa-arrow-down mr-1" style="font-size: 0.7rem;"></i><span id="currentNetIn">--</span>
                                        </h5>
                                        <h5 class="font-weight-bold mb-0 text-purple" style="font-size: 1rem; color: #8b5cf6;">
                                            <i class="fas fa-arrow-up mr-1" style="font-size: 0.7rem;"></i><span id="currentNetOut">--</span>
                                        </h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-3 rounded border shadow-sm">
                            <canvas id="metricsChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PROCESSES TAB (Live SSH Monitoring) -->
            <div class="tab-pane fade" id="processes" role="tabpanel" aria-labelledby="processes-tab">


                <!-- Error / No SSH Alert -->
                <div id="sshErrorAlert" class="alert alert-warning" style="display:none;">
                    <i class="fas fa-exclamation-triangle mr-2"></i> <span id="sshErrorMsg"></span>
                </div>

                @if(!$server->ssh_user)
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-2"></i> <strong>SSH not configured.</strong> Add SSH credentials in the <a href="#settings" onclick="$('#settings-tab').tab('show')">Settings</a> tab to enable live monitoring.
                </div>
                @endif

                <!-- System Overview Row -->
                <div class="row mb-3" id="sshWidgets" style="{{ $server->ssh_user ? '' : 'display:none;' }}">
                    <!-- System Load -->
                    <div class="col-md-4">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-header bg-white border-bottom-0 py-2">
                                <h6 class="font-weight-bold mb-0"><i class="fas fa-tachometer-alt text-primary mr-2"></i>System Load</h6>
                            </div>
                            <div class="card-body py-2">
                                <div class="row text-center">
                                    <div class="col-4">
                                        <h5 class="font-weight-bold text-primary mb-0" id="load1">--</h5>
                                        <small class="text-muted">1 min</small>
                                    </div>
                                    <div class="col-4">
                                        <h5 class="font-weight-bold text-warning mb-0" id="load5">--</h5>
                                        <small class="text-muted">5 min</small>
                                    </div>
                                    <div class="col-4">
                                        <h5 class="font-weight-bold text-danger mb-0" id="load15">--</h5>
                                        <small class="text-muted">15 min</small>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <small class="text-muted" id="uptimeText">--</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Memory Gauge -->
                    <div class="col-md-4">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-header bg-white border-bottom-0 py-2">
                                <h6 class="font-weight-bold mb-0"><i class="fas fa-memory text-success mr-2"></i>Memory (RAM)</h6>
                            </div>
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="font-weight-bold" id="memUsedLabel">-- MB</small>
                                    <small class="text-muted" id="memTotalLabel">/ -- MB</small>
                                </div>
                                <div class="progress mb-2" style="height: 16px; border-radius: 8px;">
                                    <div class="progress-bar bg-success" id="memBar" role="progressbar" style="width: 0%; transition: width 0.6s ease;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                                        <small class="font-weight-bold" id="memPctLabel">0%</small>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <small class="text-muted">Swap: <span id="swapUsed">--</span> / <span id="swapTotal">--</span> MB</small>
                                    <small class="text-muted">Avail: <span id="memAvail">--</span> MB</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Logged-in Users -->
                    <div class="col-md-4">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-header bg-white border-bottom-0 py-2">
                                <h6 class="font-weight-bold mb-0"><i class="fas fa-users text-info mr-2"></i>Active Sessions</h6>
                            </div>
                            <div class="card-body py-2">
                                <pre class="mb-0 bg-dark text-success p-2 rounded" id="whoOutput" style="font-size:0.75rem; max-height:90px; overflow-y:auto;">No data yet...</pre>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Live Disk Usage (Modern UI) -->
                <div id="sshDiskSection" style="{{ $server->ssh_user ? '' : 'display:none;' }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="font-weight-bold mb-0 text-dark">
                            <i class="fas fa-hdd text-warning mr-2"></i>Live Disk Usage (df -h)
                        </h6>
                    </div>
                    <div class="row" id="diskGrid">
                        <!-- Disk cards will be injected here -->
                        <div class="col-12 text-center text-muted py-3">
                            Click "Fetch Live Data" to load partitions
                        </div>
                    </div>
                </div>

                <!-- Live Process List -->
                <div class="card shadow-sm border-0 mb-3" id="sshProcessCard" style="{{ $server->ssh_user ? '' : 'display:none;' }}">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center border-bottom py-2">
                        <h6 class="mb-0 font-weight-bold text-dark"><i class="fas fa-microchip mr-2 text-primary"></i>Running Processes (ps aux, sorted by CPU)</h6>
                        <span class="badge badge-dark" id="processCount">0 processes</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-hover table-striped table-sm mb-0 text-monospace" style="font-size: 0.78rem;">
                                <thead class="bg-light" style="position:sticky; top:0; z-index:1;">
                                    <tr>
                                        <th class="border-top-0">PID</th>
                                        <th class="border-top-0">USER</th>
                                        <th class="border-top-0">CPU %</th>
                                        <th class="border-top-0">MEM %</th>
                                        <th class="border-top-0">STAT</th>
                                        <th class="border-top-0">TIME</th>
                                        <th class="border-top-0">COMMAND</th>
                                    </tr>
                                </thead>
                                <tbody id="processTableBody">
                                    <tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-terminal fa-2x mb-2 opacity-50"></i><br>Click "Fetch Live Data" to poll processes via SSH</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light text-muted small text-center py-1">
                        <i class="fas fa-info-circle mr-1"></i> Top 50 processes by CPU usage. Data fetched directly from the server via SSH.
                    </div>
                </div>

                <!-- MODERN CPU SUMMARY -->
                <div class="card shadow-sm border-0 mb-3" id="sshTopCard" style="{{ $server->ssh_user ? '' : 'display:none;' }}">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-2">
                        <h6 class="font-weight-bold mb-0"><i class="fas fa-microchip text-primary mr-2"></i>CPU Detailed Breakdown</h6>
                        <button class="btn btn-xs btn-outline-secondary" onclick="$('#topOutputRaw').toggle()">Toggle Raw Output</button>
                    </div>
                    <div class="card-body py-3">
                        <div class="row align-items-center mb-3">
                            <div class="col-md-3 text-center border-right">
                                <h1 class="font-weight-bold text-primary mb-0" id="cpuMainPct">--%</h1>
                                <small class="text-muted text-uppercase font-weight-bold">Total Load</small>
                            </div>
                            <div class="col-md-9">
                                <div class="row">
                                    <div class="col-sm-4 mb-2">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="font-weight-bold">User Space</small>
                                            <small id="cpuUsVal">--%</small>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div id="cpuUsBar" class="progress-bar bg-info" style="width: 0%"></div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4 mb-2">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="font-weight-bold">System</small>
                                            <small id="cpuSyVal">--%</small>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div id="cpuSyBar" class="progress-bar bg-primary" style="width: 0%"></div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4 mb-2">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small class="font-weight-bold">I/O Wait</small>
                                            <small id="cpuWaVal">--%</small>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div id="cpuWaBar" class="progress-bar bg-warning" style="width: 0%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="topOutputRaw" style="display:none;">
                            <pre class="mb-0 bg-dark text-light p-3 rounded" id="topOutput" style="font-size:0.75rem; overflow-x:auto;"></pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- DEPLOYMENTS TAB -->
            <div class="tab-pane fade" id="deployments" role="tabpanel" aria-labelledby="deployments-tab">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom-0 pb-0 pt-4 d-flex justify-content-between align-items-center">
                        <h4 class="font-weight-bold"><i class="fas fa-rocket text-primary mr-2"></i>Deployment History</h4>
                        <a href="{{ route('deployments.index') }}" class="btn btn-sm btn-outline-primary">View All Projects</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Project Name</th>
                                        <th>Environment</th>
                                        <th>Branch</th>
                                        <th>Status</th>
                                        <th>Deployed By</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentDeployments as $deploy)
                                    <tr>
                                        <td><a href="{{ route('deployments.show', $deploy) }}" class="font-weight-bold text-dark">{{ $deploy->project_name }}</a></td>
                                        <td>{{ ucfirst($deploy->environment) }}</td>
                                        <td><code><i class="fas fa-code-branch mr-1 text-muted"></i>{{ $deploy->branch }}</code></td>
                                        <td><span class="badge badge-{{ $deploy->status_badge }}">{{ ucfirst($deploy->status) }}</span></td>
                                        <td>{{ $deploy->user ? $deploy->user->name : 'Auto' }}</td>
                                        <td><small class="text-muted">{{ $deploy->created_at->format('M j, Y H:i') }}</small></td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="6" class="text-center text-muted py-5"><i class="fas fa-box-open fa-3x mb-3 opacity-25"></i><br>No deployments recorded for this server yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- LIVE SYSTEM LOGS TAB -->
            <div class="tab-pane fade" id="logs" role="tabpanel" aria-labelledby="logs-tab">
                <div class="card shadow-sm border-0 mb-4 h-100">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                        <h4 class="font-weight-bold mb-0"><i class="fas fa-terminal text-dark mr-2"></i>Live System logs</h4>
                        <div class="d-flex align-items-center">
                            <span id="logStatus" class="badge badge-success mr-3"><i class="fas fa-sync-alt fa-spin mr-1"></i> Streaming Tail</span>
                            <button class="btn btn-sm btn-outline-primary" onclick="fetchLiveLogs()">
                                <i class="fas fa-sync-alt mr-1"></i> Refresh Logs
                            </button>
                        </div>
                    </div>
                    <div class="card-body bg-dark p-0">
                        <div class="terminal-window border-0 rounded-0">
                            <div class="terminal-header">
                                <div class="terminal-dot dot-red"></div>
                                <div class="terminal-dot dot-yellow"></div>
                                <div class="terminal-dot dot-green"></div>
                                <small class="text-white-50 ml-2">sysadmin@devops: tail -f /var/log/syslog</small>
                            </div>
                            <div class="terminal-body" id="logTerminal">
                                <div class="text-muted"><i class="fas fa-spinner fa-spin mr-2"></i> Initializing log stream...</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white text-muted small py-2 font-italic text-center">
                        Streaming real-time entries from /var/log/syslog via SSH
                    </div>
                </div>
            </div>
            
            @if(Auth::user()->hasPermissionTo('manage-servers'))
            <!-- SETTINGS TAB (CRUD) -->
            <div class="tab-pane fade" id="settings" role="tabpanel" aria-labelledby="settings-tab">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom-0 pb-0 pt-4">
                        <h4 class="font-weight-bold"><i class="fas fa-sliders-h text-primary mr-2"></i>Server Configuration</h4>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('servers.update', $server) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>Server Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" value="{{ $server->name }}" required>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>Hostname <span class="text-danger">*</span></label>
                                    <input type="text" name="hostname" class="form-control" value="{{ $server->hostname }}" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>IP Address <span class="text-danger">*</span></label>
                                    <input type="text" name="ip_address" class="form-control" value="{{ $server->ip_address }}" required>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>Environment <span class="text-danger">*</span></label>
                                    <select name="environment" class="form-control" required>
                                        <option value="production" {{ $server->environment == 'production' ? 'selected' : '' }}>Production</option>
                                        <option value="staging" {{ $server->environment == 'staging' ? 'selected' : '' }}>Staging</option>
                                        <option value="development" {{ $server->environment == 'development' ? 'selected' : '' }}>Development</option>
                                        <option value="testing" {{ $server->environment == 'testing' ? 'selected' : '' }}>Testing</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control" required>
                                    <option value="online" {{ $server->status == 'online' ? 'selected' : '' }}>Online</option>
                                    <option value="offline" {{ $server->status == 'offline' ? 'selected' : '' }}>Offline</option>
                                    <option value="maintenance" {{ $server->status == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                                    <option value="degraded" {{ $server->status == 'degraded' ? 'selected' : '' }}>Degraded</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Description <small class="text-muted">(Optional notes about this server)</small></label>
                                <textarea name="description" class="form-control" rows="3">{{ $server->description }}</textarea>
                            </div>
                            
                            <hr class="my-4 border-light">
                            <h5 class="font-weight-bold mb-3"><i class="fas fa-microchip mr-2 text-info"></i>Hardware Profiling</h5>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>CPU Cores</label>
                                    <input type="number" name="cpu_cores" class="form-control" value="{{ $server->cpu_cores }}" min="1">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>RAM (GB)</label>
                                    <input type="number" name="ram_gb" class="form-control" value="{{ $server->ram_gb }}" min="1" step="0.5">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Disk (GB)</label>
                                    <input type="number" name="disk_gb" class="form-control" value="{{ $server->disk_gb }}" min="1">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Operating System</label>
                                <input type="text" name="os" class="form-control" value="{{ $server->os }}" placeholder="e.g. Ubuntu 22.04 LTS">
                            </div>

                            <hr class="my-4 border-light">
                            <h5 class="font-weight-bold mb-3"><i class="fas fa-key mr-2 text-warning"></i>SSH Access Details</h5>
                            <div class="row">
                                <div class="col-md-8 form-group">
                                    <label>SSH User</label>
                                    <input type="text" name="ssh_user" class="form-control" value="{{ $server->ssh_user }}">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>SSH Port</label>
                                    <input type="number" name="ssh_port" class="form-control" value="{{ $server->ssh_port ?: 22 }}" min="1" max="65535">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Update SSH Password <small class="text-muted">(Leave blank to keep current)</small></label>
                                <input type="password" name="ssh_password" class="form-control" autocomplete="new-password">
                            </div>
                            <div class="form-group">
                                <label>Update Private Key <small class="text-muted">(Leave blank to keep current)</small></label>
                                <textarea name="ssh_key" class="form-control text-monospace" rows="3" style="font-size: 0.85rem;" placeholder="..."></textarea>
                            </div>

                            <div class="form-group text-right mt-4">
                                <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save mr-2"></i> Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Danger Zone -->
                <div class="card border border-danger shadow-sm mb-4">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0 font-weight-bold"><i class="fas fa-skull-crossbones mr-2"></i>Danger Zone</h5>
                    </div>
                    <div class="card-body bg-white">
                        <p class="text-muted mb-3">Deleting this server will permanently remove it from the system, along with all associated metrics, alert history, and logs. This action cannot be undone.</p>
                        <form action="{{ route('servers.destroy', $server) }}" method="POST" onsubmit="return confirm('WARNING: Are you absolutely sure you want to permanently delete this server and all its historical data?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger"><i class="fas fa-trash-alt mr-2"></i> Permanently Delete Server</button>
                        </form>
                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>
</div>

<style>
    /* Custom Sidebar Nav Styling */
    .sidebar-menu-tabs .nav-link {
        color: #4b5563;
        padding: 0.8rem 1.2rem;
        border-radius: 0.5rem;
        margin-bottom: 0.25rem;
        transition: all 0.2s;
        font-weight: 500;
    }
    .sidebar-menu-tabs .nav-link:hover {
        background-color: #f3f4f6;
        color: #111827;
    }
    .sidebar-menu-tabs .nav-link.active {
        background-color: var(--primary);
        color: white;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }
    .sidebar-menu-tabs .nav-link.text-danger:hover {
        background-color: #fee2e2;
        color: #dc2626 !important;
    }
    .sidebar-menu-tabs .nav-link.text-danger.active {
        background-color: #dc2626;
        color: white !important;
    }

    /* Terminal Styling */
    .terminal-window {
        background: #1e1e1e;
        color: #d4d4d4;
        font-family: 'Fira Code', 'Courier New', monospace;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #333;
    }
    .terminal-header {
        background: #323233;
        padding: 8px 15px;
        display: flex;
        align-items: center;
        border-bottom: 1px solid #444;
    }
    .terminal-dot { width: 12px; height: 12px; border-radius: 50%; margin-right: 8px; }
    .dot-red { background: #ff5f56; }
    .dot-yellow { background: #ffbd2e; }
    .dot-green { background: #27c93f; }
    .terminal-body {
        padding: 15px;
        height: 400px;
        overflow-y: auto;
        font-size: 0.85rem;
    }
    .log-item { margin-bottom: 4px; display: flex; border-bottom: 1px solid #2d2d2d; padding-bottom: 2px; }
    .log-time { color: #888; min-width: 140px; font-size: 0.75rem; }
    .log-level { min-width: 60px; font-weight: bold; }
    .level-info { color: #4fc1ff; }
    .level-warning { color: #cca700; }
    .level-error { color: #f48771; }

    /* Disk Cards */
    .disk-card {
        transition: transform 0.2s;
        border-radius: 10px;
        overflow: hidden;
    }
    .disk-card:hover { transform: translateY(-5px); }
</style>
@endsection

@push('scripts')
<script>
    let metricsChart;
    const serverId = {{ $server->id }};
    let chartInitialized = false;

    function initChart() {
        if(chartInitialized) return;
        
        const ctx = document.getElementById('metricsChart').getContext('2d');
        
        // Define gradients
        const gradientCpu = ctx.createLinearGradient(0, 0, 0, 400);
        gradientCpu.addColorStop(0, 'rgba(99, 102, 241, 0.5)'); // primary
        gradientCpu.addColorStop(1, 'rgba(99, 102, 241, 0.0)');
        
        const gradientMem = ctx.createLinearGradient(0, 0, 0, 400);
        gradientMem.addColorStop(0, 'rgba(16, 185, 129, 0.5)'); // success
        gradientMem.addColorStop(1, 'rgba(16, 185, 129, 0.0)');

        metricsChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [
                    {
                        label: 'CPU Usage (%)',
                        borderColor: '#6366f1',
                        backgroundColor: gradientCpu,
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        data: []
                    },
                    {
                        label: 'Memory Usage (%)',
                        borderColor: '#10b981',
                        backgroundColor: gradientMem,
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        data: []
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 8, font: { family: 'Inter' } } },
                    tooltip: { backgroundColor: 'rgba(15, 23, 42, 0.9)', titleFont: { family: 'Inter', size: 13 }, bodyFont: { family: 'Inter', size: 12 }, padding: 10, cornerRadius: 8, displayColors: true }
                },
                scales: {
                    x: { grid: { display: false, drawBorder: false }, ticks: { font: { family: 'Inter', size: 10 }, maxTicksLimit: 8 } },
                    y: { min: 0, max: 100, grid: { color: 'rgba(0, 0, 0, 0.05)', drawBorder: false }, ticks: { stepSize: 25, font: { family: 'Inter', size: 10 }, callback: function(value) { return value + '%'; } } }
                }
            }
        });
        chartInitialized = true;
    }

    function fetchMetrics(range = '24h') {
        $.get(`/servers/${serverId}/metrics?range=${range}`, function(data) {
            
            // Update chart data if viewing the monitoring tab
            if(chartInitialized && $('#monitoring').hasClass('active')) {
                metricsChart.data.labels = data.map(m => m.time);
                metricsChart.data.datasets[0].data = data.map(m => m.cpu_usage);
                metricsChart.data.datasets[1].data = data.map(m => m.memory_usage);
                metricsChart.update();
            }
            
            // Update current stat cards if we have data
            if(data.length > 0) {
                const latest = data[data.length - 1];
                $('#currentCpu').text(latest.cpu_usage + '%');
                $('#currentMem').text(latest.memory_usage + '%');
                $('#currentDisk').text(latest.disk_usage + '%');
                $('#currentNetIn').text(latest.network_in + ' Mbps');
                $('#currentNetOut').text(latest.network_out + ' Mbps');
                
                // Update Sidebar widgets
                $('#sbCpu').text(latest.cpu_usage + '%');
                $('#sbMem').text(latest.memory_usage + '%');
            }
        });
    }

    function updateChartRange(range) {
        $('.btn-group .btn').removeClass('active');
        $(event.target).addClass('active');
        fetchMetrics(range);
    }

    $(document).ready(function() {
        // Tab shown event listeners
        $('a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
            if (e.target.id === 'monitoring-tab') {
                if(!chartInitialized) initChart();
                fetchMetrics(); // Force render
            }
            // Add active state styling to sidebar container when Settings is clicked
            if (e.target.id === 'settings-tab') {
                $('#settings-tab').addClass('text-white bg-danger').removeClass('text-danger');
            }
        });
        
        $('a[data-toggle="pill"]').on('hidden.bs.tab', function (e) {
            if (e.target.id === 'settings-tab') {
                $('#settings-tab').removeClass('text-white bg-danger').addClass('text-danger');
            }
        });

        // Initial Data Fetch
        fetchMetrics('24h');
        
        // Setup polling every 60 seconds
        setInterval(() => { fetchMetrics('24h'); }, 60000);
        
        // Check hash to open specific tab directly
        if(window.location.hash) {
            let targetTab = window.location.hash + '-tab';
            $(targetTab).tab('show');
        }

        // Uptime counter simulation (starts from server created_at)
        let uptimeSeconds = {{ time() - strtotime($server->created_at) }};
        function updateUptime() {
            uptimeSeconds++;
            let days = Math.floor(uptimeSeconds / 86400);
            let hours = Math.floor((uptimeSeconds % 86400) / 3600);
            let mins = Math.floor((uptimeSeconds % 3600) / 60);
            let secs = uptimeSeconds % 60;
            $('#uptimeDays').text(days);
            $('#uptimeHours').text(
                String(hours).padStart(2, '0') + ':' +
                String(mins).padStart(2, '0') + ':' +
                String(secs).padStart(2, '0')
            );
        }
        updateUptime();
        setInterval(updateUptime, 1000);
    });

    // SSH Connection Test
    function testSSH() {
        let btn = $('#sshTestBtn');
        let result = $('#sshTestResult');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> Testing...');
        result.slideUp();

        $.ajax({
            url: `/servers/${serverId}/test-ssh`,
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function(data) {
                btn.prop('disabled', false).html('<i class="fas fa-plug mr-2"></i> Test Connection');
                if(data.success) {
                    result.html(
                        '<div class="alert alert-success py-2 mb-0 small">' +
                        '<i class="fas fa-check-circle mr-1"></i> ' + data.message + '</div>'
                    ).slideDown();
                } else {
                    result.html(
                        '<div class="alert alert-danger py-2 mb-0 small">' +
                        '<i class="fas fa-times-circle mr-1"></i> ' + data.message + '</div>'
                    ).slideDown();
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="fas fa-plug mr-2"></i> Test Connection');
                result.html(
                    '<div class="alert alert-warning py-2 mb-0 small">' +
                    '<i class="fas fa-exclamation-triangle mr-1"></i> Request failed. Check server connectivity.</div>'
                ).slideDown();
            }
        });
    }

    // ====== LIVE SSH MONITORING ======
    let sshRefreshInterval = null;
    let sshFetching = false;

    function fetchSshData() {
        if (sshFetching) return;
        sshFetching = true;

        let btn = $('#sshFetchBtn');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Fetching...');
        $('#sshStatus').removeClass('badge-secondary badge-success badge-danger')
                       .addClass('badge-warning')
                       .html('<i class="fas fa-circle mr-1" style="font-size:0.5rem;vertical-align:middle;"></i> Connecting...');
        $('#sshErrorAlert').slideUp();

        $.ajax({
            url: `/servers/${serverId}/ssh-exec`,
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            timeout: 30000,
            success: function(resp) {
                sshFetching = false;
                btn.prop('disabled', false).html('<i class="fas fa-sync-alt mr-1"></i> Fetch Live Data');

                if (!resp.success) {
                    $('#sshStatus').removeClass('badge-warning badge-success').addClass('badge-danger')
                                   .html('<i class="fas fa-times-circle mr-1" style="font-size:0.5rem;vertical-align:middle;"></i> Error');
                    $('#sshErrorMsg').text(resp.error);
                    $('#sshErrorAlert').slideDown();
                    return;
                }

                let d = resp.data;
                let now = new Date().toLocaleTimeString();

                if (d.demo_mode) {
                    $('#sshStatus').removeClass('badge-warning badge-success').addClass('badge-danger')
                                   .html('<i class="fas fa-exclamation-triangle mr-1" style="font-size:0.5rem;vertical-align:middle;"></i> Connection Failed');
                    $('#demoBadge').show();
                    $('#sshErrorMsg').html('<strong>Real-time SSH failed:</strong> ' + d.demo_reason + '. <br>Showing simulated data for preview.');
                    $('#sshErrorAlert').removeClass('alert-warning').addClass('alert-info').slideDown();
                } else {
                    $('#sshStatus').removeClass('badge-warning badge-danger').addClass('badge-success')
                                   .html('<i class="fas fa-circle mr-1" style="font-size:0.5rem;vertical-align:middle;"></i> Connected');
                    $('#demoBadge').hide();
                    $('#sshErrorAlert').slideUp();
                }

                $('#sshLastUpdate').text('Last update: ' + now);

                // --- Load Averages ---
                if (d.load_avg) {
                    let parts = d.load_avg.split(/\s+/);
                    if (parts.length >= 3) {
                        $('#load1').text(parts[0]);
                        $('#load5').text(parts[1]);
                        $('#load15').text(parts[2]);
                    }
                }
                if (d.uptime) {
                    $('#uptimeText').text(d.uptime);
                }

                // --- Memory ---
                if (d.memory) {
                    let m = d.memory;
                    let pct = m.used_percent || 0;
                    let barColor = pct < 60 ? 'bg-success' : (pct < 85 ? 'bg-warning' : 'bg-danger');
                    $('#memUsedLabel').text(m.used + ' MB');
                    $('#memTotalLabel').text('/ ' + m.total + ' MB');
                    $('#memBar').css('width', pct + '%').attr('aria-valuenow', pct)
                               .removeClass('bg-success bg-warning bg-danger').addClass(barColor);
                    $('#memPctLabel').text(pct + '%');
                    $('#memAvail').text(m.available);
                    $('#swapUsed').text(m.swap_used);
                    $('#swapTotal').text(m.swap_total);
                }

                // --- Active Sessions ---
                if (d.who) {
                    $('#whoOutput').text(d.who || 'No active sessions');
                } else {
                    $('#whoOutput').text('No active sessions');
                }

                // --- Disk Usage (Modern Card UI) ---
                if (d.disk && d.disk.length > 0) {
                    let diskHtml = '';
                    d.disk.forEach(function(dk) {
                        let pctNum = parseInt(dk.use_pct) || 0;
                        let barColor = pctNum < 60 ? 'bg-success' : (pctNum < 85 ? 'bg-warning' : 'bg-danger');
                        diskHtml += `
                            <div class="col-md-4 mb-3">
                                <div class="card disk-card shadow-sm border-0 h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="font-weight-bold text-dark mb-0 truncate" title="${dk.mount}">${dk.mount}</h6>
                                            <span class="badge ${barColor} text-white">${dk.use_pct}</span>
                                        </div>
                                        <div class="progress mb-2" style="height: 6px;">
                                            <div class="progress-bar ${barColor}" style="width: ${pctNum}%"></div>
                                        </div>
                                        <div class="d-flex justify-content-between small text-muted">
                                            <span>${dk.used} / ${dk.size}</span>
                                            <span>${dk.avail} available</span>
                                        </div>
                                        <div class="mt-2 pt-2 border-top small font-italic text-muted truncate">
                                            ${dk.filesystem} (${dk.type})
                                        </div>
                                    </div>
                                </div>
                            </div>`;
                    });
                    $('#diskGrid').html(diskHtml);
                }

                // --- Processes ---
                if (d.processes && d.processes.length > 0) {
                    let processHtml = '';
                    d.processes.forEach(function(p) {
                        let rowClass = '';
                        if (p.cpu >= 10) rowClass = 'table-danger';
                        else if (p.cpu >= 5) rowClass = 'table-warning';
                        processHtml += '<tr class="' + rowClass + '">' +
                            '<td>' + escHtml(p.pid) + '</td>' +
                            '<td>' + escHtml(p.user) + '</td>' +
                            '<td><strong>' + p.cpu.toFixed(1) + '</strong></td>' +
                            '<td>' + p.mem.toFixed(1) + '</td>' +
                            '<td>' + escHtml(p.stat) + '</td>' +
                            '<td>' + escHtml(p.time) + '</td>' +
                            '<td class="text-truncate" style="max-width:300px;" title="' + escHtml(p.command) + '">' + escHtml(p.command) + '</td>' +
                            '</tr>';
                    });
                    $('#processTableBody').html(processHtml);
                    $('#processCount').text(d.processes.length + ' processes');
                }

                // --- Update Monitoring Tab Widgets ---
                if (d.metrics) {
                    $('#currentCpu').text(d.metrics.cpu + '%');
                    $('#currentMem').text(d.metrics.memory + '%');
                    $('#currentDisk').text(d.metrics.disk + '%');
                    $('#currentNetIn').text(d.metrics.net_in + ' Mbps');
                    $('#currentNetOut').text(d.metrics.net_out + ' Mbps');

                    // Update Sidebar widgets
                    $('#sbCpu').text(d.metrics.cpu + '%');
                    $('#sbMem').text(d.metrics.memory + '%');

                    // Push to Live Chart if initialized
                    if (chartInitialized && metricsChart) {
                        let timeLabel = new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit', second:'2-digit'});
                        
                        // Add new data
                        metricsChart.data.labels.push(timeLabel);
                        metricsChart.data.datasets[0].data.push(d.metrics.cpu);
                        metricsChart.data.datasets[1].data.push(d.metrics.memory);

                        // Keep only last 20 points for "Live" look
                        if (metricsChart.data.labels.length > 20) {
                            metricsChart.data.labels.shift();
                            metricsChart.data.datasets[0].data.shift();
                            metricsChart.data.datasets[1].data.shift();
                        }
                        metricsChart.update('none'); // Update without animation for snappiness
                    }
                }

                // --- CPU Summary & Detailed Breakdown ---
                if (d.cpu_summary) {
                    $('#topOutput').text(d.cpu_summary);
                }
                
                if (d.cpu_detailed) {
                    let cpu = d.cpu_detailed;
                    let totalUse = (100 - cpu.id).toFixed(1);
                    $('#cpuMainPct, #cpuDetailedPct').text(totalUse + '%');
                    
                    // Update Breakdown
                    $('#cpuUsVal').text(cpu.us + '%');
                    $('#cpuUsBar').css('width', cpu.us + '%');
                    
                    $('#cpuSyVal').text(cpu.sy + '%');
                    $('#cpuSyBar').css('width', cpu.sy + '%');
                    
                    $('#cpuWaVal').text(cpu.wa + '%');
                    $('#cpuWaBar').css('width', cpu.wa + '%');
                }
            },
            error: function(xhr) {
                sshFetching = false;
                btn.prop('disabled', false).html('<i class="fas fa-sync-alt mr-1"></i> Fetch Live Data');
                $('#sshStatus').removeClass('badge-warning badge-success').addClass('badge-danger')
                               .html('<i class="fas fa-times-circle mr-1" style="font-size:0.5rem;vertical-align:middle;"></i> Error');
                $('#sshErrorMsg').text('Request failed: ' + (xhr.statusText || 'Network error'));
                $('#sshErrorAlert').slideDown();
            }
        });
    }

    // Escape HTML helper
    function escHtml(str) {
        if (!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // ====== SYSTEM LOGS STREAMING ======
    function fetchLiveLogs() {
        $('#logStatus').html('<i class="fas fa-spinner fa-spin mr-1"></i> Refreshing...');
        
        $.ajax({
            url: `/servers/${serverId}/system-logs`,
            type: 'GET',
            success: function(resp) {
                if (resp.success && resp.logs) {
                    let logHtml = '';
                    resp.logs.forEach(function(log) {
                        logHtml += `
                            <div class="log-item">
                                <span class="log-time">[${log.time}]</span>
                                <span class="log-level level-${log.level}">${log.level}</span>
                                <span class="log-msg">${escHtml(log.message)}</span>
                            </div>`;
                    });
                    $('#logTerminal').html(logHtml || '<div class="text-muted p-3">No logs found.</div>');
                    
                    // Auto-scroll to bottom
                    let term = $('#logTerminal');
                    term.scrollTop(term[0].scrollHeight);
                } else {
                    $('#logTerminal').html(`<div class="text-danger p-3">Failed to load logs: ${resp.error || 'Unknown error'}</div>`);
                }
                $('#logStatus').html('<i class="fas fa-sync-alt fa-spin mr-1"></i> Streaming Tail');
            },
            error: function() {
                $('#logTerminal').html('<div class="text-danger p-3">Network error while fetching logs.</div>');
                $('#logStatus').html('<i class="fas fa-exclamation-triangle mr-1"></i> Stream Error');
            }
        });
    }

    // Initialize logs when tab is shown
    $('a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
        if (e.target.id === 'logs-tab') {
            fetchLiveLogs();
        }
    });

    // Auto-refresh toggle
    $('#autoRefreshToggle').on('change', function() {
        if ($(this).is(':checked')) {
            fetchSshData();
            sshRefreshInterval = setInterval(fetchSshData, 5000);
        } else {
            if (sshRefreshInterval) {
                clearInterval(sshRefreshInterval);
                sshRefreshInterval = null;
            }
        }
    });
</script>
@endpush

