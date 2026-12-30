<?php

interface AnalyzerInterface {
    public function run(array \$data): array;
    public function getName(): string;
    public function getDescription(): string;
}

class PerformanceAnalyzer implements AnalyzerInterface {
    private $metrics = ['voltage', 'current', 'temperature'];
    
    public function run(array $data): array {
        $results = [];
        
        foreach ($this->metrics as $metric) {
            $values = array_column($data, $metric);
            
            if (!empty($values)) {
                $results[$metric] = [
                    'min' => min($values),
                    'max' => max($values),
                    'mean' => array_sum($values) / count($values),
                    'stddev' => stats_standard_deviation($values),
                    'trend' => $this->calculateTrend($values)
                ];
            }
        }
        
        return $results;
    }
    
    private function calculateTrend(array $values): string {
        if (count($values) < 2) return 'stable';
        
        $first = $values[0];
        $last = end($values);
        $threshold = 0.05 * $first;
        
        if ($last > $first + $threshold) return 'increasing';
        if ($last < $first - $threshold) return 'decreasing';
        return 'stable';
    }
    
    public function getName(): string {
        return 'performance_analysis';
    }
    
    public function getDescription(): string {
        return 'Analyzes basic performance metrics (voltage, current, temperature)';
    }
}

class EfficiencyAnalyzer implements AnalyzerInterface {
    public function run(array $data): array {
        $results = [];
        
        foreach ($data as $record) {
            if (isset($record['voltage']) && isset($record['current'])) {
                $power = $record['voltage'] * $record['current'];
                $efficiency = $this->calculateEfficiency($power, $record['temperature'] ?? 0);
                $results[] = [
                    'timestamp' => $record['timestamp'],
                    'power' => $power,
                    'efficiency' => $efficiency
                ];
            }
        }
        
        return [
            'average_efficiency' => empty($results) ? 0 : 
                array_sum(array_column($results, 'efficiency')) / count($results),
            'details' => $results
        ];
    }
    
    private function calculateEfficiency(float $power, float $temp): float {
        // Simplified efficiency calculation
        $baseEfficiency = 0.95;
        $tempFactor = max(0, 1 - ($temp - 25) * 0.005);
        return $baseEfficiency * $tempFactor * (1 - exp(-$power / 1000));
    }
    
    public function getName(): string {
        return 'efficiency_analysis';
    }
    
    public function getDescription(): string {
        return 'Calculates power module efficiency based on voltage, current and temperature';
    }
}

class StabilityAnalyzer implements AnalyzerInterface {
    private $windowSize;
    
    public function __construct(int $windowSize = 10) {
        $this->windowSize = $windowSize;
    }
    
    public function run(array $data): array {
        $results = [];
        
        // Calculate rolling standard deviation for key metrics
        foreach (['voltage', 'current', 'temperature'] as $metric) {
            $values = array_column($data, $metric);
            if (count($values) >= $this->windowSize) {
                $results[$metric . '_stability'] = $this->rollingStdDev($values);
            }
        }
        
        // Calculate status changes
        if (!empty($data)) {
            $statusChanges = $this->countStatusChanges(array_column($data, 'status'));
            $results['status_changes'] = $statusChanges;
            $results['stability_score'] = $this->calculateStabilityScore($results);
        }
        
        return $results;
    }
    
    private function rollingStdDev(array $values): array {
        $stddevs = [];
        for ($i = 0; $i <= count($values) - $this->windowSize; $i++) {
            $window = array_slice($values, $i, $this->windowSize);
            $stddevs[] = stats_standard_deviation($window);
        }
        return [
            'average' => empty($stddevs) ? 0 : array_sum($stddevs) / count($stddevs),
            'max' => empty($stddevs) ? 0 : max($stddevs),
            'details' => $stddevs
        ];
    }
    
    private function countStatusChanges(array $statuses): int {
        if (count($statuses) < 2) return 0;
        
        $changes = 0;
        $prevStatus = $statuses[0];
        
        foreach ($statuses as $status) {
            if ($status !== $prevStatus) {
                $changes++;
                $prevStatus = $status;
            }
        }
        
        return $changes;
    }
    
    private function calculateStabilityScore(array $metrics): float {
        $score = 100;
        
        // Penalize for high voltage variation
        if (isset($metrics['voltage_stability'])) {
            $score -= min(50, $metrics['voltage_stability']['average'] * 10);
        }
        
        // Penalize for status changes
        if (isset($metrics['status_changes'])) {
            $score -= min(30, $metrics['status_changes'] * 3);
        }
        
        return max(0, $score);
    }
    
    public function getName(): string {
        return 'stability_analysis';
    }
    
    public function getDescription(): string {
        return 'Evaluates power module stability based on metric variations and status changes';
    }
}

class CompositeAnalyzer {
    private \$analyzers = [];
    private \$logger;
    
    public function __construct(?LoggerInterface \$logger = null) {
        \$this->logger = \$logger;
    }
    
    public function addAnalyzer(AnalyzerInterface \$analyzer): void {
        \$this->analyzers[] = \$analyzer;
    }
    
    public function analyze(array \$data): array {
        \$results = [];
        
        foreach (\$this->analyzers as \$analyzer) {
            try {
                \$startTime = microtime(true);
                \$analysisResult = \$analyzer->run(\$data);
                \$duration = microtime(true) - \$startTime;
                
                \$results[\$analyzer->getName()] = \$analysisResult;
                
                if (\$this->logger) {
                    \$this->logger->info(sprintf(
                        "Analyzer %s completed in %.4f seconds",
                        \$analyzer->getName(),
                        \$duration
                    ));
                }
            } catch (Exception \$e) {
                if (\$this->logger) {
                    \$this->logger->error("Analyzer " . \$analyzer->getName() . " failed: " . \$e->getMessage());
                }
                continue;
            }
        }
        
        return [
            'analyses' => \$results,
            'overall_score' => \$this->calculateOverallScore(\$results)
        ];
    }
    
    private function calculateOverallScore(array \$results): float {
        // Implementation of overall scoring logic
        return 85.0; // Placeholder
    }
}

// Usage example:
/*
$composite = new CompositeAnalyzer(new FileLogger('analysis.log'));
$composite->addAnalyzer(new PerformanceAnalyzer());
$composite->addAnalyzer(new EfficiencyAnalyzer());
$composite->addAnalyzer(new StabilityAnalyzer(15));

$analysisResults = $composite->analyze($cleanData);
*/