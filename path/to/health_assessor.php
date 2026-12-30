<?php

class HealthAssessor {
    private $performanceThresholds;
    private $stabilityThresholds;
    private $efficiencyThresholds;
    private $logger;

    public function __construct(
        array $performanceThresholds,
        array $stabilityThresholds,
        array $efficiencyThresholds,
        LoggerInterface $logger
    ) {
        $this->performanceThresholds = $performanceThresholds;
        $this->stabilityThresholds = $stabilityThresholds;
        $this->efficiencyThresholds = $efficiencyThresholds;
        $this->logger = $logger;
    }

    public function assessSystemHealth(array $metrics): array {
        $healthReport = [
            'performance_score' => $this->calculatePerformanceScore($metrics['performance']),
            'stability_score' => $this->calculateStabilityScore($metrics['stability']),
            'efficiency_score' => $this->calculateEfficiencyScore($metrics['efficiency']),
            'timestamp' => date('Y-m-d H:i:s')
        ];

        $healthReport['overall_score'] = $this->calculateOverallScore($healthReport);
        $healthReport['health_status'] = $this->determineHealthStatus($healthReport['overall_score']);

        $this->logger->info('System health assessment completed', $healthReport);
        return $healthReport;
    }

    private function calculatePerformanceScore(array $metrics): float {
        $score = 0;
        foreach ($metrics as $metric => $value) {
            if ($value >= $this->performanceThresholds[$metric]['good']) {
                $score += 1.0;
            } elseif ($value >= $this->performanceThresholds[$metric]['fair']) {
                $score += 0.7;
            } else {
                $score += 0.3;
            }
        }
        return $score / count($metrics);
    }

    private function calculateStabilityScore(array $metrics): float {
        // 类似performance的计算逻辑
    }

    private function calculateEfficiencyScore(array $metrics): float {
        // 类似performance的计算逻辑
    }

    private function calculateOverallScore(array $scores): float {
        return ($scores['performance_score'] * 0.4) + 
               ($scores['stability_score'] * 0.3) + 
               ($scores['efficiency_score'] * 0.3);
    }

    private function determineHealthStatus(float $score): string {
        if ($score >= 0.8) return 'excellent';
        if ($score >= 0.6) return 'good';
        if ($score >= 0.4) return 'fair';
        return 'poor';
    }

    public function generateHealthReport(array $healthData): string {
        $report = "System Health Report\n";
        $report .= "Date: " . $healthData['timestamp'] . "\n";
        $report .= "Overall Score: " . number_format($healthData['overall_score'] * 100, 1) . "%\n";
        $report .= "Status: " . $healthData['health_status'] . "\n\n";
        $report .= "Detailed Metrics:\n";
        $report .= "- Performance: " . number_format($healthData['performance_score'] * 100, 1) . "%\n";
        $report .= "- Stability: " . number_format($healthData['stability_score'] * 100, 1) . "%\n";
        $report .= "- Efficiency: " . number_format($healthData['efficiency_score'] * 100, 1) . "%\n";
        
        return $report;
    }
}

// 使用示例
$logger = new FileLogger('system_health.log');
$thresholds = [
    'performance' => [
        'response_time' => ['good' => 1.0, 'fair' => 2.0],
        'throughput' => ['good' => 1000, 'fair' => 500]
    ],
    'stability' => [
        'error_rate' => ['good' => 0.01, 'fair' => 0.05],
        'uptime' => ['good' => 0.99, 'fair' => 0.95]
    ],
    'efficiency' => [
        'cpu_usage' => ['good' => 0.7, 'fair' => 0.9],
        'memory_usage' => ['good' => 0.6, 'fair' => 0.8]
    ]
];

$assessor = new HealthAssessor(
    $thresholds['performance'],
    $thresholds['stability'],
    $thresholds['efficiency'],
    $logger
);

$metrics = [
    'performance' => [
        'response_time' => 1.2,
        'throughput' => 950
    ],
    'stability' => [
        'error_rate' => 0.03,
        'uptime' => 0.98
    ],
    'efficiency' => [
        'cpu_usage' => 0.65,
        'memory_usage' => 0.7
    ]
];

$healthReport = $assessor->assessSystemHealth($metrics);
echo $assessor->generateHealthReport($healthReport);