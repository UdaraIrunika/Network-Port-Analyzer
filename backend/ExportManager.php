<?php
/**
 * Export Manager
 * Handles PDF, JSON, and CSV exports of scan results
 */

require_once __DIR__ . '/../config/config.php';

class ExportManager {
    
    /**
     * Export to JSON
     */
    public function exportJSON($scan, $results) {
        $data = [
            'scan_info' => [
                'id' => $scan['id'],
                'target' => $scan['target'],
                'scan_mode' => $scan['scan_mode'],
                'started_at' => $scan['started_at'],
                'completed_at' => $scan['completed_at'],
                'duration' => $scan['duration'] . 's',
                'status' => $scan['scan_status']
            ],
            'summary' => [
                'total_ports' => $scan['total_ports'],
                'open' => $scan['open_ports'],
                'closed' => $scan['closed_ports'],
                'filtered' => $scan['filtered_ports']
            ],
            'results' => $results,
            'exported_at' => date('Y-m-d H:i:s'),
            'tool' => APP_NAME . ' v' . APP_VERSION
        ];
        
        $filename = $this->generateFilename($scan['id'], 'json');
        $filepath = EXPORT_DIR . $filename;
        
        if (!is_dir(EXPORT_DIR)) {
            mkdir(EXPORT_DIR, 0755, true);
        }
        
        file_put_contents($filepath, json_encode($data, JSON_PRETTY_PRINT));
        
        return $filepath;
    }
    
    /**
     * Export to CSV
     */
    public function exportCSV($scan, $results) {
        $filename = $this->generateFilename($scan['id'], 'csv');
        $filepath = EXPORT_DIR . $filename;
        
        if (!is_dir(EXPORT_DIR)) {
            mkdir(EXPORT_DIR, 0755, true);
        }
        
        $fp = fopen($filepath, 'w');
        
        // Header information
        fputcsv($fp, ['Scan Report - ' . APP_NAME]);
        fputcsv($fp, ['Target', $scan['target']]);
        fputcsv($fp, ['Scan Mode', $scan['scan_mode']]);
        fputcsv($fp, ['Started', $scan['started_at']]);
        fputcsv($fp, ['Completed', $scan['completed_at']]);
        fputcsv($fp, ['Duration', $scan['duration'] . 's']);
        fputcsv($fp, []);
        
        // Summary
        fputcsv($fp, ['Summary']);
        fputcsv($fp, ['Total Ports', $scan['total_ports']]);
        fputcsv($fp, ['Open', $scan['open_ports']]);
        fputcsv($fp, ['Closed', $scan['closed_ports']]);
        fputcsv($fp, ['Filtered', $scan['filtered_ports']]);
        fputcsv($fp, []);
        
        // Results header
        fputcsv($fp, ['Port', 'Protocol', 'Status', 'Service', 'Version', 'Risk Level', 'Response Time (ms)', 'Banner']);
        
        // Results data
        foreach ($results as $result) {
            fputcsv($fp, [
                $result['port'],
                $result['protocol'],
                $result['status'],
                $result['service'] ?? 'Unknown',
                $result['version'] ?? 'N/A',
                $result['risk_level'],
                $result['response_time'],
                substr($result['banner'] ?? '', 0, 100)
            ]);
        }
        
        fclose($fp);
        
        return $filepath;
    }
    
    /**
     * Export to PDF (Simple HTML to PDF)
     */
    public function exportPDF($scan, $results) {
        $filename = $this->generateFilename($scan['id'], 'pdf');
        $filepath = EXPORT_DIR . $filename;
        
        if (!is_dir(EXPORT_DIR)) {
            mkdir(EXPORT_DIR, 0755, true);
        }
        
        // Generate HTML content
        $html = $this->generateHTMLReport($scan, $results);
        
        // For a simple implementation, we'll use DomPDF library
        // Install via: composer require dompdf/dompdf
        // For now, we'll save as HTML and add a note
        
        // Check if DomPDF is available
        if (class_exists('Dompdf\Dompdf')) {
            require_once __DIR__ . '/../vendor/autoload.php';
            
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            
            file_put_contents($filepath, $dompdf->output());
        } else {
            // Fallback: Save as HTML
            $filepath = EXPORT_DIR . $this->generateFilename($scan['id'], 'html');
            file_put_contents($filepath, $html);
        }
        
        return $filepath;
    }
    
