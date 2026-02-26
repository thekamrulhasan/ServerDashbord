@extends('layouts.admin')
@section('title', 'Deployments')
@section('page-title', 'Deployments')
@section('breadcrumb')
    <li class="breadcrumb-item active">Deployments</li>
@endsection

@section('content')
<div class="row mb-3">
    <div class="col-md-8">
        <form action="{{ route('deployments.index') }}" method="GET" class="form-inline">
            <div class="input-group mr-2">
                <input type="text" name="search" class="form-control" placeholder="Search project/hash..." value="{{ request('search') }}">
            </div>
            <div class="input-group mr-2">
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="running" {{ request('status') == 'running' ? 'selected' : '' }}>Running</option>
                    <option value="success" {{ request('status') == 'success' ? 'selected' : '' }}>Success</option>
                    <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <button type="submit" class="btn btn-outline-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('deployments.index') }}" class="btn btn-link text-muted ml-2">Clear</a>
            @endif
        </form>
    </div>
    @if(Auth::user()->hasPermissionTo('manage-deployments'))
    <div class="col-md-4 text-right">
        <button class="btn btn-primary" data-toggle="modal" data-target="#newDeploymentModal">
            <i class="fas fa-rocket mr-1"></i> New Deployment
        </button>
    </div>
    @endif
</div>

<div class="card shadow-sm border-0 animate-fade-in-up">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>PROJECT / COMMIT</th>
                        <th>SERVER</th>
                        <th>BRANCH</th>
                        <th>STATUS</th>
                        <th>INITIATOR</th>
                        <th>DURATION</th>
                        <th>DATE</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($deployments as $deploy)
                    <tr>
                        <td>
                            <div class="font-weight-bold text-dark">{{ $deploy->project_name }}</div>
                            <small class="text-muted"><i class="fab fa-git-alt mr-1"></i> {{ substr($deploy->commit_hash, 0, 8) }}</small>
                        </td>
                        <td>
                            @if($deploy->server)
                                <a href="{{ route('servers.show', $deploy->server) }}" class="text-info font-weight-bold">{{ $deploy->server->name }}</a>
                            @else
                                <span class="text-muted italic">Unknown Server</span>
                            @endif
                        </td>
                        <td><code><i class="fas fa-code-branch mr-1 text-muted"></i>{{ $deploy->branch }}</code></td>
                        <td>
                            <span class="badge badge-{{ $deploy->status_badge }} px-2 py-1" style="border-radius: 6px;">
                                @if($deploy->status == 'running')
                                    <i class="fas fa-circle-notch fa-spin mr-1"></i>
                                @endif
                                {{ strtoupper($deploy->status) }}
                            </span>
                        </td>
                        <td>
                            @if($deploy->user)
                                <div class="d-flex align-items-center">
                                    <div class="mr-2 rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 24px; height: 24px; font-size: 0.7rem;">
                                        {{ substr($deploy->user->name, 0, 1) }}
                                    </div>
                                    <small>{{ $deploy->user->name }}</small>
                                </div>
                            @else
                                <small class="text-muted">System</small>
                            @endif
                        </td>
                        <td><small class="text-muted"><i class="far fa-clock mr-1"></i>{{ $deploy->duration }}</small></td>
                        <td>
                            <small class="d-block">{{ $deploy->created_at->format('M j, Y') }}</small>
                            <small class="text-muted">{{ $deploy->created_at->format('H:i') }}</small>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('deployments.show', $deploy) }}" class="btn btn-sm btn-outline-info">
                                <i class="fas fa-eye"></i> View Pipeline
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fas fa-rocket fa-3x mb-3 opacity-25"></i>
                            <p class="mb-0">No deployments found matching your criteria.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($deployments->hasPages())
    <div class="card-footer bg-white border-top-0 border-bottom">
        {{ $deployments->withQueryString()->links() }}
    </div>
    @endif
</div>

<!-- New Deployment Modal placeholder -->
@if(Auth::user()->hasPermissionTo('manage-deployments'))
<div class="modal fade" id="newDeploymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header border-bottom-0 bg-light">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-rocket text-primary mr-2"></i>Trigger Deployment</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('deployments.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-4">
                        <label class="font-weight-600 text-muted small text-uppercase">Target Server <span class="text-danger">*</span></label>
                        <select name="server_id" class="form-control custom-select" required>
                            <option value="">Select a server...</option>
                            @foreach(\App\Models\Server::where('status', 'online')->get() as $server)
                                <option value="{{ $server->id }}">{{ $server->name }} ({{ $server->ip_address }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-4">
                        <label class="font-weight-600 text-muted small text-uppercase">Project Repository <span class="text-danger">*</span></label>
                        <input type="text" name="project_name" class="form-control" required placeholder="e.g. org/frontend-app" value="acme-corp/frontend-app">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-group mb-0">
                                <label class="font-weight-600 text-muted small text-uppercase">Branch</label>
                                <input type="text" name="branch" class="form-control" placeholder="master" value="master">
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-group mb-0">
                                <label class="font-weight-600 text-muted small text-uppercase">Commit Hash</label>
                                <input type="text" name="commit_hash" class="form-control" placeholder="Auto-detected">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 bg-light">
                    <button type="button" class="btn btn-link text-muted" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="fas fa-play mr-2"></i> Start Pipeline</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@endsection
