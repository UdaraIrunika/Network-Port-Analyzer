<?php
/**
 * Port Scanner Engine
 * Socket-based port scanning with service detection
 * For Authorized Security Testing Only
 */

require_once __DIR__ . '/../config/config.php';

class PortScanner {
    
    private $target;
    private $timeout;
    private $results = [];
    
    // Service signatures for banner grabbing
    private $serviceSignatures = [
        21 => ['name' => 'FTP', 'probe' => '', 'risk' => RISK_HIGH],
        22 => ['name' => 'SSH', 'probe' => '', 'risk' => RISK_MEDIUM],
        23 => ['name' => 'Telnet', 'probe' => '', 'risk' => RISK_CRITICAL],
        25 => ['name' => 'SMTP', 'probe' => '', 'risk' => RISK_MEDIUM],
        53 => ['name' => 'DNS', 'probe' => '', 'risk' => RISK_LOW],
        80 => ['name' => 'HTTP', 'probe' => "GET / HTTP/1.0\r\n\r\n", 'risk' => RISK_INFO],
        110 => ['name' => 'POP3', 'probe' => '', 'risk' => RISK_MEDIUM],
        143 => ['name' => 'IMAP', 'probe' => '', 'risk' => RISK_MEDIUM],
        443 => ['name' => 'HTTPS', 'probe' => '', 'risk' => RISK_INFO],
        445 => ['name' => 'SMB', 'probe' => '', 'risk' => RISK_CRITICAL],
        3306 => ['name' => 'MySQL', 'probe' => '', 'risk' => RISK_HIGH],
        3389 => ['name' => 'RDP', 'probe' => '', 'risk' => RISK_HIGH],
        5432 => ['name' => 'PostgreSQL', 'probe' => '', 'risk' => RISK_HIGH],
        5900 => ['name' => 'VNC', 'probe' => '', 'risk' => RISK_HIGH],
        8080 => ['name' => 'HTTP-Proxy', 'probe' => "GET / HTTP/1.0\r\n\r\n", 'risk' => RISK_INFO],
        8443 => ['name' => 'HTTPS-Alt', 'probe' => '', 'risk' => RISK_INFO],
        27017 => ['name' => 'MongoDB', 'probe' => '', 'risk' => RISK_HIGH]
    ];
    
    /**
     * Constructor
     */
    public function __construct($target, $timeout = DEFAULT_TIMEOUT) {
        $this->target = $target;
        $this->timeout = $timeout;
    }
    
