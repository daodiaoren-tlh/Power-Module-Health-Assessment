<?php

interface FeedbackStorageInterface {
    public function save(array $feedback): bool;
    public function getAll(): array;
    public function getByUser(string $userId): array;
}

class DatabaseFeedbackStorage implements FeedbackStorageInterface {
    private $dbConnection;
    private $tableName = 'module_feedbacks';

    public function __construct(PDO $dbConnection) {
        $this->dbConnection = $dbConnection;
    }

    public function save(array $feedback): bool {
        $stmt = $this->dbConnection->prepare(
            "INSERT INTO {$this->tableName} (user_id, rating, comment, timestamp) " .
            "VALUES (:user_id, :rating, :comment, NOW())"
        );
        
        return $stmt->execute([
            ':user_id' => $feedback['user_id'],
            ':rating' => $feedback['rating'],
            ':comment' => $feedback['comment']
        ]);
    }

    public function getAll(): array {
        $stmt = $this->dbConnection->query("SELECT * FROM {$this->tableName} ORDER BY timestamp DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByUser(string $userId): array {
        $stmt = $this->dbConnection->prepare(
            "SELECT * FROM {$this->tableName} WHERE user_id = :user_id ORDER BY timestamp DESC"
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

class FeedbackCollector {
    private $storage;
    private $validator;

    public function __construct(FeedbackStorageInterface $storage, FeedbackValidator $validator) {
        $this->storage = $storage;
        $this->validator = $validator;
    }

    public function collectFeedback(array $feedbackData): bool {
        if (!$this->validator->validate($feedbackData)) {
            return false;
        }
        
        return $this->storage->save([
            'user_id' => $feedbackData['user_id'],
            'rating' => $feedbackData['rating'],
            'comment' => $feedbackData['comment']
        ]);
    }

    public function getFeedbackSummary(): array {
        $allFeedback = $this->storage->getAll();
        return [
            'total' => count($allFeedback),
            'average_rating' => $this->calculateAverageRating($allFeedback),
            'latest_feedbacks' => array_slice($allFeedback, 0, 5)
        ];
    }

    private function calculateAverageRating(array $feedbacks): float {
        if (empty($feedbacks)) return 0;
        
        $total = array_reduce($feedbacks, function($carry, $item) {
            return $carry + (int)$item['rating'];
        }, 0);
        
        return $total / count($feedbacks);
    }
}

// 使用示例
$db = new PDO('mysql:host=localhost;dbname=power_module', 'username', 'password');
$storage = new DatabaseFeedbackStorage($db);
$validator = new FeedbackValidator();
$collector = new FeedbackCollector($storage, $validator);

// 收集用户反馈
$collector->collectFeedback([
    'user_id' => 'user123',
    'rating' => 4,
    'comment' => '系统预测准确度很高，但界面可以更友好'
]);

// 获取反馈摘要
$summary = $collector->getFeedbackSummary();