<?php

declare(strict_types=1);

namespace App;

final class PythonClient
{
    private string $baseUrl;
    private int $timeoutSeconds;

    public function __construct(?string $baseUrl = null, ?int $timeoutSeconds = null)
    {
        $this->baseUrl = rtrim($baseUrl ?? Config::pythonUrl(), '/');
        $this->timeoutSeconds = $timeoutSeconds ?? Config::pythonTimeout();
    }

    public function summarize(string $requestId, int $documentId, string $text, ?int $maxItems = null): array
    {
        $body = [
            'request_id' => $requestId,
            'document_id' => $documentId,
            'text' => $text,
        ];
        if ($maxItems !== null) {
            $body['max_items'] = $maxItems;
        }
        $payload = json_encode($body, JSON_UNESCAPED_UNICODE);

        if ($payload === false) {
            return ['ok' => false, 'error' => 'Không thể mã hóa dữ liệu JSON gửi sang Python.'];
        }

        return $this->postJson($this->baseUrl . '/v1/summarize', $payload);
    }

    public function health(): array
    {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 3,
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($this->baseUrl . '/health', false, $ctx);
        if ($raw === false) {
            return ['ok' => false, 'error' => 'Không kết nối được dịch vụ Python.'];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? ['ok' => true, 'data' => $decoded] : ['ok' => false, 'error' => 'Phản hồi không hợp lệ.'];
    }

    public function extractText(string $tmpFilePath, string $originalName): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'PHP cần bật extension curl để trích xuất tệp .pdf/.docx.'];
        }
        $ch = curl_init($this->baseUrl . '/v1/extract-text');
        $cfile = new \CURLFile($tmpFilePath, 'application/octet-stream', $originalName);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => ['file' => $cfile],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => min(5, $this->timeoutSeconds),
        ]);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $errno !== 0) {
            return ['ok' => false, 'error' => 'Dịch vụ Python lỗi khi đọc tệp: ' . $err];
        }
        return $this->parseResponse($httpCode, $raw);
    }

    private function postJson(string $url, string $jsonBody): array
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jsonBody,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $this->timeoutSeconds,
                CURLOPT_CONNECTTIMEOUT => min(5, $this->timeoutSeconds),
            ]);
            $raw = curl_exec($ch);
            $errno = curl_errno($ch);
            $err = curl_error($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($raw === false || $errno !== 0) {
                return ['ok' => false, 'error' => 'Dịch vụ Python lỗi hoặc quá thời gian chờ: ' . $err];
            }
            return $this->parseResponse($httpCode, $raw);
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json; charset=utf-8\r\n",
                'content' => $jsonBody,
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            return ['ok' => false, 'error' => 'Không kết nối được tới dịch vụ Python hoặc quá thời gian chờ.'];
        }
        $httpCode = 200;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $httpCode = (int) $m[1];
        }
        return $this->parseResponse($httpCode, $raw);
    }

    private function parseResponse(int $httpCode, string $raw): array
    {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'error' => "Dịch vụ Python trả về dữ liệu không hợp lệ (HTTP $httpCode)."];
        }
        if ($httpCode >= 400) {
            $field = $decoded['field'] ?? null;
            $msg = $decoded['message'] ?? ($decoded['detail'] ?? "Lỗi dịch vụ Python (HTTP $httpCode)");
            return ['ok' => false, 'error' => $msg, 'field' => $field];
        }
        return ['ok' => true, 'data' => $decoded];
    }
}
