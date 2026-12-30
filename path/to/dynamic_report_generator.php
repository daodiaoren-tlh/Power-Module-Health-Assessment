<?php

interface TemplateEngineInterface {
    public function render(string \$template, array \$data): string;
}

interface ChartLibraryInterface {
    public function generateLineChart(array \$data, array \$options = []): string;
    public function generateBarChart(array \$data, array \$options = []): string;
    public function generatePieChart(array \$data, array \$options = []): string;
}

class ReportGenerator {
    private \$templateEngine;
    private \$chartLibrary;
    private \$reportTemplates = [];
    
    public function __construct(
        TemplateEngineInterface \$templateEngine, 
        ChartLibraryInterface \$chartLibrary
    ) {
        \$this->templateEngine = \$templateEngine;
        \$this->chartLibrary = \$chartLibrary;
    }
    
    public function addTemplate(string $name, string $templatePath): void {
        if (!file_exists($templatePath)) {
            throw new InvalidArgumentException("Template file not found: " . $templatePath);
        }
        $this->reportTemplates[$name] = $templatePath;
    }
    
    public function generate(
        array \$analysisResults, 
        string \$templateName,
        array \$chartOptions = []
    ): string {
        if (!isset(\$this->reportTemplates[\$templateName])) {
            throw new InvalidArgumentException("Unknown template: " . \$templateName);
        }
        
        \$preparedData = \$this->prepareData(\$analysisResults);
        \$charts = \$this->generateCharts(\$preparedData, \$chartOptions);
        
        return \$this->templateEngine->render(
            \$this->reportTemplates[\$templateName],
            [
                'data' => \$preparedData,
                'charts' => \$charts,
                'generated_at' => date('Y-m-d H:i:s')
            ]
        );
    }
    
    private function prepareData(array $analysisResults): array {
        $prepared = [];
        
        foreach ($analysisResults as $analyzerName => $result) {
            $prepared[$analyzerName] = [
                'summary' => $this->extractSummary($result),
                'details' => $result
            ];
        }
        
        return $prepared;
    }
    
    private function extractSummary($result): array {
        if (isset($result['average_efficiency'])) {
            return [
                'title' => 'Efficiency Summary',
                'value' => round($result['average_efficiency'], 2),
                'unit' => '%'
            ];
        }
        
        if (isset($result['voltage'])) {
            return [
                'title' => 'Performance Summary',
                'values' => [
                    'Voltage' => round($result['voltage']['mean'], 2) . 'V',
                    'Current' => round($result['current']['mean'], 2) . 'A',
                    'Temperature' => round($result['temperature']['mean'], 2) . '°C'
                ]
            ];
        }
        
        if (isset($result['stability_score'])) {
            return [
                'title' => 'Stability Score',
                'value' => round($result['stability_score'], 1),
                'max' => 100,
                'unit' => 'points'
            ];
        }
        
        return ['title' => 'Analysis Data', 'details' => $result];
    }
    
    private function generateCharts(array $preparedData, array $options): array {
        $charts = [];
        
        // Generate performance trend chart
        if (isset($preparedData['performance_analysis'])) {
            $perfData = $preparedData['performance_analysis']['details'];
            $charts['performance_trend'] = $this->chartLibrary->generateLineChart([
                'labels' => array_keys($perfData['voltage']['details']),
                'datasets' => [
                    [
                        'label' => 'Voltage',
                        'data' => $perfData['voltage']['details'],
                        'borderColor' => $options['colors']['voltage'] ?? '#FF6384'
                    ],
                    [
                        'label' => 'Current',
                        'data' => $perfData['current']['details'],
                        'borderColor' => $options['colors']['current'] ?? '#36A2EB'
                    ],
                    [
                        'label' => 'Temperature',
                        'data' => $perfData['temperature']['details'],
                        'borderColor' => $options['colors']['temperature'] ?? '#FFCE56'
                    ]
                ]
            ], [
                'title' => 'Performance Trends',
                'responsive' => true,
                'aspectRatio' => 2.5
            ]);
        }
        
        // Generate efficiency distribution chart
        if (isset($preparedData['efficiency_analysis'])) {
            $effData = $preparedData['efficiency_analysis']['details']['details'];
            $efficiencies = array_column($effData, 'efficiency');
            
            $charts['efficiency_distribution'] = $this->chartLibrary->generateBarChart([
                'labels' => array_map(function($i) { 
                    return ($i * 5) . '-' . (($i + 1) * 5) . '%'; 
                }, range(0, 19)),
                'datasets' => [[
                    'label' => 'Efficiency Distribution',
                    'data' => $this->calculateHistogram($efficiencies, 0, 100, 20),
                    'backgroundColor' => array_map(function($i) {
                        return sprintf('hsl(%d, 70%%, 60%%)', $i * 18);
                    }, range(0, 19))
                ]]
            ], [
                'title' => 'Efficiency Distribution',
                'responsive' => true
            ]);
        }
        
        // Generate stability indicators pie chart
        if (isset($preparedData['stability_analysis'])) {
            $stabData = $preparedData['stability_analysis']['details'];
            
            $charts['stability_indicators'] = $this->chartLibrary->generatePieChart([
                'labels' => ['Voltage Stability', 'Current Stability', 'Status Changes'],
                'datasets' => [[
                    'data' => [
                        $stabData['voltage_stability']['average'] ?? 0,
                        $stabData['current_stability']['average'] ?? 0,
                        $stabData['status_changes'] ?? 0
                    ],
                    'backgroundColor' => ['#FF6384', '#36A2EB', '#FFCE56']
                ]]
            ], [
                'title' => 'Stability Indicators',
                'responsive' => true
            ]);
        }
        
        return $charts;
    }
    
    private function calculateHistogram(array $values, float $min, float $max, int $bins): array {
        $histogram = array_fill(0, $bins, 0);
        $binSize = ($max - $min) / $bins;
        
        foreach ($values as $value) {
            $bin = min($bins - 1, (int)(($value - $min) / $binSize));
            $histogram[$bin]++;
        }
        
        return $histogram;
    }
}

// Usage example:
/*
$twig = new TwigEngine('/path/to/templates');
$chartLib = new ChartJsLibrary();

$generator = new ReportGenerator($twig, $chartLib);
$generator->addTemplate('standard', '/path/to/templates/standard_report.html.twig');
$generator->addTemplate('detailed', '/path/to/templates/detailed_report.html.twig');

$reportHtml = $generator->generate(
    $analysisResults, 
    'standard',
    ['colors' => ['voltage' => '#FF0000', 'current' => '#00FF00', 'temperature' => '#0000FF']]
);

file_put_contents('/path/to/reports/latest.html', $reportHtml);
*/