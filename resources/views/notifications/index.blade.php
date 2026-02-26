@extends('layouts.admin')
@section('title', 'Notifications')
@section('page-title', 'Your Notifications')
@section('breadcrumb')
    <li class="breadcrumb-item active">Notifications</li>
@endsection

@section('content')
<div class="row align-items-center mb-4">
    <div class="col-md-6">
        <h5 class="text-dark mb-0">Inbox 
            @if($notifications->where('read_at', null)->count() > 0)
                <span class="badge badge-primary ml-2">{{ $notifications->where('read_at', null)->count() }} Unread</span>
            @endif
        </h5>
    </div>
    <div class="col-md-6 text-md-right mt-2 mt-md-0">
        @if($notifications->count() > 0)
        <form action="{{ route('notifications.readAll') }}" method="POST" class="d-inline mr-2">
            @csrf @method('PUT')
            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="fas fa-check-double mr-1"></i> Mark All Read</button>
        </form>
        @endif
    </div>
</div>

<div class="card shadow-sm border-0 animate-fade-in-up">
    <div class="card-body p-0">
        <div class="list-group list-group-flush">
            @forelse($notifications as $notif)
                <div class="list-group-item list-group-item-action p-4 border-bottom {{ is_null($notif->read_at) ? 'bg-light border-left-primary' : '' }}" style="transition: all 0.2s; {{ is_null($notif->read_at) ? 'border-left-width: 4px;' : 'border-left: 4px solid transparent;' }}">
                    <div class="row align-items-center">
                        <!-- Icon -->
                        <div class="col-auto">
                            @php
                                $iconBg = $notif->type === 'alert' ? '#fee2e2' : ($notif->type === 'warning' ? '#fef3c7' : ($notif->type === 'success' ? '#d1fae5' : '#dbeafe'));
                                $iconColor = $notif->type === 'alert' ? '#ef4444' : ($notif->type === 'warning' ? '#f59e0b' : ($notif->type === 'success' ? '#10b981' : '#3b82f6'));
                            @endphp
                            <div class="rounded-circle d-flex align-items-center justify-content-center mt-1" style="width: 45px; height: 45px; background: {{ $iconBg }}; color: {{ $iconColor }};">
                                <i class="{{ $notif->icon ?? 'fas fa-bell' }} fa-lg"></i>
                            </div>
                        </div>
                        
                        <!-- Content -->
                        <div class="col">
                            <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                <h6 class="mb-0 {{ is_null($notif->read_at) ? 'font-weight-bold text-dark' : 'text-secondary' }}">
                                    {{ $notif->title }}
                                </h6>
                                <small class="text-muted text-nowrap ml-2"><i class="far fa-clock mr-1"></i>{{ $notif->created_at->diffForHumans() }}</small>
                            </div>
                            <p class="mb-1 {{ is_null($notif->read_at) ? 'text-dark' : 'text-muted' }}" style="font-size: 0.9rem;">{{ $notif->body }}</p>
                        </div>
                        
                        <!-- Actions -->
                        <div class="col-auto text-right mt-2 mt-md-0">
                            @if(is_null($notif->read_at))
                                <form action="{{ route('notifications.read', $notif) }}" method="POST" class="d-inline">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn btn-sm btn-light text-primary" title="Mark as Read" data-toggle="tooltip">
                                        <i class="fas fa-circle" style="font-size: 0.6rem;"></i>
                                    </button>
                                </form>
                            @endif
                            <form action="{{ route('notifications.destroy', $notif) }}" method="POST" class="d-inline ml-1">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light text-danger" title="Delete" data-toggle="tooltip">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 border-bottom">
                    <div class="rounded-circle bg-light d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                        <i class="fas fa-bell-slash fa-2x text-muted opacity-50"></i>
                    </div>
                    <h5 class="text-muted">You're all caught up!</h5>
                    <p class="text-muted small">No notifications found in your inbox.</p>
                </div>
            @endforelse
        </div>
    </div>
    
    @if($notifications->hasPages())
    <div class="card-footer bg-white border-top-0 pt-3 pb-3 border-bottom">
        {{ $notifications->links() }}
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('[data-toggle="tooltip"]').tooltip()
    })
</script>
@endpush
