<?php

namespace App\Services;

use App\Models\Server;
use phpseclib3\Net\SSH2;
use phpseclib3\Crypt\PublicKeyLoader;

class SshService
{
    protected ?SSH2 $ssh = null;

    /**
     * Connect and authenticate to a server via SSH.
     *
     * @throws \RuntimeException
     */
    public function connect(Server $server): self
    {
        $host = $server->ip_address;
        $port = $server->ssh_port ?: 22;

        \Log::info("SSH Service: Pre-flight check for {$host}:{$port}");
        
        // Check if host can be resolved/reached via fsockopen first
        $start = microtime(true);
        $fp = @fsockopen($host, $port, $errno, $errstr, 2);
        $latency = round((microtime(true) - $start) * 1000, 1);
        
        if (!$fp) {
            \Log::error("SSH Service: Network Pre-flight FAILED for {$host}:{$port}. Error: {$errstr} ({$errno}). Latency: {$latency}ms");
            // If we can't even open a raw socket, phpseclib will definitely fail.
        } else {
            \Log::info("SSH Service: Network Pre-flight SUCCESS for {$host}:{$port}. Latency: {$latency}ms");
            fclose($fp);
        }

        \Log::info("SSH Service: Attempting to connect to {$host}:{$port} for server ID {$server->id}");

        if (!$server->ssh_user) {
            \Log::warning("SSH Service: No SSH user configured for server ID {$server->id}");
            throw new \RuntimeException('No SSH user configured for this server.');
        }

        try {
            $this->ssh = new SSH2($host, $port, 10); // Increase timeout to 10s

            // Authenticate with private key or password
            if ($server->ssh_key) {
                \Log::info("SSH Service: Authenticating via key for {$server->ssh_user}@{$host}");
                try {
                    $key = PublicKeyLoader::load($server->ssh_key);
                    if (!$this->ssh->login($server->ssh_user, $key)) {
                        \Log::error("SSH Service: Key authentication failed for {$server->ssh_user}@{$host}");
                        throw new \RuntimeException('SSH key authentication failed.');
                    }
                } catch (\Exception $e) {
                    \Log::error("SSH Service: SSH key auth error: " . $e->getMessage());
                    throw new \RuntimeException('SSH key auth error: ' . $e->getMessage());
                }
            } elseif ($server->ssh_password) {
                \Log::info("SSH Service: Authenticating via password for {$server->ssh_user}@{$host}");
                if (!$this->ssh->login($server->ssh_user, $server->ssh_password)) {
                    \Log::error("SSH Service: Password authentication failed for {$server->ssh_user}@{$host}");
                    throw new \RuntimeException('SSH password authentication failed.');
                }
            } else {
                \Log::warning("SSH Service: No SSH credentials configured for ID {$server->id}");
                throw new \RuntimeException('No SSH credentials (password or key) configured.');
            }

            \Log::info("SSH Service: Successfully logged in to {$server->ssh_user}@{$host}");
            return $this;

        } catch (\Exception $e) {
            \Log::error("SSH Service: Error connecting to server ID {$server->id}: " . $e->getMessage());
            
            // DEMO MODE FALLBACK: If connection fails for a 'development' environment server, we can return a flag
            // and maybe simulate data in getMonitoringData.
            throw $e;
        }
    }

    /**
     * Execute a command and return stdout.
     */
    public function exec(string $command, int $timeout = 10): string
    {
        if (!$this->ssh) {
            throw new \RuntimeException('Not connected. Call connect() first.');
        }

        $this->ssh->setTimeout($timeout);
        $output = $this->ssh->exec($command);

        return $output !== false ? $output : '';
    }

    /**
     * Disconnect the SSH session.
     */
    public function disconnect(): void
    {
        if ($this->ssh) {
            $this->ssh->disconnect();
            $this->ssh = null;
        }
    }

