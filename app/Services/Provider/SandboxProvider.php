<?php
/**
 * Local sandbox renderer. Generates a deterministic procedural PNG with GD so the whole
 * queue → result → download workflow works without an external API key. The image
 * carries a visible "SANDBOX PREVIEW — NOT AI OUTPUT" watermark and is never presented
 * as a real provider result (see JobService/ModerationService labels).
 */
class SandboxProvider implements ProviderInterface
{
    public function key(): string
    {
        return 'sandbox';
    }

    public function label(): string
    {
        return 'Local sandbox (procedural preview)';
    }

    public function isConfigured(): bool
    {
        return extension_loaded('gd');
    }

    public function testConnection(): array
    {
        return [
            'ok' => $this->isConfigured(),
            'configured' => true,
            'message' => $this->isConfigured()
                ? 'Sandbox renderer available (GD). It produces labeled placeholder images, not AI output.'
                : 'GD extension missing; install php-gd to use the sandbox renderer.',
            'sandbox' => true,
        ];
    }

    public function generate(array $params): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error_code' => 'gd_missing', 'error_message' => 'PHP GD extension is not enabled.'];
        }
        $width = max(256, min(2048, (int)($params['width'] ?? 1024)));
        $height = max(256, min(2048, (int)($params['height'] ?? 1024)));
        $seed = (int)($params['seed'] ?? crc32($params['prompt'] ?? 'sandbox'));
        $binary = $this->render($width, $height, $seed, (string)($params['prompt'] ?? ''));
        return [
            'ok' => true,
            'sandbox' => true,
            'binary' => $binary,
            'mime' => 'image/png',
            'width' => $width,
            'height' => $height,
            'provider_job_id' => 'sandbox-' . $seed,
        ];
    }

    private function render(int $w, int $h, int $seed, string $prompt): string
    {
        mt_srand($seed);
        $img = imagecreatetruecolor($w, $h);

        // Diagonal gradient background from two seeded hues.
        $hue1 = mt_rand(0, 359);
        $hue2 = ($hue1 + mt_rand(40, 140)) % 360;
        for ($y = 0; $y < $h; $y += 2) {
            $t = $y / $h;
            $c1 = $this->hsl($hue1, 55, 18 + $t * 22);
            $c2 = $this->hsl($hue2, 60, 28 + $t * 26);
            $r = (int)($c1[0] + ($c2[0] - $c1[0]) * $t);
            $g = (int)($c1[1] + ($c2[1] - $c1[1]) * $t);
            $b = (int)($c1[2] + ($c2[2] - $c1[2]) * $t);
            $color = imagecolorallocate($img, $r, $g, $b);
            imageline($img, 0, $y, $w, $y, $color);
        }

        // Soft seeded shapes so different prompts/seeds look distinct.
        for ($i = 0; $i < 14; $i++) {
            $cx = mt_rand(0, $w);
            $cy = mt_rand(0, (int)($h * 0.82));
            $rad = mt_rand((int)($w * 0.04), (int)($w * 0.18));
            $alpha = mt_rand(20, 70);
            $fill = imagecolorallocatealpha($img, mt_rand(80, 230), mt_rand(80, 230), mt_rand(80, 230), $alpha);
            imagefilledellipse($img, $cx, $cy, $rad, $rad, $fill);
        }

        // Watermark bar (bottom) — explicit sandbox labeling.
        $bar = imagecolorallocatealpha($img, 10, 12, 24, 90);
        imagefilledrectangle($img, 0, $h - 46, $w, $h, $bar);
        $white = imagecolorallocate($img, 235, 238, 245);
        $small = imagecolorallocate($img, 170, 178, 196);
        imagestring($img, 5, 14, $h - 34, 'SANDBOX PREVIEW - LOCAL PLACEHOLDER, NOT AI-GENERATED', $white);
        $short = substr(preg_replace('/[^\w \-]/u', '', $prompt), 0, 56);
        imagestring($img, 3, 14, $h - 16, 'prompt: ' . ($short ?: 'empty prompt'), $small);

        ob_start();
        imagepng($img, null, 6);
        $binary = ob_get_clean();
        imagedestroy($img);
        return $binary;
    }

    private function hsl(int $h, int $s, int $l): array
    {
        $s /= 100;
        $l /= 100;
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        if ($h < 60)   { [$r, $g, $b] = [$c, $x, 0]; }
        elseif ($h < 120) { [$r, $g, $b] = [$x, $c, 0]; }
        elseif ($h < 180) { [$r, $g, $b] = [0, $c, $x]; }
        elseif ($h < 240) { [$r, $g, $b] = [0, $x, $c]; }
        elseif ($h < 300) { [$r, $g, $b] = [$x, 0, $c]; }
        else              { [$r, $g, $b] = [$c, 0, $x]; }
        return [(int)(($r + $m) * 255), (int)(($g + $m) * 255), (int)(($b + $m) * 255)];
    }
}
