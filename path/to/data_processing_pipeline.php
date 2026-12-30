<?php

interface FilterInterface {
    public function apply(array \$data): array;
    public function getName(): string;
}

class OutlierFilter implements FilterInterface {
    private $threshold;
    
    public function __construct(float $threshold = 3.0) {
        $this->threshold = $threshold;
    }
    
    public function apply(array $data): array {
        if (empty($data)) {
            return $data;
        }
        
        // Calculate mean and standard deviation
        $values = array_column($data, 'value');
        $mean = array_sum($values) / count($values);
        $stddev = stats_standard_deviation($values);
        
        return array_filter($data, function($item) use ($mean, $stddev) {
            $zScore = ($item['value'] - $mean) / $stddev;
            return abs($zScore) <= $this->threshold;
        });
    }
    
    public function getName(): string {
        return 'outlier_removal';
    }
}

class MissingValueFilter implements FilterInterface {
    private $strategy;
    
    public function __construct(string $strategy = 'drop') {
        $this->strategy = $strategy;
    }
    
    public function apply(array $data): array {
        return array_map(function($item) {
            foreach ($item as $key => $value) {
                if ($value === null || $value === '') {
                    if ($this->strategy === 'drop') {
                        unset($item[$key]);
                    } elseif ($this->strategy === 'mean') {
                        $item[$key] = $this->calculateColumnMean($data, $key);
                    } elseif ($this->strategy === 'median') {
                        $item[$key] = $this->calculateColumnMedian($data, $key);
                    }
                }
            }
            return $item;
        }, $data);
    }
    
    private function calculateColumnMean(array $data, string $column): float {
        $values = array_column($data, $column);
        $values = array_filter($values, function($v) { return $v !== null && $v !== ''; });
        return empty($values) ? 0 : array_sum($values) / count($values);
    }
    
    private function calculateColumnMedian(array $data, string $column): float {
        $values = array_column($data, $column);
        $values = array_filter($values, function($v) { return $v !== null && $v !== ''; });
        sort($values);
        $count = count($values);
        
        if ($count === 0) return 0;
        
        $mid = floor(($count - 1) / 2);
        return ($values[$mid] + $values[$mid + ($count % 2 === 0 ? 1 : 0)]) / 2;
    }
    
    public function getName(): string {
        return 'missing_value_' . $this->strategy;
    }
}

class NormalizationFilter implements FilterInterface {
    private $method;
    
    public function __construct(string $method = 'minmax') {
        $this->method = $method;
    }
    
    public function apply(array $data): array {
        if (empty($data)) {
            return $data;
        }
        
        $numericColumns = $this->getNumericColumns($data);
        
        foreach ($numericColumns as $column) {
            $values = array_column($data, $column);
            
            if ($this->method === 'minmax') {
                $min = min($values);
                $max = max($values);
                $range = $max - $min;
                
                if ($range > 0) {
                    foreach ($data as &$item) {
                        $item[$column] = ($item[$column] - $min) / $range;
                    }
                }
            } elseif ($this->method === 'zscore') {
                $mean = array_sum($values) / count($values);
                $stddev = stats_standard_deviation($values);
                
                if ($stddev > 0) {
                    foreach ($data as &$item) {
                        $item[$column] = ($item[$column] - $mean) / $stddev;
                    }
                }
            }
        }
        
        return $data;
    }
    
    private function getNumericColumns(array $data): array {
        if (empty($data)) return [];
        
        $firstItem = reset($data);
        return array_filter(array_keys($firstItem), function($key) use ($firstItem) {
            return is_numeric($firstItem[$key]);
        });
    }
    
    public function getName(): string {
        return 'normalization_' . $this->method;
    }
}

class DataPipeline {
    private \$filters = [];
    private \$logger;
    
    public function __construct(?LoggerInterface \$logger = null) {
        \$this->logger = \$logger;
    }
    
    public function addFilter(FilterInterface \$filter): void {
        \$this->filters[] = \$filter;
    }
    
    public function process(array \$data): array {
        \$processedData = \$data;
        
        foreach (\$this->filters as \$filter) {
            try {
                \$startTime = microtime(true);
                \$processedData = \$filter->apply(\$processedData);
                \$duration = microtime(true) - \$startTime;
                
                if (\$this->logger) {
                    \$this->logger->info("Applied filter: " . \$filter->getName() . ", took " . round(\$duration, 4) . " seconds");
                }
            } catch (Exception \$e) {
                if (\$this->logger) {
                    \$this->logger->error("Filter " . \$filter->getName() . " failed: " . \$e->getMessage());
                }
                continue;
            }
        }
        
        return \$processedData;
    }
    
    public function getAppliedFilters(): array {
        return array_map(function(\$filter) {
            return \$filter->getName();
        }, \$this->filters);
    }
}

// Usage example:
/*
$pipeline = new DataPipeline(new FileLogger('processing.log'));
$pipeline->addFilter(new OutlierFilter(2.5));
$pipeline->addFilter(new MissingValueFilter('median'));
$pipeline->addFilter(new NormalizationFilter('minmax'));

$cleanData = $pipeline->process($rawData);
*/