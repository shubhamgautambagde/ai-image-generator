<?php
/**
 * Private file storage for generated assets. Files live outside the web root under
 * storage/private/assets, are random-named, MIME/dimension validated, and streamed
 * only through the authenticated download route. No executable content allowed.
 */
class StorageService
{
    private const ALLOWED = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];

    private function root(): string
    {
        return rtrim((string)Config::get('paths.storage'), '/') . '/private/assets';
    }

    public function store(string $binary, string $mimeHint, int $jobId, int $userId): ?array
    {
        $finfo = new Finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($binary);
        if (!isset(self::ALLOWED[$mime])) {
            Logger::warning('asset rejected: unsupported mime', ['mime' => $mime, 'job' => $jobId]);
            return null;
        }
        if (strlen($binary) > (int)Config::get('uploads.max_bytes', 10 * 1024 * 1024)) {
            return null;
        }
        $info = @getimagesizefromstring($binary);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return null;
        }
        [$width, $height] = [(int)$info[0], (int)$info[1]];
        if ($width > (int)Config::get('uploads.max_dimension', 2048)
            || $height > (int)Config::get('uploads.max_dimension', 2048)) {
            return null;
        }

        $dir = $this->root() . '/' . date('Y/m');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $name = 'job-' . $jobId . '-' . bin2hex(random_bytes(8)) . '.' . self::ALLOWED[$mime];
        $relative = date('Y/m') . '/' . $name;
        $path = $dir . '/' . $name;
        if (file_put_contents($path, $binary, LOCK_EX) === false) {
            return null;
        }
        @chmod($path, 0640);

        return [
            'storage_path' => $relative,
            'original_name' => 'image-' . $jobId . '.' . self::ALLOWED[$mime],
            'mime_type' => $mime,
            'width' => $width,
            'height' => $height,
            'file_size' => strlen($binary),
            'checksum' => hash('sha256', $binary),
        ];
    }

    public function absolutePath(string $relative): string
    {
        // Defend against path traversal: normalize and require inside root.
        $root = realpath($this->root());
        $base = $this->root();
        $candidate = $base . '/' . ltrim($relative, '/');
        $real = realpath($candidate);
        if ($real === false || !str_starts_with($real, $root)) {
            return '';
        }
        return $real;
    }

    public function stream(array $asset, bool $inline = false): bool
    {
        $path = $this->absolutePath($asset['storage_path']);
        if ($path === '' || !is_file($path)) {
            return false;
        }
        // Re-validate MIME against the DB record at request time.
        $finfo = new Finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($path);
        if ($mime !== $asset['mime_type'] || !isset(self::ALLOWED[$mime])) {
            Logger::warning('download blocked: mime mismatch', ['asset' => $asset['id']]);
            return false;
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (int)$asset['file_size']);
        $disposition = $inline ? 'inline' : 'attachment';
        header('Content-Disposition: ' . $disposition . '; filename="' . basename($asset['original_name']) . '"');
        header('Content-Security-Policy: default-src \'none\'');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        return true;
    }

    public function delete(string $relative): void
    {
        $path = $this->absolutePath($relative);
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }
}
