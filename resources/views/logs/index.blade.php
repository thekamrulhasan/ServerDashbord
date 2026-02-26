@extends('layouts.admin')
@section('title', 'System Logs')
@section('page-title', 'System Logs Explorer')
@section('breadcrumb')
    <li class="breadcrumb-item active">Logs</li>
@endsection

@section('content')
<div class="card shadow-sm border-0 animate-fade-in-up">
    <!-- Filter Header -->
    <div class="card-header bg-white pt-4 pb-3 border-bottom">
        <form action="{{ route('logs.index') }}" method="GET" id="logFilterForm">
            <div class="row">
                <!-- Search -->
                <div class="col-md-3 col-sm-6 mb-3">
                    <label class="small text-muted font-weight-bold text-uppercase">Search</label>
                    <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span></div>
                        <input type="text" name="search" class="form-control border-left-0 pl-0" placeholder="Search message or context..." value="{{ request('search') }}">
                    </div>
                </div>
                
                <!-- Server -->
                <div class="col-md-2 col-sm-6 mb-3">
                    <label class="small text-muted font-weight-bold text-uppercase">Server</label>
                    <select name="server_id" class="form-control custom-select">
                        <option value="">Any Server</option>
                        @foreach($servers as $id => $name)
                            <option value="{{ $id }}" {{ request('server_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Level -->
                <div class="col-md-2 col-sm-6 mb-3">
                    <label class="small text-muted font-weight-bold text-uppercase">Log Level</label>
                    <select name="level" class="form-control custom-select">
                        <option value="">All Levels</option>
                        <option value="emergency" {{ request('level') == 'emergency' ? 'selected' : '' }} class="text-danger font-weight-bold">Emergency</option>
                        <option value="critical" {{ request('level') == 'critical' ? 'selected' : '' }} class="text-danger">Critical</option>
                        <option value="error" {{ request('level') == 'error' ? 'selected' : '' }} class="text-danger">Error</option>
                        <option value="warning" {{ request('level') == 'warning' ? 'selected' : '' }} class="text-warning">Warning</option>
                        <option value="info" {{ request('level') == 'info' ? 'selected' : '' }} class="text-info">Info</option>
                        <option value="debug" {{ request('level') == 'debug' ? 'selected' : '' }}>Debug</option>
                    </select>
                </div>
                
                <!-- Source -->
                <div class="col-md-2 col-sm-6 mb-3">
                    <label class="small text-muted font-weight-bold text-uppercase">Source</label>
                    <select name="source" class="form-control custom-select">
                        <option value="">All Sources</option>
                        @foreach($sources as $src)
                            <option value="{{ $src }}" {{ request('source') == $src ? 'selected' : '' }}>{{ $src }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Actions -->
                <div class="col-md-3 col-sm-12 mb-3 d-flex align-items-end justify-content-end">
                    @if(request()->except('page'))
                        <a href="{{ route('logs.index') }}" class="btn btn-light mr-2">Clear filters</a>
                    @endif
                    <button type="submit" class="btn btn-primary px-4"><i class="fas fa-filter mr-1"></i> Apply Filter</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Logs Table -->
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="table-layout: fixed;">
                <thead class="bg-light">
                    <tr>
                        <th style="width: 130px;">TIMESTAMP</th>
                        <th style="width: 100px;">LEVEL</th>
                        <th style="width: 140px;">SERVER</th>
                        <th style="width: 130px;">SOURCE</th>
                        <th>MESSAGE / CONTEXT</th>
                    </tr>
                </thead>
                <tbody class="font-family-monospace" style="font-size: 0.85rem;">
                    @forelse($logs as $log)
                    <tr class="log-row">
                        <td class="text-muted text-nowrap align-top">
                            <div>{{ $log->logged_at->format('Y-m-d') }}</div>
                            <div class="font-weight-600">{{ $log->logged_at->format('H:i:s.u') }}</div>
                        </td>
                        <td class="align-top">
                            <span class="badge w-100 rounded-0 p-1" style="background: 
                                {{ $log->level == 'emergency' || $log->level == 'critical' || $log->level == 'error' ? '#fee2e2; color: #ef4444; border: 1px solid #fecaca;' : 
                                  ($log->level == 'warning' ? '#fef3c7; color: #f59e0b; border: 1px solid #fde68a;' : 
                                  ($log->level == 'info' ? '#e0f2fe; color: #0ea5e9; border: 1px solid #bae6fd;' : 
                                  '#f1f5f9; color: #64748b; border: 1px solid #e2e8f0;')) }}">
                                {{ strtoupper($log->level) }}
                            </span>
                        </td>
                        <td class="align-top">
                            @if($log->server)
                                <a href="{{ route('servers.show', $log->server) }}" class="text-primary font-weight-bold" title="View Server">{{ $log->server->name }}</a>
                            @else
                                <span class="text-muted">Global</span>
                            @endif
                        </td>
                        <td class="align-top"><span class="text-secondary">{{ $log->source }}</span></td>
                        <td class="align-top" style="word-wrap: break-word;">
                            <div class="{{ $log->level == 'error' || $log->level == 'critical' ? 'text-danger font-weight-bold' : 'text-dark font-weight-600' }}">
                                {{ $log->message }}
                            </div>
                            
                            @php
                                $contextData = is_string($log->context) ? json_decode($log->context, true) : $log->context;
                            @endphp
                            @if(!empty($contextData) && $contextData !== ['stack_trace' => ''])
                            <div class="mt-2 text-muted" style="font-size: 0.75rem;">
                                <a href="#" onclick="toggleContext(this, {{ $log->id }}); return false;" class="text-info text-decoration-none">
                                    <i class="fas fa-code mr-1"></i> Show JSON Context
                                </a>
                                <div id="context-{{ $log->id }}" class="mt-2 bg-dark text-light p-2 rounded d-none" style="white-space: pre-wrap; font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace;">{{ json_encode($contextData, JSON_PRETTY_PRINT) }}</div>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-5">
                            <i class="fas fa-file-alt fa-3x mb-3 text-muted opacity-25"></i>
                            <h5 class="text-muted mb-0">No logs found matching your filters.</h5>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    @if($logs->hasPages())
    <div class="card-footer bg-white border-top-0 pt-3 pb-3 border-bottom pagination-sm">
        {{ $logs->withQueryString()->links() }}
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    function toggleContext(btn, logId) {
        const el = document.getElementById('context-' + logId);
        if(el.classList.contains('d-none')) {
            el.classList.remove('d-none');
            btn.innerHTML = '<i class="fas fa-times mr-1"></i> Hide JSON Context';
        } else {
            el.classList.add('d-none');
            btn.innerHTML = '<i class="fas fa-code mr-1"></i> Show JSON Context';
        }
    }
</script>
<style>
    .log-row:hover { background-color: #f8fafc !important; }
</style>
@endpush
