<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Server;
use App\Models\ServerMetric;
use App\Models\Deployment;
use App\Models\DeploymentStep;
use App\Models\SystemLog;
use App\Models\Alert;
use App\Models\UserNotification;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Starting DevOps Dashboard Database Seeding...');

        // ── Permissions ──
        $this->command->info('Seeding Permissions...');
        $permissions = [
            'view-dashboard',
            'manage-servers', 'view-servers',
            'manage-deployments', 'view-deployments', 'run-deployments',
            'manage-logs', 'view-logs',
            'manage-alerts', 'view-alerts', 'acknowledge-alerts',
            'manage-users', 'view-users',
            'manage-roles', 'view-roles',
            'manage-notifications',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // ── Roles ──
        $this->command->info('Seeding Roles...');
        $admin = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->syncPermissions($permissions);

        $devops = Role::firstOrCreate(['name' => 'DevOps Engineer', 'guard_name' => 'web']);
        $devops->syncPermissions([
            'view-dashboard', 'manage-servers', 'view-servers',
            'manage-deployments', 'view-deployments', 'run-deployments',
            'manage-logs', 'view-logs',
            'manage-alerts', 'view-alerts', 'acknowledge-alerts',
            'view-users', 'manage-notifications',
        ]);

        $developer = Role::firstOrCreate(['name' => 'Developer', 'guard_name' => 'web']);
        $developer->syncPermissions([
            'view-dashboard', 'view-servers',
            'view-deployments', 'run-deployments',
            'view-logs', 'view-alerts', 'view-users',
        ]);

        $viewer = Role::firstOrCreate(['name' => 'Viewer', 'guard_name' => 'web']);
        $viewer->syncPermissions([
            'view-dashboard', 'view-servers', 'view-deployments',
            'view-logs', 'view-alerts',
        ]);

        // ── Users ──
        $this->command->info('Seeding Users...');
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@devops.local'],
            ['name' => 'System Admin', 'password' => bcrypt('password'), 'is_active' => true]
        );
        $adminUser->assignRole('Admin');

        $devopsUser = User::firstOrCreate(
            ['email' => 'devops@devops.local'],
            ['name' => 'Jane DevOps', 'password' => bcrypt('password'), 'is_active' => true]
        );
        $devopsUser->assignRole('DevOps Engineer');

        $devUser = User::firstOrCreate(
            ['email' => 'dev@devops.local'],
            ['name' => 'John Developer', 'password' => bcrypt('password'), 'is_active' => true]
        );
        $devUser->assignRole('Developer');

        $viewerUser = User::firstOrCreate(
            ['email' => 'viewer@devops.local'],
            ['name' => 'Sarah Viewer', 'password' => bcrypt('password'), 'is_active' => true]
        );
        $viewerUser->assignRole('Viewer');

        // ── Servers ──
        $this->command->info('Seeding Servers...');
        $servers = [
            ['name' => 'Web Server 01', 'hostname' => 'web-01.prod.local', 'ip_address' => '10.0.1.10', 'status' => 'online', 'os' => 'Ubuntu 22.04 LTS', 'cpu_cores' => 8, 'ram_gb' => 16, 'disk_gb' => 500, 'environment' => 'production', 'description' => 'Primary web server handling HTTP traffic', 'created_by' => $adminUser->id],
            ['name' => 'Web Server 02', 'hostname' => 'web-02.prod.local', 'ip_address' => '10.0.1.11', 'status' => 'online', 'os' => 'Ubuntu 22.04 LTS', 'cpu_cores' => 8, 'ram_gb' => 16, 'disk_gb' => 500, 'environment' => 'production', 'description' => 'Secondary web server for load balancing', 'created_by' => $adminUser->id],
            ['name' => 'Database Server', 'hostname' => 'db-01.prod.local', 'ip_address' => '10.0.2.10', 'status' => 'online', 'os' => 'Ubuntu 22.04 LTS', 'cpu_cores' => 16, 'ram_gb' => 64, 'disk_gb' => 2000, 'environment' => 'production', 'description' => 'Primary MySQL database server', 'created_by' => $adminUser->id],
            ['name' => 'Redis Cache', 'hostname' => 'cache-01.prod.local', 'ip_address' => '10.0.3.10', 'status' => 'online', 'os' => 'Alpine Linux 3.18', 'cpu_cores' => 4, 'ram_gb' => 32, 'disk_gb' => 100, 'environment' => 'production', 'description' => 'Redis cache and session store', 'created_by' => $adminUser->id],
            ['name' => 'CI/CD Runner', 'hostname' => 'ci-01.dev.local', 'ip_address' => '10.0.4.10', 'status' => 'online', 'os' => 'Ubuntu 22.04 LTS', 'cpu_cores' => 4, 'ram_gb' => 8, 'disk_gb' => 250, 'environment' => 'development', 'description' => 'GitLab CI/CD runner', 'created_by' => $devopsUser->id],
            ['name' => 'Staging Server', 'hostname' => 'staging-01.local', 'ip_address' => '10.0.5.10', 'status' => 'degraded', 'os' => 'Ubuntu 22.04 LTS', 'cpu_cores' => 4, 'ram_gb' => 8, 'disk_gb' => 200, 'environment' => 'staging', 'description' => 'Staging environment for pre-production testing', 'created_by' => $devopsUser->id],
            ['name' => 'Monitor Server', 'hostname' => 'monitor-01.local', 'ip_address' => '10.0.6.10', 'status' => 'online', 'os' => 'CentOS 8', 'cpu_cores' => 4, 'ram_gb' => 16, 'disk_gb' => 500, 'environment' => 'production', 'description' => 'Grafana + Prometheus monitoring stack', 'created_by' => $adminUser->id],
            ['name' => 'Backup Server', 'hostname' => 'backup-01.local', 'ip_address' => '10.0.7.10', 'status' => 'maintenance', 'os' => 'Debian 12', 'cpu_cores' => 2, 'ram_gb' => 4, 'disk_gb' => 5000, 'environment' => 'production', 'description' => 'Nightly backup storage server', 'created_by' => $adminUser->id],
        ];

        foreach ($servers as $data) {
            Server::firstOrCreate(['hostname' => $data['hostname']], $data);
        }

        // ── Server Metrics (last 24 hours for each server) ──
        $this->command->info('Seeding Server Metrics...');
        $allServers = Server::all();
        foreach ($allServers as $server) {
            $baseCpu = rand(10, 40);
            $baseMem = rand(30, 60);
            $baseDisk = rand(20, 70);

            for ($h = 23; $h >= 0; $h--) {
                ServerMetric::create([
                    'server_id' => $server->id,
                    'cpu_usage' => min(100, max(0, $baseCpu + rand(-15, 25))),
                    'memory_usage' => min(100, max(0, $baseMem + rand(-10, 15))),
                    'disk_usage' => min(100, max(0, $baseDisk + rand(-2, 3))),
                    'network_in' => rand(100, 5000),
                    'network_out' => rand(50, 3000),
                    'load_average' => rand(5, 40) / 10,
                    'process_count' => rand(50, 300),
                    'recorded_at' => Carbon::now()->subHours($h),
                ]);
            }
        }

        // ── Deployments ──
        $this->command->info('Seeding Deployments and Pipeline Steps...');
        $projects = ['devops-dashboard', 'api-gateway', 'user-service', 'payment-service', 'frontend-app'];
        $branches = ['main', 'develop', 'feature/auth', 'hotfix/security', 'release/v2.1'];
        $statuses = ['success', 'success', 'success', 'failed', 'running', 'pending'];

        for ($i = 0; $i < 15; $i++) {
            $status = $statuses[array_rand($statuses)];
            $startedAt = Carbon::now()->subHours(rand(1, 168));
            $finishedAt = in_array($status, ['success', 'failed'])
                ? $startedAt->copy()->addMinutes(rand(1, 30))
                : null;

            $deployment = Deployment::create([
                'server_id' => $allServers->random()->id,
                'user_id' => collect([$adminUser, $devopsUser, $devUser])->random()->id,
                'project_name' => $projects[array_rand($projects)],
                'branch' => $branches[array_rand($branches)],
                'commit_hash' => substr(md5(uniqid()), 0, 40),
                'version' => 'v' . rand(1, 3) . '.' . rand(0, 9) . '.' . rand(0, 20),
                'status' => $status,
                'description' => 'Automated deployment #' . ($i + 1),
                'started_at' => $startedAt,
                'finished_at' => $finishedAt,
            ]);

            // Pipeline steps
            $steps = ['Checkout', 'Install Dependencies', 'Run Tests', 'Build', 'Deploy', 'Health Check'];
            foreach ($steps as $idx => $stepName) {
                $stepStatus = 'success';
                if ($status === 'failed' && $idx === rand(2, 4)) {
                    $stepStatus = 'failed';
                } elseif ($status === 'running' && $idx >= 3) {
                    $stepStatus = $idx === 3 ? 'running' : 'pending';
                } elseif ($status === 'pending') {
                    $stepStatus = 'pending';
                }

                DeploymentStep::create([
                    'deployment_id' => $deployment->id,
                    'name' => $stepName,
                    'status' => $stepStatus,
                    'output' => $stepStatus === 'success' ? "$stepName completed successfully." : ($stepStatus === 'failed' ? "Error: $stepName failed with exit code 1." : null),
                    'order' => $idx + 1,
                    'started_at' => in_array($stepStatus, ['success', 'failed', 'running']) ? $startedAt->copy()->addMinutes($idx) : null,
                    'finished_at' => $stepStatus === 'success' ? $startedAt->copy()->addMinutes($idx + 1) : null,
                ]);
            }
        }

        // ── System Logs ──
        $this->command->info('Seeding System Logs...');
        $levels = ['info', 'info', 'info', 'warning', 'error', 'debug', 'critical'];
        $sources = ['nginx', 'mysql', 'php-fpm', 'redis', 'systemd', 'cron', 'docker', 'application'];
        $messages = [
            'info' => ['Request processed successfully', 'Service started', 'Configuration reloaded', 'Cache cleared successfully', 'Backup completed'],
            'warning' => ['High memory usage detected', 'Slow query detected (>2s)', 'Rate limit approaching threshold', 'SSL certificate expires in 30 days'],
            'error' => ['Connection refused to upstream', 'Out of memory error', 'Permission denied on /var/log', 'Database query timeout after 30s'],
            'critical' => ['Disk space critically low (<5%)', 'Service crash detected', 'Database replication lag >60s'],
            'debug' => ['Query executed in 0.45ms', 'Cache hit ratio: 94.2%', 'Worker process spawned PID 12345'],
        ];

        for ($i = 0; $i < 100; $i++) {
            $level = $levels[array_rand($levels)];
            $msgList = $messages[$level] ?? $messages['info'];
            SystemLog::create([
                'server_id' => $allServers->random()->id,
                'level' => $level,
                'source' => $sources[array_rand($sources)],
                'message' => $msgList[array_rand($msgList)],
                'context' => rand(0, 1) ? ['pid' => rand(1000, 9999), 'memory' => rand(50, 500) . 'MB'] : null,
                'logged_at' => Carbon::now()->subMinutes(rand(1, 1440)),
            ]);
        }

        // ── Alerts ──
        $this->command->info('Seeding System Alerts...');
        $alertTypes = ['cpu_high', 'memory_high', 'disk_full', 'service_down', 'network_error', 'ssl_expiry'];
        $alertTitles = [
            'cpu_high' => 'High CPU Usage',
            'memory_high' => 'High Memory Usage',
            'disk_full' => 'Disk Space Critical',
            'service_down' => 'Service Down',
            'network_error' => 'Network Connectivity Issue',
            'ssl_expiry' => 'SSL Certificate Expiring Soon',
        ];
        $alertSeverities = ['critical', 'high', 'medium', 'low'];
        $alertStatuses = ['active', 'active', 'acknowledged', 'resolved'];

        for ($i = 0; $i < 12; $i++) {
            $type = $alertTypes[array_rand($alertTypes)];
            $status = $alertStatuses[array_rand($alertStatuses)];

            Alert::create([
                'server_id' => $allServers->random()->id,
                'type' => $type,
                'severity' => $alertSeverities[array_rand($alertSeverities)],
                'title' => $alertTitles[$type],
                'message' => "Alert triggered: {$alertTitles[$type]} on server. Immediate attention required.",
                'status' => $status,
                'metric_value' => rand(75, 99),
                'threshold_value' => rand(70, 90),
                'acknowledged_by' => $status === 'acknowledged' ? $devopsUser->id : null,
                'acknowledged_at' => $status === 'acknowledged' ? Carbon::now()->subHours(rand(1, 12)) : null,
                'resolved_at' => $status === 'resolved' ? Carbon::now()->subHours(rand(1, 6)) : null,
            ]);
        }

        // ── Notifications ──
        $this->command->info('Seeding User Notifications...');
        $notifTypes = ['alert', 'warning', 'success', 'info'];
        $notifData = [
            ['type' => 'alert', 'title' => 'Server web-01 CPU Critical', 'body' => 'CPU usage exceeded 95% threshold on web-01.prod.local'],
            ['type' => 'success', 'title' => 'Deployment Successful', 'body' => 'frontend-app v2.1.0 deployed to production successfully'],
            ['type' => 'warning', 'title' => 'SSL Certificate Expiring', 'body' => 'SSL certificate for api.example.com expires in 15 days'],
            ['type' => 'info', 'title' => 'Scheduled Maintenance', 'body' => 'Database maintenance window: Sunday 02:00-04:00 UTC'],
            ['type' => 'alert', 'title' => 'Disk Space Warning', 'body' => 'Disk usage on db-01 reached 85%'],
            ['type' => 'success', 'title' => 'Backup Completed', 'body' => 'Weekly backup for all production databases completed'],
            ['type' => 'warning', 'title' => 'High Memory Usage', 'body' => 'Redis cache server memory usage at 78%'],
            ['type' => 'info', 'title' => 'New User Registered', 'body' => 'A new developer account has been created'],
        ];

        foreach ([$adminUser, $devopsUser, $devUser] as $user) {
            foreach ($notifData as $idx => $notif) {
                UserNotification::create([
                    'user_id' => $user->id,
                    'type' => $notif['type'],
                    'title' => $notif['title'],
                    'body' => $notif['body'],
                    'icon' => match($notif['type']) {
                        'alert' => 'fas fa-exclamation-triangle',
                        'warning' => 'fas fa-exclamation-circle',
                        'success' => 'fas fa-check-circle',
                        'info' => 'fas fa-info-circle',
                        default => 'fas fa-bell',
                    },
                    'read_at' => $idx > 4 ? Carbon::now()->subHours(rand(1, 48)) : null,
                    'created_at' => Carbon::now()->subHours(rand(1, 72)),
                ]);
            }
        }

        $this->command->info('Database Seeding Completed Successfully!');
    }
}
