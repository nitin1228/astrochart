<?php

class CacheService
{
    protected string $path;
    protected int $ttl;

    public function __construct(?string $path = null, int $ttl = 0)
    {
        $this->path = $path ?? __DIR__ . '/../cache';
        $this->ttl  = $ttl; // seconds, 0 = forever

        if (!is_dir($this->path)) {
            mkdir($this->path, 0777, true);
        }
    }

    protected function filePath(string $key): string
    {
        return $this->path . '/' . $key . '.json';
    }

    public function get(string $key): mixed
    {
        $file = $this->filePath($key);

        if (!file_exists($file)) {
            return null;
        }

        if ($this->ttl > 0 && (time() - filemtime($file)) > $this->ttl) {
            unlink($file);
            return null;
        }

        return json_decode(file_get_contents($file), true);
    }

    public function set(string $key, mixed $value): void
    {
        file_put_contents(
            $this->filePath($key),
            json_encode($value, JSON_PRETTY_PRINT)
        );
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }
}
