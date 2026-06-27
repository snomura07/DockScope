<?php

namespace App\Services;

use RuntimeException;

class DockerEngineClient
{
    private string $socketPath;

    public function __construct(?string $socketPath = null)
    {
        $this->socketPath = $socketPath ?? env('DOCKER_SOCKET', '/var/run/docker.sock');
    }

    public function isAvailable(): bool
    {
        return is_readable($this->socketPath);
    }

    /**
     * @return array<mixed>
     */
    public function get(string $path): array
    {
        $socket = @stream_socket_client('unix://'.$this->socketPath, $errorCode, $errorMessage, 2);

        if (! $socket) {
            throw new RuntimeException("Docker socket connection failed: {$errorMessage}", $errorCode);
        }

        $request = "GET {$path} HTTP/1.1\r\nHost: docker\r\nConnection: close\r\n\r\n";
        fwrite($socket, $request);

        $response = stream_get_contents($socket) ?: '';
        fclose($socket);

        [$headers, $body] = array_pad(explode("\r\n\r\n", $response, 2), 2, '');

        if (! str_contains($headers, '200')) {
            throw new RuntimeException("Docker API request failed for [{$path}]");
        }

        if (str_contains(strtolower($headers), 'transfer-encoding: chunked')) {
            $body = $this->decodeChunkedBody($body);
        }

        /** @var array<mixed>|null $decoded */
        $decoded = json_decode($body, true);

        return $decoded ?? [];
    }

    private function decodeChunkedBody(string $body): string
    {
        $decoded = '';
        $position = 0;
        $length = strlen($body);

        while ($position < $length) {
            $lineEnd = strpos($body, "\r\n", $position);

            if ($lineEnd === false) {
                break;
            }

            $chunkLength = hexdec(trim(substr($body, $position, $lineEnd - $position)));

            if ($chunkLength === 0) {
                break;
            }

            $position = $lineEnd + 2;
            $decoded .= substr($body, $position, $chunkLength);
            $position += $chunkLength + 2;
        }

        return $decoded;
    }
}
