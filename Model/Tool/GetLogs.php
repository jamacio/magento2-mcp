<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use FilesystemIterator;
use Jamacio\Mcp\Api\ToolInterface;
use Jamacio\Mcp\Api\ToolResultInterface;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetLogs implements ToolInterface
{
    public function __construct(
        private readonly ToolResultFactory $resultFactory
    ) {
    }

    public function getName(): string
    {
        return 'get_logs';
    }

    public function getDescription(): string
    {
        return 'List and read Magento log files from var/log directory.

Use this tool when you need to:
- List available log files in the Magento var/log directory
- Read the contents of a specific log file
- View the last N lines of a log file
- Debug errors, exceptions, or system issues from logs

By default "read" returns the entire file contents. Use the "lines" parameter to read only the last N lines.

Example prompts:
- "Show me the list of log files"
- "What logs are available?"
- "Read the system.log file"
- "Show me the last 50 lines of exception.log"
- "Check the debug.log for errors"';
    }

    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'action' => [
                    'type' => 'string',
                    'enum' => ['list', 'read'],
                    'description' => 'Action: "list" to list log files, "read" to read a specific log file'
                ],
                'filename' => [
                    'type' => 'string',
                    'description' => 'Log file name (required for action "read", e.g., "system.log", "exception.log")'
                ],
                'lines' => [
                    'type' => 'integer',
                    'description' => 'Number of lines from the end of the file to return. Omit to return the entire file.'
                ]
            ],
            'required' => ['action'],
            'examples' => [
                ['action' => 'list'],
                ['action' => 'read', 'filename' => 'system.log'],
                ['action' => 'read', 'filename' => 'exception.log', 'lines' => 100]
            ]
        ];
    }

    public function execute(array $arguments): ToolResultInterface
    {
        $action = $arguments['action'] ?? '';

        if ($action === 'list') {
            return $this->listLogs();
        }

        if ($action === 'read') {
            $filename = $arguments['filename'] ?? '';
            if (empty($filename)) {
                return $this->resultFactory->createError('Parameter "filename" is required for action "read".');
            }
            $lines = isset($arguments['lines']) ? (int)$arguments['lines'] : null;
            return $this->readLog($filename, $lines);
        }

        return $this->resultFactory->createError('Invalid action. Use "list" to list log files or "read" to read a specific log file.');
    }

    private function listLogs(): ToolResultInterface
    {
        $logDir = $this->getLogDir();

        if (!is_dir($logDir)) {
            return $this->resultFactory->createText('Log directory not found: ' . $logDir);
        }

        $files = [];
        foreach (new FilesystemIterator($logDir) as $file) {
            if ($file->isFile()) {
                $files[] = sprintf(
                    '%s (%s)',
                    $file->getFilename(),
                    $this->formatSize($file->getSize())
                );
            }
        }

        if (empty($files)) {
            return $this->resultFactory->createText('No log files found in ' . $logDir);
        }

        sort($files);
        $result = "Log files in {$logDir}:\n" . implode("\n", array_map(fn($f) => '  - ' . $f, $files));

        return $this->resultFactory->createText($result);
    }

    private function readLog(string $filename, ?int $lines): ToolResultInterface
    {
        $logDir = $this->getLogDir();

        if (!is_dir($logDir)) {
            return $this->resultFactory->createError('Log directory not found: ' . $logDir);
        }

        $filename = basename($filename);
        $filePath = $logDir . '/' . $filename;

        if (!file_exists($filePath)) {
            return $this->resultFactory->createError('Log file not found: ' . $filename);
        }

        if (!is_file($filePath)) {
            return $this->resultFactory->createError('Not a file: ' . $filename);
        }

        if (!is_readable($filePath)) {
            return $this->resultFactory->createError('Log file is not readable: ' . $filename);
        }

        $content = file_get_contents($filePath);

        if ($content === false) {
            return $this->resultFactory->createError('Failed to read log file: ' . $filename);
        }

        if ($lines !== null && $lines > 0) {
            $allLines = explode("\n", $content);
            $lastLines = array_slice($allLines, -$lines);
            $content = implode("\n", $lastLines);
            $header = "Last {$lines} lines of {$filename} (total: " . count($allLines) . " lines):\n";
        } else {
            $lineCount = substr_count($content, "\n");
            $header = "Contents of {$filename} ({$lineCount} lines):\n";
        }

        if (empty(trim($content))) {
            return $this->resultFactory->createText($header . '(empty file)');
        }

        return $this->resultFactory->createText($header . $content);
    }

    private function getLogDir(): string
    {
        return BP . '/var/log';
    }

    private function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 1) . ' ' . $units[$i];
    }
}
