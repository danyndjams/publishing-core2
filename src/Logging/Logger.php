<?php
namespace RaphaPublishing\Logging;

// Charger le fichier PSR UNIQUEMENT si les classes n'existent pas
if (!interface_exists('Psr\Log\LoggerInterface')) {
    require_once __DIR__ . '/../Support/PsrLoggerInterface.php';
}

// Maintenant importer les classes
use Psr\Log\LoggerInterface;
use Psr\Log\LoggerTrait;

class Logger implements LoggerInterface
{
    use LoggerTrait;

    private string $logFile;
    private string $minLevel = 'debug';
    private const LEVELS = [
        'debug' => 0,
        'info' => 1,
        'notice' => 2,
        'warning' => 3,
        'error' => 4,
        'critical' => 5,
        'alert' => 6,
        'emergency' => 7,
    ];

    public function __construct(string $channel = 'file')
    {
        $basePath = defined('RAPHA_PUBLISHING_PATH') ? RAPHA_PUBLISHING_PATH : dirname(__DIR__, 2) . '/';
        $logDir = $basePath . 'storage/logs/';
        
        if (!is_dir($logDir)) {
            if (function_exists('wp_mkdir_p')) {
                wp_mkdir_p($logDir);
            } else {
                @mkdir($logDir, 0755, true);
            }
        }
        
        $this->logFile = $logDir . 'rapha-' . date('Y-m-d') . '.log';

        if (defined('RAPHA_LOG_LEVEL')) {
            $this->minLevel = RAPHA_LOG_LEVEL;
        }
    }

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $level = strtolower($level);
        if (!isset(self::LEVELS[$level]) || self::LEVELS[$level] < self::LEVELS[$this->minLevel]) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');
        $contextString = !empty($context) ? ' ' . json_encode($context) : '';
        $logMessage = "[{$timestamp}] [{$level}] {$message}{$contextString}\n";

        @file_put_contents($this->logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }

    public function setMinLevel(string $level): void
    {
        if (isset(self::LEVELS[$level])) {
            $this->minLevel = $level;
        }
    }

    public function getLogs(int $lines = 100): string
    {
        if (!file_exists($this->logFile)) {
            return '';
        }
        $content = @file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($content === false) {
            return '';
        }
        $content = array_slice($content, -$lines);
        return implode("\n", $content);
    }

    public function clear(): void
    {
        if (file_exists($this->logFile)) {
            @file_put_contents($this->logFile, '');
        }
    }
}