    /**
     * Validate target (IP or domain)
     */
    public function validateTarget() {
        // Check for IPv4
        if (filter_var($this->target, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return ['valid' => true, 'type' => 'ipv4', 'ip' => $this->target];
        }
        
        // Check for IPv6
        if (filter_var($this->target, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return ['valid' => true, 'type' => 'ipv6', 'ip' => $this->target];
        }
        
        // Check for domain name
        if (preg_match('/^(?:[\w-]+\.)+[a-z]{2,}$/i', $this->target)) {
            $ip = gethostbyname($this->target);
            if ($ip !== $this->target) {
                $type = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? 'ipv6' : 'ipv4';
                return ['valid' => true, 'type' => 'domain', 'domain' => $this->target, 'ip' => $ip, 'resolved_type' => $type];
            }
        }
        
        return ['valid' => false, 'error' => 'Invalid target format'];
    }
    
    /**
     * Get port range based on scan mode
     */
    public function getPortRange($mode, $customRange = null) {
        switch ($mode) {
            case SCAN_MODE_QUICK:
                return COMMON_PORTS;
            
            case SCAN_MODE_STANDARD:
                // Top 100 ports
                return array_merge(
                    COMMON_PORTS,
                    [20, 69, 111, 135, 139, 161, 162, 389, 636, 993, 995, 
                     1433, 1521, 2082, 2083, 2086, 2087, 2095, 2096, 3000,
                     5000, 5001, 5432, 6379, 8000, 8008, 8081, 8888, 9000, 9090]
                );
            
            case SCAN_MODE_FULL:
                if ($customRange) {
                    return $this->parsePortRange($customRange);
                }
                return range(1, 1024); // Well-known ports
            
            default:
                return COMMON_PORTS;
        }
    }
    
    /**
     * Parse custom port range (e.g., "1-100,443,8080-8090")
     */
    private function parsePortRange($rangeString) {
        $ports = [];
        $parts = explode(',', $rangeString);
        
        foreach ($parts as $part) {
            $part = trim($part);
            
            if (strpos($part, '-') !== false) {
                list($start, $end) = explode('-', $part);
                $start = (int)$start;
                $end = (int)$end;
                
                if ($start > 0 && $end <= 65535 && $start <= $end) {
                    $ports = array_merge($ports, range($start, $end));
                }
            } else {
                $port = (int)$part;
                if ($port > 0 && $port <= 65535) {
                    $ports[] = $port;
                }
            }
        }
        
        // Limit ports per scan
        $ports = array_unique($ports);
        sort($ports);
        
        if (count($ports) > MAX_PORTS_PER_SCAN) {
            $ports = array_slice($ports, 0, MAX_PORTS_PER_SCAN);
        }
        
        return $ports;
    }
    
    /**
     * Scan a single port
     */
    public function scanPort($port) {
        $startTime = microtime(true);
        
        $result = [
            'port' => $port,
            'protocol' => 'tcp',
            'status' => 'closed',
            'service' => null,
            'version' => null,
            'banner' => null,
            'risk_level' => RISK_INFO,
            'response_time' => 0
        ];
        
        // Create socket
        $socket = @fsockopen($this->target, $port, $errno, $errstr, $this->timeout);
        
        if ($socket) {
            $result['status'] = 'open';
            $result['response_time'] = round((microtime(true) - $startTime) * 1000);
            
            // Attempt service detection
            $this->detectService($socket, $port, $result);
            
            fclose($socket);
        } else {
            // Distinguish between closed and filtered
            if ($errno == 110 || $errno == 11) { // Connection timed out
                $result['status'] = 'filtered';
            }
            $result['response_time'] = round((microtime(true) - $startTime) * 1000);
        }
        
        return $result;
    }
    
    /**
     * Detect service via banner grabbing
     */
    private function detectService($socket, $port, &$result) {
        // Set non-blocking mode temporarily
        stream_set_blocking($socket, false);
        stream_set_timeout($socket, 2);
        
        // Known service on this port?
        if (isset($this->serviceSignatures[$port])) {
            $sig = $this->serviceSignatures[$port];
            $result['service'] = $sig['name'];
            $result['risk_level'] = $sig['risk'];
            
            // Send probe if defined
            if (!empty($sig['probe'])) {
                @fwrite($socket, $sig['probe']);
            }
        }
        
        // Try to read banner
        usleep(100000); // Wait 100ms for response
        $banner = @fread($socket, 1024);
        
        if ($banner) {
            $result['banner'] = trim($banner);
            
            // Parse version from banner
            $this->parseServiceVersion($banner, $result);
        }
        
        stream_set_blocking($socket, true);
    }
    
    /**
     * Parse service version from banner
     */
    private function parseServiceVersion($banner, &$result) {
        $banner = strtolower($banner);
        
        // HTTP Server detection
        if (preg_match('/server:\s*([^\r\n]+)/i', $banner, $matches)) {
            $result['version'] = trim($matches[1]);
            $result['service'] = 'HTTP';
        }
        // FTP detection
        elseif (preg_match('/220[- ].*?(ftp|filezilla|vsftpd|proftpd)/i', $banner, $matches)) {
            $result['service'] = 'FTP';
            if (preg_match('/(\d+\.\d+\.\d+)/', $banner, $ver)) {
                $result['version'] = $ver[1];
            }
        }
        // SSH detection
        elseif (preg_match('/ssh-[\d.]+-([^\r\n]+)/i', $banner, $matches)) {
            $result['service'] = 'SSH';
            $result['version'] = trim($matches[1]);
        }
        // SMTP detection
        elseif (preg_match('/220[- ].*?(smtp|postfix|exim|sendmail)/i', $banner, $matches)) {
            $result['service'] = 'SMTP';
        }
        // MySQL detection
        elseif (preg_match('/mysql|mariadb/i', $banner)) {
            $result['service'] = 'MySQL';
            if (preg_match('/(\d+\.\d+\.\d+)/', $banner, $ver)) {
                $result['version'] = $ver[1];
            }
        }
    }
    
    /**
     * Batch scan multiple ports
     */
    public function batchScan($ports, $callback = null) {
        $results = [];
        $total = count($ports);
        $scanned = 0;
        
        foreach ($ports as $port) {
            $result = $this->scanPort($port);
            $results[] = $result;
            $scanned++;
            
            // Progress callback
            if ($callback && is_callable($callback)) {
                $callback($scanned, $total, $result);
            }
            
            // Small delay to avoid overwhelming target
            usleep(50000); // 50ms delay
        }
        
        return $results;
    }
    
    /**
     * Get scan summary
     */
    public function getScanSummary($results) {
        $summary = [
            'total' => count($results),
            'open' => 0,
            'closed' => 0,
            'filtered' => 0,
            'services' => []
        ];
        
        foreach ($results as $result) {
            $summary[$result['status']]++;
            
            if ($result['status'] === 'open' && $result['service']) {
                if (!isset($summary['services'][$result['service']])) {
                    $summary['services'][$result['service']] = 0;
                }
                $summary['services'][$result['service']]++;
            }
        }
        
        return $summary;
    }
}
