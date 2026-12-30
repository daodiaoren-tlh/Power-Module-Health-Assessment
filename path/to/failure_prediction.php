<?php

interface PredictionModelInterface {
    public function train(array $trainingData): void;
    public function predict(array $features): array;
    public function saveModel(string $path): bool;
    public function loadModel(string $path): bool;
}

class FailurePredictor {
    private $model;
    private $featureExtractor;
    
    public function __construct(
        PredictionModelInterface $model,
        FeatureExtractorInterface $featureExtractor
    ) {
        $this->model = $model;
        $this->featureExtractor = $featureExtractor;
    }
    
    public function trainModel(array $trainingData): array {
        $features = [];
        $labels = [];
        
        foreach ($trainingData as $record) {
            $features[] = $this->featureExtractor->extract($record['data']);
            $labels[] = $record['label']; // 1 for failure, 0 for normal
        }
        
        $this->model->train(['features' => $features, 'labels' => $labels]);
        
        return [
            'samples' => count($features),
            'positive' => array_sum($labels),
            'negative' => count($labels) - array_sum($labels)
        ];
    }
    
    public function predictFailure(array $historicalData): array {
        $features = $this->featureExtractor->extract($historicalData);
        $prediction = $this->model->predict($features);
        
        return [
            'probability' => $prediction['probability'] ?? 0,
            'risk_level' => $this->determineRiskLevel($prediction['probability'] ?? 0),
            'suggested_actions' => $this->getSuggestedActions($prediction),
            'features' => $features // For debugging
        ];
    }
    
    private function determineRiskLevel(float $probability): string {
        if ($probability < 0.3) return 'low';
        if ($probability < 0.7) return 'medium';
        return 'high';
    }
    
    private function getSuggestedActions(array $prediction): array {
        $actions = [];
        
        if (($prediction['probability'] ?? 0) > 0.5) {
            $actions[] = '立即检查功率模块';
            
            if (isset($prediction['features']['temperature_stddev']) && 
                $prediction['features']['temperature_stddev'] > 5) {
                $actions[] = '清理散热系统';
            }
            
            if (isset($prediction['features']['voltage_drop']) && 
                $prediction['features']['voltage_drop'] > 0.1) {
                $actions[] = '检查电源连接';
            }
        }
        
        return $actions;
    }
    
    public function saveModel(string $path): bool {
        return $this->model->saveModel($path);
    }
    
    public function loadModel(string $path): bool {
        return $this->model->loadModel($path);
    }
}

class PowerModuleFeatureExtractor implements FeatureExtractorInterface {
    public function extract(array $data): array {
        $features = [];
        
        // Basic statistics
        $features['voltage_mean'] = $this->calculateMean($data, 'voltage');
        $features['current_mean'] = $this->calculateMean($data, 'current');
        $features['temperature_mean'] = $this->calculateMean($data, 'temperature');
        
        // Variability metrics
        $features['voltage_stddev'] = $this->calculateStdDev($data, 'voltage');
        $features['current_stddev'] = $this->calculateStdDev($data, 'current');
        $features['temperature_stddev'] = $this->calculateStdDev($data, 'temperature');
        
        // Trend features
        $features['voltage_trend'] = $this->calculateTrend($data, 'voltage');
        $features['current_trend'] = $this->calculateTrend($data, 'current');
        $features['temperature_trend'] = $this->calculateTrend($data, 'temperature');
        
        // Special features
        $features['voltage_drop'] = $this->calculateVoltageDrop($data);
        $features['overheat_duration'] = $this->calculateOverheatDuration($data);
        
        return $features;
    }
    
    private function calculateMean(array $data, string $field): float {
        $values = array_column($data, $field);
        return empty($values) ? 0 : array_sum($values) / count($values);
    }
    
    private function calculateStdDev(array $data, string $field): float {
        $values = array_column($data, $field);
        return empty($values) ? 0 : stats_standard_deviation($values);
    }
    
    private function calculateTrend(array $data, string $field): float {
        $values = array_column($data, $field);
        if (count($values) < 2) return 0;
        
        $first = $values[0];
        $last = end($values);
        return ($last - $first) / $first; // Percentage change
    }
    
    private function calculateVoltageDrop(array $data): float {
        $voltages = array_column($data, 'voltage');
        if (count($voltages) < 2) return 0;
        
        $max = max($voltages);
        $min = min($voltages);
        return ($max - $min) / $max; // Relative drop
    }
    
    private function calculateOverheatDuration(array $data): int {
        $temps = array_column($data, 'temperature');
        $overheat = array_filter($temps, function($t) { return $t > 85; });
        return count($overheat);
    }
}

// Usage example:
/*
$model = new RandomForestModel();
$featureExtractor = new PowerModuleFeatureExtractor();
$predictor = new FailurePredictor($model, $featureExtractor);

// Train model
$trainingStats = $predictor->trainModel($trainingData);
$predictor->saveModel('/path/to/model.rf');

// Make prediction
$prediction = $predictor->predictFailure($historicalData);
*/