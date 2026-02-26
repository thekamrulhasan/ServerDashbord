@extends('layouts.admin')
@section('title', 'Servers')
@section('page-title', 'Server Inventory')
@section('breadcrumb')
    <li class="breadcrumb-item active">Servers</li>
@endsection

@section('content')
<div class="row mb-3">
    <div class="col-md-8">
        <form action="{{ route('servers.index') }}" method="GET" class="form-inline">
            <div class="input-group mr-2">
                <input type="text" name="search" class="form-control" placeholder="Search servers..." value="{{ request('search') }}">
            </div>
            <div class="input-group mr-2">
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="online" {{ request('status') == 'online' ? 'selected' : '' }}>Online</option>
                    <option value="offline" {{ request('status') == 'offline' ? 'selected' : '' }}>Offline</option>
                    <option value="maintenance" {{ request('status') == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                    <option value="degraded" {{ request('status') == 'degraded' ? 'selected' : '' }}>Degraded</option>
                </select>
            </div>
            <button type="submit" class="btn btn-outline-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('servers.index') }}" class="btn btn-link text-muted ml-2">Clear</a>
            @endif
        </form>
    </div>
    @if(Auth::user()->hasPermissionTo('manage-servers'))
    <div class="col-md-4 text-right">
        <button class="btn btn-primary" data-toggle="modal" data-target="#addServerModal">
            <i class="fas fa-plus mr-1"></i> Add Server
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
                        <th>SERVER</th>
                        <th>IP ADDRESS</th>
                        <th>OS</th>
                        <th>SPECS</th>
                        <th>STATUS</th>
                        <th>LAST SEEN</th>
                        <th class="text-right">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($servers as $server)
                    <tr>
                        <td>
                            <div class="font-weight-bold text-dark">{{ $server->name }}</div>
                            <small class="text-muted">{{ $server->hostname }}</small>
                        </td>
                        <td><code>{{ $server->ip_address }}</code></td>
                        <td>
                            @if(str_contains(strtolower($server->os), 'ubuntu') || str_contains(strtolower($server->os), 'linux'))
                                <i class="fab fa-linux text-muted mr-1"></i>
                            @elseif(str_contains(strtolower($server->os), 'windows'))
                                <i class="fab fa-windows text-muted mr-1"></i>
                            @else
                                <i class="fas fa-laptop text-muted mr-1"></i>
                            @endif
                            {{ $server->os }}
                        </td>
                        <td>
                            <small class="d-block text-muted">{{ $server->cpu_cores }} Cores, {{ $server->ram_gb }}GB RAM</small>
                            <small class="d-block text-muted">{{ $server->disk_gb }}GB Disk</small>
                        </td>
                        <td>
                            <span class="badge badge-{{ $server->status_badge }}">
                                {{ ucfirst($server->status) }}
                            </span>
                        </td>
                        <td><small>{{ $server->updated_at->diffForHumans() }}</small></td>
                        <td class="text-right">
                            <a href="{{ route('servers.show', $server) }}" class="btn btn-sm btn-outline-info" title="View Details">
                                <i class="fas fa-chart-line"></i>
                            </a>
                            @if(Auth::user()->hasPermissionTo('manage-servers'))
                            <button class="btn btn-sm btn-outline-secondary" onclick="editServer({{ $server->id }})" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="{{ route('servers.destroy', $server) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this server? All associated metrics and logs will also be deleted.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="fas fa-server fa-2x mb-3 opacity-50"></i>
                            <p>No servers found matching your criteria.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($servers->hasPages())
    <div class="card-footer bg-white border-top-0">
        {{ $servers->withQueryString()->links() }}
    </div>
    @endif
</div>

<!-- Add Server Modal Placeholder -->
@if(Auth::user()->hasPermissionTo('manage-servers'))
<div class="modal fade" id="addServerModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Server</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('servers.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Server Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Web Prod 1">
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Hostname <span class="text-danger">*</span></label>
                                <input type="text" name="hostname" class="form-control" required placeholder="e.g. web-01.prod.loc">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>IP Address <span class="text-danger">*</span></label>
                                <input type="text" name="ip_address" class="form-control" required placeholder="e.g. 192.168.1.10">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control" required>
                                    <option value="online">Online</option>
                                    <option value="offline">Offline</option>
                                    <option value="maintenance">Maintenance</option>
                                    <option value="degraded">Degraded</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Environment <span class="text-danger">*</span></label>
                                <select name="environment" class="form-control" required>
                                    <option value="production">Production</option>
                                    <option value="staging">Staging</option>
                                    <option value="development">Development</option>
                                    <option value="testing">Testing</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Operating System</label>
                        <input type="text" name="os" class="form-control" placeholder="e.g. Ubuntu 22.04 LTS">
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>CPU Cores</label>
                                <input type="number" name="cpu_cores" class="form-control" min="1">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>RAM (GB)</label>
                                <input type="number" name="ram_gb" class="form-control" min="1" step="0.5">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Disk (GB)</label>
                                <input type="number" name="disk_gb" class="form-control" min="1">
                            </div>
                        </div>
                    </div>
                    
                    <hr class="mt-4 mb-3 border-light">
                    <h6 class="font-weight-bold mb-3 text-primary"><i class="fas fa-key mr-2"></i>SSH Access Details</h6>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>SSH User</label>
                                <input type="text" name="ssh_user" class="form-control" placeholder="e.g. root">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Port</label>
                                <input type="number" name="ssh_port" class="form-control" value="22" min="1" max="65535">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>SSH Password <small class="text-muted">(Optional)</small></label>
                        <input type="password" name="ssh_password" class="form-control" placeholder="Leave blank if using SSH keys" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label>SSH Private Key <small class="text-muted">(Optional)</small></label>
                        <textarea name="ssh_key" class="form-control text-monospace" rows="3" placeholder="Paste your RSA/Ed25519 private key here..." style="font-size: 0.85rem;"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Server</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if(Auth::user()->hasPermissionTo('manage-servers'))
<!-- Edit Server Modal Placeholder -->
<div class="modal fade" id="editServerModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Server</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editServerForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group">
                        <label>Server Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Hostname <span class="text-danger">*</span></label>
                                <input type="text" name="hostname" id="edit_hostname" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>IP Address <span class="text-danger">*</span></label>
                                <input type="text" name="ip_address" id="edit_ip_address" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status <span class="text-danger">*</span></label>
                                <select name="status" id="edit_status" class="form-control" required>
                                    <option value="online">Online</option>
                                    <option value="offline">Offline</option>
                                    <option value="maintenance">Maintenance</option>
                                    <option value="degraded">Degraded</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Environment <span class="text-danger">*</span></label>
                                <select name="environment" id="edit_environment" class="form-control" required>
                                    <option value="production">Production</option>
                                    <option value="staging">Staging</option>
                                    <option value="development">Development</option>
                                    <option value="testing">Testing</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Operating System</label>
                        <input type="text" name="os" id="edit_os" class="form-control">
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>CPU Cores</label>
                                <input type="number" name="cpu_cores" id="edit_cpu_cores" class="form-control" min="1">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>RAM (GB)</label>
                                <input type="number" name="ram_gb" id="edit_ram_gb" class="form-control" min="1" step="0.5">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Disk (GB)</label>
                                <input type="number" name="disk_gb" id="edit_disk_gb" class="form-control" min="1">
                            </div>
                        </div>
                    </div>
                    
                    <hr class="mt-4 mb-3 border-light">
                    <h6 class="font-weight-bold mb-3 text-primary"><i class="fas fa-key mr-2"></i>SSH Access Details</h6>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>SSH User</label>
                                <input type="text" name="ssh_user" id="edit_ssh_user" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Port</label>
                                <input type="number" name="ssh_port" id="edit_ssh_port" class="form-control" min="1" max="65535">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>SSH Password <small class="text-muted">(Optional)</small></label>
                        <input type="password" name="ssh_password" class="form-control" placeholder="Leave blank to keep current password" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label>SSH Private Key <small class="text-muted">(Optional)</small></label>
                        <textarea name="ssh_key" class="form-control text-monospace" rows="3" placeholder="Leave blank to keep current key" style="font-size: 0.85rem;"></textarea>
                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i> Passwords and keys are hidden for security. Uploading new ones will replace the existing ones.</small>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Server</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
    function editServer(id) {
        // Fetch server details
        fetch(`/servers/${id}/edit`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('edit_name').value = data.name;
                document.getElementById('edit_hostname').value = data.hostname;
                document.getElementById('edit_ip_address').value = data.ip_address;
                document.getElementById('edit_status').value = data.status;
                document.getElementById('edit_environment').value = data.environment;
                document.getElementById('edit_os').value = data.os;
                document.getElementById('edit_cpu_cores').value = data.cpu_cores;
                document.getElementById('edit_ram_gb').value = data.ram_gb;
                document.getElementById('edit_disk_gb').value = data.disk_gb;
                document.getElementById('edit_ssh_user').value = data.ssh_user;
                document.getElementById('edit_ssh_port').value = data.ssh_port || 22;
                
                document.getElementById('editServerForm').action = `/servers/${id}`;
                
                $('#editServerModal').modal('show');
            })
            .catch(error => {
                console.error('Error fetching server data:', error);
                alert('An error occurred while fetching server details.');
            });
    }
</script>
@endpush
