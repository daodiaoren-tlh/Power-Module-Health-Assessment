<?php
header('Content-Type: application/json');

// 模拟健康度数据
$data = [
    'overall_score' => rand(70, 95),
    'dimensions' => [
        ['name' => '性能', 'score' => rand(65, 90)],
        ['name' => '稳定性', 'score' => rand(70, 95)],
        ['name' => '效率', 'score' => rand(60, 85)],
        ['name' => '温度', 'score' => rand(75, 90)],
        ['name' => '电压', 'score' => rand(80, 95)]
    ],
    'history' => array_map(function($i) {
        return [
            'time' => date('H:i', time() - (7 - $i) * 3600),
            'score' => rand(70, 95)
        ];
    }, range(0, 6))
];
$data['comparison'] = [
    'current' => $data['overall_score'],
    'average' => array_sum(array_column($data['history'], 'score')) / count($data['history']),
    'max' => max(array_column($data['history'], 'score')),
    'min' => min(array_column($data['history'], 'score'))
];
echo json_encode($data);
?>