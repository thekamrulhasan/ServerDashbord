@extends('layouts.admin')
@section('title', 'Manage Users & Roles')
@section('page-title', 'User Management')
@section('breadcrumb')
    <li class="breadcrumb-item active">Users</li>
@endsection

@section('content')
<div class="row mb-3">
    <div class="col-md-8">
        <form action="{{ route('users.index') }}" method="GET" class="form-inline">
            <div class="input-group mr-2 mb-2">
                <input type="text" name="search" class="form-control" placeholder="Search name or email..." value="{{ request('search') }}">
            </div>
            <div class="input-group mr-2 mb-2">
                <select name="role" class="form-control">
                    <option value="">All Roles</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}" {{ request('role') == $role->name ? 'selected' : '' }}>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-outline-primary mb-2"><i class="fas fa-search mr-1"></i> Search</button>
            @if(request()->hasAny(['search', 'role']))
                <a href="{{ route('users.index') }}" class="btn btn-link text-muted ml-2 mb-2">Clear</a>
            @endif
        </form>
    </div>
    <div class="col-md-4 text-right">
        <button class="btn btn-primary mb-2" data-toggle="modal" data-target="#createUserModal">
            <i class="fas fa-user-plus mr-1"></i> Add User
        </button>
    </div>
</div>

<div class="card shadow-sm border-0 animate-fade-in-up">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>USER</th>
                        <th>ROLE</th>
                        <th>STATUS</th>
                        <th>JOINED</th>
                        <th class="text-right">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="mr-3 rounded-circle bg-gradient-primary text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 40px; height: 40px; font-size: 1.2rem; background: var(--gradient-1);">
                                    {{ substr($user->name, 0, 1) }}
                                </div>
                                <div>
                                    <div class="font-weight-bold text-dark">{{ $user->name }}
                                        @if($user->id == Auth::id())
                                            <span class="badge badge-info ml-1">You</span>
                                        @endif
                                    </div>
                                    <small class="text-muted">{{ $user->email }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            @foreach($user->roles as $r)
                                <span class="badge badge-primary px-2 py-1" style="{{ $r->name == 'Admin' ? 'background: var(--danger);' : ($r->name == 'DevOps Engineer' ? 'background: var(--warning); color: #000;' : '') }}">{{ $r->name }}</span>
                            @endforeach
                        </td>
                        <td>
                            @if($user->is_active)
                                <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Active</span>
                            @else
                                <span class="badge badge-secondary px-2 py-1"><i class="fas fa-ban mr-1"></i> Inactive</span>
                            @endif
                        </td>
                        <td><small class="text-muted">{{ $user->created_at->format('M j, Y') }}</small></td>
                        <td class="text-right">
                            <button class="btn btn-sm btn-outline-info" data-toggle="modal" data-target="#editUserModal{{ $user->id }}" title="Edit Details & Roles">
                                <i class="fas fa-edit"></i>
                            </button>
                            
                            @if($user->id !== Auth::id())
                                <form action="{{ route('users.toggleActive', $user) }}" method="POST" class="d-inline ml-1">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn btn-sm btn-outline-{{ $user->is_active ? 'warning' : 'success' }}" title="{{ $user->is_active ? 'Deactivate' : 'Activate' }}">
                                        <i class="fas fa-power-off"></i>
                                    </button>
                                </form>
                                <form action="{{ route('users.destroy', $user) }}" method="POST" class="d-inline ml-1" onsubmit="return confirm('Are you sure you want to permanently delete this user?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            @else
                                <button class="btn btn-sm btn-outline-secondary ml-1" disabled title="Cannot deform yourself"><i class="fas fa-power-off"></i></button>
                                <button class="btn btn-sm btn-outline-secondary ml-1" disabled title="Cannot delete yourself"><i class="fas fa-trash"></i></button>
                            @endif
                        </td>
                    </tr>


                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @if($users->hasPages())
    <div class="card-footer bg-white border-top-0 border-bottom">
        {{ $users->withQueryString()->links() }}
    </div>
    @endif
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light border-0">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-user-plus text-primary mr-2"></i>Create New User</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="small text-muted font-weight-bold text-uppercase">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="John Doe">
                    </div>
                    <div class="form-group">
                        <label class="small text-muted font-weight-bold text-uppercase">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" required placeholder="john@example.com">
                    </div>
                    <div class="form-group">
                        <label class="small text-muted font-weight-bold text-uppercase">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required minlength="8" placeholder="Enter secure password">
                    </div>
                    <div class="form-group">
                        <label class="small text-muted font-weight-bold text-uppercase">Assign Roles <span class="text-danger">*</span></label>
                        <div class="p-3 border rounded bg-light">
                            @foreach($roles as $role)
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" name="roles[]" value="{{ $role->name }}" class="custom-control-input" id="new_role_{{ $role->id }}" {{ $role->name == 'Viewer' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="new_role_{{ $role->id }}">{{ $role->name }}</label>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-link text-muted" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus-circle mr-1"></i> Add User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modals -->
@foreach($users as $user)
<div class="modal fade text-left" id="editUserModal{{ $user->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light border-0">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-user-edit text-primary mr-2"></i>Edit User</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('users.update', $user) }}" method="POST">
                @csrf @method('PUT')
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="small text-muted font-weight-bold text-uppercase">Full Name</label>
                        <input type="text" name="name" class="form-control" value="{{ $user->name }}" required>
                    </div>
                    <div class="form-group">
                        <label class="small text-muted font-weight-bold text-uppercase">Email Address</label>
                        <input type="email" name="email" class="form-control" value="{{ $user->email }}" required>
                    </div>
                    <div class="form-group">
                        <label class="small text-muted font-weight-bold text-uppercase">Assign Roles</label>
                        <div class="p-3 border rounded bg-light">
                            @foreach($roles as $role)
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" name="roles[]" value="{{ $role->name }}" class="custom-control-input" id="role{{ $user->id }}_{{ $role->id }}" {{ $user->hasRole($role->name) ? 'checked' : '' }} {{ $user->id === Auth::id() && $role->name === 'Admin' ? 'disabled' : '' }}>
                                <label class="custom-control-label" for="role{{ $user->id }}_{{ $role->id }}">{{ $role->name }}</label>
                            </div>
                            @endforeach
                        </div>
                        @if($user->id === Auth::id())
                            <small class="text-danger mt-1 d-block">You cannot remove your own Admin privileges.</small>
                        @endif
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-link text-muted" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@endsection
