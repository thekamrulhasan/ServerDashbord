@extends('layouts.admin')
@section('title', 'Alerts & Incidents')
@section('page-title', 'Alert Management')
@section('breadcrumb')
    <li class="breadcrumb-item active">Alerts</li>
@endsection

@section('content')
<div class="row mb-3">
    <div class="col-md-9">
        <form action="{{ route('alerts.index') }}" method="GET" class="form-inline">
            <div class="input-group mr-2 mb-2">
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status', 'active') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="acknowledged" {{ request('status') == 'acknowledged' ? 'selected' : '' }}>Acknowledged</option>
                    <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Resolved</option>
                </select>
            </div>
            <div class="input-group mr-2 mb-2">
                <select name="severity" class="form-control">
                    <option value="">All Severities</option>
                    <option value="critical" {{ request('severity') == 'critical' ? 'selected' : '' }}>Critical</option>
                    <option value="error" {{ request('severity') == 'error' ? 'selected' : '' }}>Error</option>
                    <option value="warning" {{ request('severity') == 'warning' ? 'selected' : '' }}>Warning</option>
                    <option value="info" {{ request('severity') == 'info' ? 'selected' : '' }}>Info</option>
                </select>
            </div>
            <button type="submit" class="btn btn-outline-primary mb-2"><i class="fas fa-filter mr-1"></i> Filter</button>
            @if(request()->hasAny(['status', 'severity']))
                <a href="{{ route('alerts.index') }}" class="btn btn-link text-muted ml-2 mb-2">Clear</a>
            @endif
        </form>
    </div>
    @if(Auth::user()->hasPermissionTo('manage-alerts'))
    <div class="col-md-3 text-right">
        <button class="btn btn-primary mb-2" data-toggle="modal" data-target="#createAlertModal">
            <i class="fas fa-plus mr-1"></i> Create Alert
        </button>
    </div>
    @endif
</div>

<div class="row">
    @forelse($alerts as $alert)
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card shadow-sm border-0 h-100 animate-fade-in-up" style="border-top: 4px solid var(--{{ $alert->severity == 'critical' ? 'danger' : ($alert->severity == 'error' ? 'danger' : ($alert->severity == 'warning' ? 'warning' : 'info')) }}) !important;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="badge badge-{{ $alert->severity_badge }} text-uppercase px-2 py-1">{{ $alert->severity }}</div>
                    <small class="text-muted"><i class="far fa-clock mr-1"></i> {{ $alert->created_at->diffForHumans() }}</small>
                </div>
                
                <h5 class="font-weight-bold text-dark mb-1">{{ $alert->title }}</h5>
                
                @if($alert->server)
                    <div class="mb-2"><a href="{{ route('servers.show', $alert->server) }}" class="text-info small font-weight-bold"><i class="fas fa-server mr-1"></i> {{ $alert->server->name }}</a></div>
                @else
                    <div class="mb-2"><span class="text-muted small"><i class="fas fa-globe mr-1"></i> Global System</span></div>
                @endif
                
                <p class="text-muted small mb-4" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                    {{ $alert->message }}
                </p>
                
                <div class="mt-auto">
                    <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded">
                        <div>
                            <span class="badge {{ $alert->status == 'active' ? 'badge-danger' : ($alert->status == 'acknowledged' ? 'badge-warning' : 'badge-success') }} px-2 py-1">
                                {{ strtoupper($alert->status) }}
                            </span>
                        </div>
                        
                        @if(Auth::user()->hasPermissionTo('manage-alerts'))
                        <div>
                            @if($alert->status == 'active')
                                <form action="{{ route('alerts.acknowledge', $alert) }}" method="POST" class="d-inline">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn btn-sm btn-outline-warning shadow-sm" title="Acknowledge">Ack</button>
                                </form>
                            @endif
                            @if($alert->status != 'resolved')
                                <form action="{{ route('alerts.resolve', $alert) }}" method="POST" class="d-inline ml-1">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn btn-sm btn-outline-success shadow-sm" title="Resolve"><i class="fas fa-check"></i></button>
                                </form>
                            @endif
                            <form action="{{ route('alerts.destroy', $alert) }}" method="POST" class="d-inline ml-1" onsubmit="return confirm('Delete this alert?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger shadow-sm" title="Delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                        @endif
                    </div>
                    
                    @if($alert->status != 'active' && $alert->acknowledgedBy)
                        <div class="mt-2 text-right">
                            <small class="text-muted" style="font-size: 0.7rem;">Handled by {{ $alert->acknowledgedBy->name }}</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">
                <i class="fas fa-shield-alt fa-4x text-success mb-3 opacity-50"></i>
                <h4 class="text-muted mb-0">System is healthy. No {{ request('status', 'active') }} alerts found.</h4>
            </div>
        </div>
    </div>
    @endforelse
</div>

@if($alerts->hasPages())
<div class="d-flex justify-content-center mt-4">
    {{ $alerts->withQueryString()->links() }}
</div>
@endif

<!-- Create Alert Modal -->
@if(Auth::user()->hasPermissionTo('manage-alerts'))
<div class="modal fade" id="createAlertModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light border-0">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-exclamation-triangle text-warning mr-2"></i>Create Manual Alert</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('alerts.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label class="small text-muted font-weight-bold text-uppercase">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g. High CPU Usage Detected">
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="small text-muted font-weight-bold text-uppercase">Severity <span class="text-danger">*</span></label>
                            <select name="severity" class="form-control" required>
                                <option value="info">Info</option>
                                <option value="warning">Warning</option>
                                <option value="error">Error</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small text-muted font-weight-bold text-uppercase">Server (Optional)</label>
                            <select name="server_id" class="form-control">
                                <option value="">Global / Not specified</option>
                                @foreach(\App\Models\Server::orderBy('name')->get() as $server)
                                    <option value="{{ $server->id }}">{{ $server->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="small text-muted font-weight-bold text-uppercase">Message <span class="text-danger">*</span></label>
                        <textarea name="message" class="form-control" rows="4" required placeholder="Detailed description of the issue..."></textarea>
                    </div>
                    <input type="hidden" name="type" value="manual">
                </div>
                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-link text-muted" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Create Alert</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
