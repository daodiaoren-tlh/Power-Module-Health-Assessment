<?php

interface DataSourceInterface {
    public function fetchData(): array;
    public function getSourceType(): string;
}

class DatabaseSource implements DataSourceInterface {
    private $connection;
    private $query;
    
    public function __construct(PDO $connection, string $query) {
        $this->connection = $connection;
        $this->query = $query;
    }
    
    public function fetchData(): array {
        try {
            $stmt = $this->connection->prepare($this->query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new DataCollectionException("Database fetch failed: " . $e->getMessage());
        }
    }
    
    public function getSourceType(): string {
        return 'database';
    }
}

class APISource implements DataSourceInterface {
    private $client;
    private $endpoint;
    
    public function __construct(GuzzleHttp\Client $client, string $endpoint) {
        $this->client = $client;
        $this->endpoint = $endpoint;
    }
    
    public function fetchData(): array {
        try {
            $response = $this->client->get($this->endpoint);
            return json_decode($response->getBody(), true);
        } catch (Exception $e) {
            throw new DataCollectionException("API fetch failed: " . $e->getMessage());
        }
    }
    
    public function getSourceType(): string {
        return 'api';
    }
}

class FileSource implements DataSourceInterface {
    private $filePath;
    
    public function __construct(string $filePath) {
        $this->filePath = $filePath;
    }
    
    public function fetchData(): array {
        if (!file_exists($this->filePath)) {
            throw new DataCollectionException("File not found: " . $this->filePath);
        }
        
        $content = file_get_contents($this->filePath);
        return json_decode($content, true) ?? [];
    }
    
    public function getSourceType(): string {
        return 'file';
    }
}

class DataCollectionException extends \RuntimeException {}

class DataCollector {
    private $sources = [];
    private $cache;
    private $lastFetchTime;
    
    public function __construct(?CacheInterface $cache = null) {
        $this->cache = $cache;
    }
    
    public function addDataSource(DataSourceInterface $source): void {
        $this->sources[] = $source;
    }
    
    public function collectAll(bool $useCache = true): array {
        $cacheKey = 'power_module_data_' . md5(serialize($this->sources));
        
        if ($useCache && $this->cache && $this->cache->has($cacheKey)) {
            return $this->cache->get($cacheKey);
        }
        
        $results = [];
        foreach ($this->sources as $source) {
            try {
                $data = $source->fetchData();
                $results[$source->getSourceType()] = $this->transformData($data);
            } catch (DataCollectionException $e) {
                // Log error but continue with other sources
                error_log($e->getMessage());
                continue;
            }
        }
        
        $this->lastFetchTime = time();
        
        if ($this->cache) {
            $this->cache->set($cacheKey, $results, 3600); // Cache for 1 hour
        }
        
        return $results;
    }
    
    private function transformData(array $rawData): array {
        // Apply data transformation logic here
        return array_map(function($item) {
            return [
                'timestamp' => $item['timestamp'] ?? time(),
                'voltage' => (float)($item['voltage'] ?? 0),
                'current' => (float)($item['current'] ?? 0),
                'temperature' => (float)($item['temperature'] ?? 0),
                'status' => $item['status'] ?? 'unknown'
            ];
        }, $rawData);
    }
    
    public function getLastFetchTime(): ?int {
        return $this->lastFetchTime;
    }
}

// Usage example:
/*
$db = new PDO('mysql:host=localhost;dbname=power_data', 'user', 'pass');
$dbSource = new DatabaseSource($db, 'SELECT * FROM module_metrics');

$client = new GuzzleHttp\Client();
$apiSource = new APISource($client, 'https://api.power-system.com/v1/metrics');

$fileSource = new FileSource('/path/to/backup_data.json');

$collector = new DataCollector(new RedisCache());
$collector->addDataSource($dbSource);
$collector->addDataSource($apiSource);
$collector->addDataSource($fileSource);

$data = $collector->collectAll();
*/