@extends('layouts.admin')
@section('title', 'Pipeline - ' . $deployment->project_name)
@section('page-title')
Pipeline: <span class="text-primary">{{ $deployment->project_name }}</span>
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('deployments.index') }}">Deployments</a></li>
    <li class="breadcrumb-item active">Pipeline Details</li>
@endsection

@section('content')
<div class="row animate-fade-in-up">
    <!-- Deployment Info Box -->
    <div class="col-lg-4 mb-4">
        <div class="card shadow-sm border-0 border-top-{{ $deployment->severity_badge ?? 'primary' }} h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <h5 class="mb-0 font-weight-bold text-dark">Execution Details</h5>
                    <span class="badge badge-{{ $deployment->status_badge }} px-3 py-1" style="font-size: 0.85rem; border-radius: 8px;">
                        @if($deployment->status == 'running')<i class="fas fa-circle-notch fa-spin mr-1"></i>@endif
                        {{ strtoupper($deployment->status) }}
                    </span>
                </div>

                <div class="mb-3">
                    <small class="text-muted text-uppercase font-weight-bold d-block mb-1">Target Server</small>
                    <div class="d-flex align-items-center">
                        <i class="fas fa-server text-info mr-2"></i>
                        @if($deployment->server)
                            <a href="{{ route('servers.show', $deployment->server) }}" class="text-dark font-weight-bold">{{ $deployment->server->name }}</a>
                        @else
                            <span class="text-danger">Server Deleted</span>
                        @endif
                    </div>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted text-uppercase font-weight-bold d-block mb-1">Source Code</small>
                    <div><i class="fab fa-git-alt text-orange mr-2"></i> <code>{{ $deployment->branch }}</code></div>
                    <div class="mt-1"><i class="fas fa-hashtag text-muted mr-2"></i> <code class="text-muted">{{ $deployment->commit_hash }}</code></div>
                </div>

                <div class="mb-3">
                    <small class="text-muted text-uppercase font-weight-bold d-block mb-1">Triggered By</small>
                    <div><i class="fas fa-user-circle text-primary mr-2"></i> {{ $deployment->user->name ?? 'System' }}</div>
                </div>

                <div class="row pt-3 border-top mt-4">
                    <div class="col-6">
                        <small class="text-muted text-uppercase font-weight-bold pl-1">Started</small>
                        <div class="font-weight-600 mt-1"><i class="far fa-play-circle text-success mr-1"></i> {{ $deployment->started_at ? $deployment->started_at->format('H:i:s') : 'Waiting' }}</div>
                    </div>
                    <div class="col-6">
                        <small class="text-muted text-uppercase font-weight-bold pl-1">Duration</small>
                        <div class="font-weight-600 mt-1"><i class="far fa-clock text-info mr-1"></i> {{ $deployment->duration }}</div>
                    </div>
                </div>

                @if($deployment->status == 'running' && Auth::user()->hasPermissionTo('manage-deployments'))
                <div class="mt-4 pt-3 border-top text-center">
                    <form action="{{ route('deployments.destroy', $deployment) }}" method="POST" onsubmit="return confirm('Abort this deployment?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-block btn-outline-danger shadow-sm">
                            <i class="fas fa-times-circle mr-2"></i> Abort Pipeline
                        </button>
                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Pipeline Steps Viewer -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white border-bottom-0 pt-4 pb-2 d-flex justify-content-between">
                <h5 class="mb-0 font-weight-bold text-dark"><i class="fas fa-stream mr-2 text-primary"></i> Pipeline Stages</h5>
                @if($deployment->status == 'running')
                    <span class="text-primary animate-pulse" style="font-size: 0.85rem;"><i class="fas fa-circle mr-1" style="font-size: 0.5rem; vertical-align: middle;"></i> Live</span>
                @endif
            </div>
            <div class="card-body">
                <div class="pipeline-container">
                    @forelse($deployment->steps->sortBy('order') as $step)
                        <div class="pipeline-step {{ $step->status == 'failed' ? 'border-danger bg-red-50' : '' }} mb-3 p-3 rounded shadow-sm border" style="background: {{ $step->status == 'success' ? '#f8fafc' : ($step->status == 'running' ? '#f0f9ff' : ($step->status == 'failed' ? '#fef2f2' : '#ffffff')) }}; {{ $step->status == 'running' ? 'border-color: #3b82f6 !important; border-left: 4px solid #3b82f6 !important;' : '' }}">
                            
                            <!-- Header -->
                            <div class="d-flex justify-content-between align-items-center mb-2" style="cursor: pointer;" data-toggle="collapse" data-target="#step-{{ $step->id }}">
                                <div class="d-flex align-items-center">
                                    <div class="step-icon mr-3" style="width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: {{ $step->status == 'success' ? '#10b981' : ($step->status == 'running' ? '#3b82f6' : ($step->status == 'failed' ? '#ef4444' : '#e2e8f0')) }}; color: white;">
                                        @if($step->status == 'success') <i class="fas fa-check"></i>
                                        @elseif($step->status == 'running') <i class="fas fa-spinner fa-spin"></i>
                                        @elseif($step->status == 'failed') <i class="fas fa-times"></i>
                                        @else <i class="fas fa-minus text-muted"></i>
                                        @endif
                                    </div>
                                    <h6 class="mb-0 font-weight-bold {{ $step->status == 'pending' ? 'text-muted' : 'text-dark' }}">[{{ $step->order }}] {{ $step->name }}</h6>
                                </div>
                                <div class="d-flex align-items-center">
                                    <!-- Duration -->
                                    <small class="text-muted mr-3 font-family-monospace">
                                        @if($step->started_at && $step->finished_at)
                                            {{ $step->started_at->diffInSeconds($step->finished_at) }}s
                                        @elseif($step->started_at)
                                            <span class="text-primary italic">Running...</span>
                                        @endif
                                    </small>
                                    <i class="fas fa-chevron-down text-muted" style="transition: transform 0.3s; font-size: 0.8rem;"></i>
                                </div>
                            </div>
                            
                            <!-- Logs Collapse -->
                            <div id="step-{{ $step->id }}" class="collapse {{ in_array($step->status, ['failed', 'running']) ? 'show' : '' }}">
                                @if($step->output)
                                <div class="mt-3 bg-dark p-3 rounded text-light font-family-monospace" style="font-size: 0.8rem; overflow-x: auto; max-height: 400px; border-left: 3px solid {{ $step->status == 'failed' ? '#ef4444' : '#64748b' }};">
                                    <pre class="mb-0 text-light" style="white-space: pre-wrap; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">{{ $step->output }}</pre>
                                </div>
                                @else
                                <div class="mt-2 text-muted small px-5 italic">No logs generated for this step yet.</div>
                                @endif
                            </div>

                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-cogs fa-2x mb-3 text-secondary"></i>
                            <p>Initializing pipeline stages...</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Auto-refresh the page if deployment is running
    @if($deployment->status == 'running')
        setTimeout(() => {
            window.location.reload();
        }, 5000);
    @endif
    
    // Rotate caret icon on collapse toggle
    $('.collapse').on('show.bs.collapse', function() {
        $(this).parent().find('.fa-chevron-down').css('transform', 'rotate(180deg)');
    }).on('hide.bs.collapse', function() {
        $(this).parent().find('.fa-chevron-down').css('transform', 'rotate(0deg)');
    });
</script>
@endpush