    /**
     * Generate HTML report
     */
    private function generateHTMLReport($scan, $results) {
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Port Scan Report - ' . htmlspecialchars($scan['target']) . '</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }
        h1 {
            color: #2c3e50;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
        }
        .info-box {
            background: #ecf0f1;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .info-box h3 {
            margin-top: 0;
            color: #2c3e50;
        }
        .info-row {
            margin: 8px 0;
        }
        .label {
            font-weight: bold;
            display: inline-block;
            width: 150px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th {
            background: #3498db;
            color: white;
            padding: 12px;
            text-align: left;
        }
        td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        tr:hover {
            background: #f5f5f5;
        }
        .risk-critical { color: #e74c3c; font-weight: bold; }
        .risk-high { color: #e67e22; font-weight: bold; }
        .risk-medium { color: #f39c12; }
        .risk-low { color: #27ae60; }
        .risk-info { color: #3498db; }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #ddd;
            text-align: center;
            color: #7f8c8d;
            font-size: 0.9em;
        }
        .status-open { 
            background: #e74c3c; 
            color: white; 
            padding: 3px 8px; 
            border-radius: 3px;
            font-size: 0.85em;
        }
        .status-filtered { 
            background: #f39c12; 
            color: white; 
            padding: 3px 8px; 
            border-radius: 3px;
            font-size: 0.85em;
        }
    </style>
</head>
<body>
    <h1>Network Port Scan Report</h1>
    
    <div class="info-box">
        <h3>Scan Information</h3>
        <div class="info-row"><span class="label">Target:</span> ' . htmlspecialchars($scan['target']) . '</div>
        <div class="info-row"><span class="label">Scan Mode:</span> ' . htmlspecialchars($scan['scan_mode']) . '</div>
        <div class="info-row"><span class="label">Started:</span> ' . htmlspecialchars($scan['started_at']) . '</div>
        <div class="info-row"><span class="label">Completed:</span> ' . htmlspecialchars($scan['completed_at']) . '</div>
        <div class="info-row"><span class="label">Duration:</span> ' . $scan['duration'] . ' seconds</div>
        <div class="info-row"><span class="label">Status:</span> ' . htmlspecialchars($scan['scan_status']) . '</div>
    </div>
    
    <div class="info-box">
        <h3>Summary</h3>
        <div class="info-row"><span class="label">Total Ports Scanned:</span> ' . $scan['total_ports'] . '</div>
        <div class="info-row"><span class="label">Open Ports:</span> <span style="color: #e74c3c; font-weight: bold;">' . $scan['open_ports'] . '</span></div>
        <div class="info-row"><span class="label">Closed Ports:</span> ' . $scan['closed_ports'] . '</div>
        <div class="info-row"><span class="label">Filtered Ports:</span> ' . $scan['filtered_ports'] . '</div>
    </div>
    
    <h2>Detailed Results</h2>
    <table>
        <thead>
            <tr>
                <th>Port</th>
                <th>Protocol</th>
                <th>Status</th>
                <th>Service</th>
                <th>Version</th>
                <th>Risk Level</th>
                <th>Response Time</th>
            </tr>
        </thead>
        <tbody>';
        
        foreach ($results as $result) {
            $riskClass = 'risk-' . strtolower(str_replace(' ', '-', $result['risk_level']));
            $statusClass = 'status-' . $result['status'];
            
            $html .= '<tr>
                <td><strong>' . $result['port'] . '</strong></td>
                <td>' . strtoupper($result['protocol']) . '</td>
                <td><span class="' . $statusClass . '">' . strtoupper($result['status']) . '</span></td>
                <td>' . htmlspecialchars($result['service'] ?? 'Unknown') . '</td>
                <td>' . htmlspecialchars($result['version'] ?? 'N/A') . '</td>
                <td><span class="' . $riskClass . '">' . $result['risk_level'] . '</span></td>
                <td>' . $result['response_time'] . ' ms</td>
            </tr>';
        }
        
        $html .= '</tbody>
    </table>
    
    <div class="footer">
        <p><strong>' . APP_NAME . ' v' . APP_VERSION . '</strong></p>
        <p>Generated on ' . date('Y-m-d H:i:s') . ' UTC</p>
        <p style="color: #e74c3c; margin-top: 10px;">
            ⚠️ For Authorized Security Testing Only<br>
            Unauthorized scanning may be illegal
        </p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Generate unique filename
     */
    private function generateFilename($scanId, $extension) {
        return 'scan_' . $scanId . '_' . date('Ymd_His') . '.' . $extension;
    }
}
