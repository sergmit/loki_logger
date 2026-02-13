<?php

declare(strict_types=1);

namespace BureauPartners\LaravelLoki;

use Monolog\Formatter\FormatterInterface;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;

class LokiHandler extends AbstractProcessingHandler
{
    protected string $endpoint;
    protected array $labels;
    protected ?array $auth;
    protected int $batchSize;
    protected float $timeout;
    protected float $connectTimeout;

    /** @var array<int, array{labels: array, entry: array}> */
    protected array $buffer = [];

    public function __construct(
        string $url,
        array $labels = [],
        ?array $auth = null,
        Level $level = Level::Debug,
        bool $bubble = true,
        int $batchSize = 10,
        float $timeout = 5,
        float $connectTimeout = 2,
    ) {
        parent::__construct($level, $bubble);

        $this->endpoint = rtrim($url, '/') . '/loki/api/v1/push';
        $this->labels = $labels;
        $this->auth = $auth;
        $this->batchSize = max(1, $batchSize);
        $this->timeout = $timeout;
        $this->connectTimeout = $connectTimeout;
    }

    protected function write(LogRecord $record): void
    {
        $labels = array_merge($this->labels, [
            'level' => strtolower($record->level->name),
            'channel' => $record->channel,
        ]);

        // Filter empty label values
        $labels = array_filter($labels, fn ($v) => $v !== '' && $v !== null);

        // Build message
        $message = $record->message;

        if (!empty($record->context)) {
            $message .= ' | ' . $this->formatContext($record->context);
        }

        if (!empty($record->extra)) {
            $message .= ' | extra: ' . $this->formatContext($record->extra);
        }

        // Timestamp in nanoseconds (string, required by Loki)
        $timestamp = number_format($record->datetime->format('U.u') * 1e9, 0, '', '');

        $this->buffer[] = [
            'labels' => $labels,
            'entry' => [$timestamp, $message],
        ];

        if (count($this->buffer) >= $this->batchSize) {
            $this->flush();
        }
    }

    /**
    * Send all buffered logs to Loki.
     */
    public function flush(): void
    {
        if (empty($this->buffer)) {
            return;
        }

        // Group by unique label set (required by Loki)
        $streams = [];
        foreach ($this->buffer as $item) {
            $key = $this->labelsKey($item['labels']);
            if (!isset($streams[$key])) {
                $streams[$key] = [
                    'stream' => $item['labels'],
                    'values' => [],
                ];
            }
            $streams[$key]['values'][] = $item['entry'];
        }

        $payload = json_encode([
            'streams' => array_values($streams),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $this->send($payload);
        $this->buffer = [];
    }

    /**
    * Send payload via cURL.
     */
    protected function send(string $payload): void
    {
        $ch = curl_init();

        $headers = [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload),
        ];

        curl_setopt_array($ch, [
            CURLOPT_URL => $this->endpoint,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS => (int) ($this->timeout * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => (int) ($this->connectTimeout * 1000),
            // Avoid SSL verification issues on internal networks
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        if ($this->auth !== null) {
            curl_setopt($ch, CURLOPT_USERPWD, implode(':', $this->auth));
            curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        }

        curl_exec($ch);
        curl_close($ch);
    }

    /**
    * Generate a sortable key for a label set.
     */
    protected function labelsKey(array $labels): string
    {
        ksort($labels);
        return md5(serialize($labels));
    }

    /**
    * Format context array into a readable string.
     */
    protected function formatContext(array $context): string
    {
        $parts = [];

        foreach ($context as $key => $value) {
            if ($value instanceof \Throwable) {
                $parts[] = sprintf(
                    '%s: %s in %s:%d',
                    get_class($value),
                    $value->getMessage(),
                    $value->getFile(),
                    $value->getLine()
                );
                continue;
            }

            if (is_array($value) || is_object($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            }

            $parts[] = "{$key}={$value}";
        }

        return implode(' ', $parts);
    }

    /**
     * Flush remaining logs on shutdown.
     */
    public function close(): void
    {
        $this->flush();
        parent::close();
    }

    public function __destruct()
    {
        $this->flush();
    }

    /**
    * Override: no custom formatter needed.
     */
    protected function getDefaultFormatter(): FormatterInterface
    {
        return new \Monolog\Formatter\LineFormatter(null, null, true, true);
    }
}
