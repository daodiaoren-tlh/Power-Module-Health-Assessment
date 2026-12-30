<?php
header('Content-Type: application/json');

// 模拟数据 - 实际项目中应该从数据库或预测模块获取
$data = [
    'time_labels' => array_map(function($i) {
        return date('H:i', time() - (24-$i)*3600);
    }, range(0, 24)),
    
    'predicted_life' => array_map(function($i) {
        return rand(800, 1200) - $i*20;
    }, range(0, 24)),
    
    'voltage' => array_map(function() {
        return rand(350, 380)/10;
    }, range(0, 24)),
    
    'current' => array_map(function() {
        return rand(80, 120)/10;
    }, range(0, 24)),
    
    'temperature' => array_map(function() {
        return rand(60, 90);
    }, range(0, 24)),
    
    'health_score' => rand(70, 95)
];

echo json_encode($data);