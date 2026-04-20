<?php

namespace App\Services;

use App\Models\Node;
use App\Models\NodeCapture;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class NodeCctvCaptureService
{
    public function captureForNode(Node $node): array
    {
        if (!config('features.cctv_capture_enabled')) {
            return ['status' => 'disabled', 'message' => 'CCTV capture is disabled for this project.', 'capture' => $node->latestSuccessfulCapture];
        }

        if (! $node->hasCctvConfig()) {
            return ['status' => 'not_configured', 'message' => 'This sensor card does not have CCTV capture configured.', 'capture' => $node->latestSuccessfulCapture];
        }

        try {
            [$body, $contentType] = match ($node->cctv_source_type) {
                'snapshot', 'vendor_api' => $this->captureFromHttpSource($node),
                'rtsp' => $this->captureFromRtspSource($node),
                default => throw new \RuntimeException('Unsupported CCTV source type configured.'),
            };

            $capture = NodeCapture::create([
                'node_id' => $node->id,
                'source_type' => $node->cctv_source_type,
                'status' => 'success',
                'image_path' => $this->storeCaptureImage($node, $body, $contentType),
                'captured_at' => now(),
            ]);

            return ['status' => 'success', 'message' => 'CCTV image captured successfully.', 'capture' => $capture];
        } catch (\Throwable $e) {
            Log::warning('Node CCTV capture failed.', ['node_id' => $node->id, 'message' => $e->getMessage()]);
            $this->storeFailedCapture($node, $e->getMessage());

            return ['status' => 'failed', 'message' => $e->getMessage(), 'capture' => $node->fresh()->latestSuccessfulCapture];
        }
    }

    private function buildHttpRequest(Node $node)
    {
        $request = Http::timeout($node->cctv_timeout_seconds ?: 10)->accept('image/*');

        if ($node->cctv_auth_type === 'basic' && $node->cctv_username && $node->cctv_password_or_token) {
            $request = $request->withBasicAuth($node->cctv_username, $node->cctv_password_or_token);
        }

        if ($node->cctv_auth_type === 'bearer' && $node->cctv_password_or_token) {
            $request = $request->withToken($node->cctv_password_or_token);
        }

        return $request;
    }

    private function captureFromHttpSource(Node $node): array
    {
        // Keep node-level HTTP capture rules centralized so every card detail behaves consistently.
        $response = $this->buildHttpRequest($node)->get($node->cctv_capture_url);

        if (! $response->successful()) {
            throw new \RuntimeException('Capture endpoint returned HTTP ' . $response->status() . '.');
        }

        $contentType = strtolower((string) $response->header('Content-Type'));
        if ($contentType !== '' && ! str_starts_with($contentType, 'image/')) {
            throw new \RuntimeException('Capture endpoint did not return an image response.');
        }

        $body = $response->body();
        if ($body === '') {
            throw new \RuntimeException('Capture endpoint returned an empty response body.');
        }

        return [$body, $contentType];
    }

    private function captureFromRtspSource(Node $node): array
    {
        $ffmpegBinary = config('features.cctv_ffmpeg_path', 'ffmpeg');
        $temporaryDirectory = storage_path('app/cctv-temp');
        File::ensureDirectoryExists($temporaryDirectory);

        $temporaryFile = $temporaryDirectory . DIRECTORY_SEPARATOR . 'node-' . $node->id . '-' . Str::uuid() . '.jpg';

        // RTSP capture is done by extracting one frame through ffmpeg, which is the most reliable server-side path.
        $process = new Process([
            $ffmpegBinary,
            '-rtsp_transport',
            'tcp',
            '-y',
            '-i',
            $node->cctv_capture_url,
            '-frames:v',
            '1',
            '-q:v',
            '2',
            $temporaryFile,
        ]);

        $process->setTimeout(max(5, (int) ($node->cctv_timeout_seconds ?: 10)));
        $process->run();

        if (! $process->isSuccessful()) {
            $errorOutput = trim($process->getErrorOutput() ?: $process->getOutput());

            if (str_contains(strtolower($errorOutput), 'not recognized') || str_contains(strtolower($errorOutput), 'not found')) {
                throw new \RuntimeException('FFmpeg is not installed or not reachable. Install ffmpeg or set FEATURE_CCTV_FFMPEG_PATH.');
            }

            throw new ProcessFailedException($process);
        }

        if (! File::exists($temporaryFile)) {
            throw new \RuntimeException('FFmpeg finished without producing a capture image.');
        }

        $contents = File::get($temporaryFile);
        File::delete($temporaryFile);

        if ($contents === false || $contents === '') {
            throw new \RuntimeException('Generated RTSP capture image is empty.');
        }

        return [$contents, 'image/jpeg'];
    }

    private function storeCaptureImage(Node $node, string $contents, string $contentType): string
    {
        $directory = public_path('cctv-captures');
        File::ensureDirectoryExists($directory);

        $extension = match (true) {
            str_contains($contentType, 'png') => 'png',
            str_contains($contentType, 'webp') => 'webp',
            default => 'jpg',
        };

        $filename = sprintf('node-%s-%s.%s', $node->id, Str::uuid()->toString(), $extension);
        File::put($directory . DIRECTORY_SEPARATOR . $filename, $contents);

        return 'cctv-captures/' . $filename;
    }

    private function storeFailedCapture(Node $node, string $message): void
    {
        NodeCapture::create([
            'node_id' => $node->id,
            'source_type' => $node->cctv_source_type,
            'status' => 'failed',
            'captured_at' => now(),
            'error_message' => Str::limit($message, 1000),
        ]);
    }
}