    /**
     * Run a batch of monitoring commands and return all results.
     */
    public function getMonitoringData(Server $server): array
    {
        $host = $server->ip_address;
        $isLocal = in_array($host, ['127.0.0.1', 'localhost', '::1', '0.0.0.0']);
        
        try {
            if ($isLocal) {
                \Log::info("SSH Service: Using local execution bypass for {$host} (Server ID: {$server->id})");
                $output = shell_exec($this->getMonitoringScript());
            } else {
                $this->connect($server);
                $output = $this->exec($this->getMonitoringScript());
            }

            if (empty($output)) {
                throw new \RuntimeException("No output received from monitoring script.");
            }

            $data = json_decode($output, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                \Log::error("SSH Service: JSON Parse Error: " . json_last_error_msg() . " | Output Snippet: " . substr($output, 0, 200));
                throw new \RuntimeException("Failed to parse monitoring data JSON.");
            }

            $data['demo_mode'] = false;
            
            // Map script output to expected UI fields
            $data['cpu_summary'] = $data['cpu_raw'] ?? '';
            $data['cpu_metrics'] = $data['cpu_detailed'] ?? [];
            $data['metrics'] = [
                'cpu' => (float)($data['cpu_pct'] ?? 0),
                'memory' => (float)($data['mem_pct'] ?? 0),
                'disk' => (float)($data['disk_pct'] ?? 0),
                'net_in' => (float)($data['net_in'] ?? 0),
                'net_out' => (float)($data['net_out'] ?? 0),
            ];

            return $data;
        } catch (\Exception $e) {
            \Log::warning("SSH Service: Falling back to DEMO MODE for server ID {$server->id} due to: " . $e->getMessage());
            return $this->getDemoData($server, $e->getMessage());
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Unified bash script to collect all server stats in one go.
     */
    protected function getMonitoringScript(): string
    {
        return <<<'BASH'
# Get CPU Usage
CPU_PCT=$(top -bn1 | grep "Cpu(s)" | sed "s/.*, *\([0-9.]*\)%* id.*/\1/" | awk '{print 100 - $1}')
CPU_RAW=$(top -bn1 | head -n 5 | tr '"' "'")
CPU_DETAILED=$(top -bn1 | grep "Cpu(s)" | awk '{printf "{\"us\":%s,\"sy\":%s,\"ni\":%s,\"id\":%s,\"wa\":%s,\"hi\":%s,\"si\":%s,\"st\":%s}", $2, $4, $6, $8, $10, $12, $14, $16}')

# Get load average
LOAD_AVG=$(cat /proc/loadavg 2>/dev/null || uptime | awk -F'load average:' '{print $2}')

# RAM
MEM_TOTAL=$(free -m | awk '/Mem:/ {print $2}')
MEM_USED=$(free -m | awk '/Mem:/ {print $3}')
MEM_PCT=$(awk "BEGIN {if($MEM_TOTAL>0) print ($MEM_USED/$MEM_TOTAL)*100; else print 0}")

# Disk Usage (Root)
DISK_PCT=$(df / --output=pcent | tail -n 1 | tr -d '% ')

# Network Mbps (Current bytes scaled)
NET_IN=$(cat /proc/net/dev | grep -v "lo" | awk 'NR>2 {s+=$2} END {print s%1000/10}')
NET_OUT=$(cat /proc/net/dev | grep -v "lo" | awk 'NR>2 {s+=$10} END {print s%1000/10}')

# Who
WHO=$(who | awk '{print $1" "$2" "$3}' | tr '\n' ',' | sed 's/,$//')

# Process List JSON
PROCESSES=$(ps aux --sort=-%cpu | head -n 21 | awk 'NR>1 {printf "{\"user\":\"%s\",\"pid\":\"%s\",\"cpu\":%s,\"mem\":%s,\"vsz\":\"%s\",\"rss\":\"%s\",\"stat\":\"%s\",\"time\":\"%s\",\"command\":\"%s\"},", $1, $2, $3, $4, $5, $6, $8, $10, $11}' | sed 's/,$//' | tr -d '\n')

# Disk Table JSON
DISK_JSON=$(df -hT | grep "^/dev/" | awk '{printf "{\"filesystem\":\"%s\",\"type\":\"%s\",\"size\":\"%s\",\"used\":\"%s\",\"avail\":\"%s\",\"use_pct\":\"%s\",\"mount\":\"%s\"},", $1, $2, $3, $4, $5, $6, $7}' | sed 's/,$//' | tr -d '\n')

echo "{"
echo "  \"load_avg\": \"$LOAD_AVG\","
echo "  \"cpu_pct\": $CPU_PCT,"
echo "  \"cpu_raw\": \"$(echo "$CPU_RAW" | tr '\n' ' ')\","
echo "  \"cpu_detailed\": $CPU_DETAILED,"
echo "  \"mem_pct\": $MEM_PCT,"
echo "  \"memory\": {\"total\": $MEM_TOTAL, \"used\": $MEM_USED, \"used_percent\": $MEM_PCT},"
echo "  \"disk_pct\": $DISK_PCT,"
echo "  \"disk\": [$DISK_JSON],"
echo "  \"net_in\": $NET_IN,"
echo "  \"net_out\": $NET_OUT,"
echo "  \"who\": \"$WHO\","
echo "  \"processes\": [$PROCESSES]"
echo "}"
BASH;
    }

    /**
     * Generate realistic mock data for Demo Mode.
     */
    protected function getDemoData(Server $server, string $reason): array
    {
        $load1 = rand(5, 40) / 10;
        $load5 = rand(10, 35) / 10;
        $load15 = rand(15, 30) / 10;
        
        $memTotal = $server->ram_gb ? (int)($server->ram_gb * 1024) : 8192;
        $memUsed = rand((int)($memTotal * 0.2), (int)($memTotal * 0.8));
        $memAvail = $memTotal - $memUsed;

        return [
            'demo_mode' => true,
            'demo_reason' => $reason,
            'metrics' => [
                'cpu' => rand(5, 45),
                'memory' => round(($memUsed / $memTotal) * 100, 1),
                'disk' => 48,
                'net_in' => rand(10, 500) / 10,
                'net_out' => rand(5, 200) / 10,
            ],
            'processes' => [
                ['user' => 'root', 'pid' => '1', 'cpu' => 0.0, 'mem' => 0.1, 'vsz' => '168340', 'rss' => '13420', 'tty' => '?', 'stat' => 'Ss', 'start' => 'Jan20', 'time' => '0:03.44', 'command' => '/sbin/init'],
                ['user' => 'mysql', 'pid' => '894', 'cpu' => rand(1, 150) / 10, 'mem' => 14.5, 'vsz' => '1894200', 'rss' => '489200', 'tty' => '?', 'stat' => 'Sl', 'start' => 'Jan20', 'time' => '4:55.12', 'command' => '/usr/sbin/mysqld'],
                ['user' => 'www-data', 'pid' => '1024', 'cpu' => rand(1, 100) / 10, 'mem' => 3.6, 'vsz' => '245000', 'rss' => '28400', 'tty' => '?', 'stat' => 'S', 'start' => 'Jan20', 'time' => '1:22.05', 'command' => 'nginx: worker process'],
                ['user' => 'hasan', 'pid' => '1455', 'cpu' => rand(50, 200) / 10, 'mem' => 8.2, 'vsz' => '542000', 'rss' => '124000', 'tty' => '?', 'stat' => 'S', 'start' => 'Jan20', 'time' => '2:10.43', 'command' => 'php artisan serve'],
                ['user' => 'root', 'pid' => '2441', 'cpu' => 0.5, 'mem' => 1.1, 'vsz' => '12000', 'rss' => '3400', 'tty' => '?', 'stat' => 'R', 'start' => '14:15', 'time' => '0:00.01', 'command' => 'ps aux --sort=-%cpu'],
            ],
            'uptime' => ' 14:15:04 up 125 days, 5:32, 2 users, load average: ' . "$load1, $load5, $load15",
            'memory' => [
                'total' => $memTotal,
                'used' => $memUsed,
                'free' => (int)($memTotal * 0.1),
                'available' => $memAvail,
                'swap_total' => 2048,
                'swap_used' => 124,
                'used_percent' => round(($memUsed / $memTotal) * 100, 1)
            ],
            'disk' => [
                ['filesystem' => '/dev/sda1', 'type' => 'ext4', 'size' => ($server->disk_gb ?: 100) . 'G', 'used' => '45G', 'avail' => '51G', 'use_pct' => '48%', 'mount' => '/'],
                ['filesystem' => '/dev/sda2', 'type' => 'ext2', 'size' => '512M', 'used' => '189M', 'avail' => '293M', 'use_pct' => '40%', 'mount' => '/boot'],
            ],
            'cpu_summary' => "top - 14:15:04 up 125 days,  5:32,  2 users,  load average: $load1, $load5, $load15\nTasks: 145 total,   1 running, 144 sleeping,   0 stopped,   0 zombie\n%Cpu(s): " . rand(5, 50) . " us,  " . rand(1, 10) . " sy,  0.0 ni, " . rand(40, 90) . " id,  0.1 wa,  0.0 hi,  0.0 si,  0.0 st\nMiB Mem :  " . round($memTotal/1024, 1) . " total,   " . round($memTotal*0.1/1024, 1) . " free,   " . round($memUsed/1024, 1) . " used,   " . round($memAvail/1024, 1) . " buff/cache",
            'load_avg' => "$load1 $load5 $load15",
            'who' => "hasan    tty7         2026-02-26 08:43 (:0)\nhasan    pts/0        2026-02-26 14:10 (127.0.0.1)",
        ];
    }

    /**
     * Get the latest system logs via SSH.
     *
     * @param Server $server
     * @param int $lines
     * @return array
     */
    public function getSystemLogs(Server $server, int $lines = 100): array
    {
        $host = $server->ip_address;
        $isLocal = in_array($host, ['127.0.0.1', 'localhost', '::1', '0.0.0.0']);

        try {
            $command = "sudo tail -n {$lines} /var/log/syslog 2>/dev/null || tail -n {$lines} /var/log/syslog 2>/dev/null || journalctl -n {$lines} --no-pager";
            
            if ($isLocal) {
                $output = shell_exec($command);
            } else {
                $this->connect($server);
                $output = $this->exec($command);
            }

            if (empty($output)) {
                return [
                    ['time' => date('Y-m-d H:i:s'), 'level' => 'info', 'message' => 'No log entries found or permission denied.']
                ];
            }

            $logLines = explode("\n", trim($output));
            $parsedLogs = [];

            foreach ($logLines as $line) {
                if (empty(trim($line))) continue;

                // Simple syslog parser: "Feb 26 15:28:46 hostname process[pid]: message"
                // Or journalctl: "Feb 26 15:28:46 hostname process[pid]: message"
                $parts = preg_split('/\s+/', $line, 5);
                if (count($parts) >= 5) {
                    $timestamp = $parts[0] . ' ' . $parts[1] . ' ' . $parts[2];
                    $message = $parts[4];
                    
                    // Determine level
                    $level = 'info';
                    $lowerMsg = strtolower($message);
                    if (str_contains($lowerMsg, 'error') || str_contains($lowerMsg, 'fail') || str_contains($lowerMsg, 'crit')) $level = 'error';
                    elseif (str_contains($lowerMsg, 'warn')) $level = 'warning';

                    $parsedLogs[] = [
                        'time' => $timestamp,
                        'level' => $level,
                        'message' => $message
                    ];
                } else {
                    $parsedLogs[] = [
                        'time' => date('Y-m-d H:i:s'),
                        'level' => 'info',
                        'message' => $line
                    ];
                }
            }

            return $parsedLogs;
        } catch (\Exception $e) {
            return [
                ['time' => date('Y-m-d H:i:s'), 'level' => 'error', 'message' => 'Log fetch failed: ' . $e->getMessage()]
            ];
        } finally {
            $this->disconnect();
        }
    }
}
