<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceCapture;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CctvCaptureService
{
    public function captureForDevice(Device $device): array
    {
        if (!config('features.cctv_capture_enabled')) {
            return [
                'status' => 'disabled',
                'message' => 'CCTV capture is disabled for this project.',
                'capture' => $device->latestSuccessfulCapture,
            ];
        }

        if (! $device->hasCctvConfig()) {
            return [
                'status' => 'not_configured',
                'message' => 'This sensor does not have CCTV capture configured.',
                'capture' => $device->latestSuccessfulCapture,
            ];
        }

        if (! in_array($device->cctv_source_type, ['snapshot', 'vendor_api'], true)) {
            $message = 'Only HTTP image-based CCTV sources are supported for automatic capture.';

            $this->storeFailedCapture($device, $message);

            return [
                'status' => 'failed',
                'message' => $message,
                'capture' => $device->fresh()->latestSuccessfulCapture,
            ];
        }

        try {
            // Centralize HTTP auth/timeout rules here so each device detail page stays thin.
            $response = $this->buildHttpRequest($device)
                ->get($device->cctv_capture_url);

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

            $capture = DeviceCapture::create([
                'device_id' => $device->id,
                'source_type' => $device->cctv_source_type,
                'status' => 'success',
                'image_path' => $this->storeCaptureImage($device, $body, $contentType),
                'captured_at' => now(),
            ]);

            return [
                'status' => 'success',
                'message' => 'CCTV image captured successfully.',
                'capture' => $capture,
            ];
        } catch (\Throwable $e) {
            Log::warning('CCTV capture failed.', [
                'device_id' => $device->id,
                'message' => $e->getMessage(),
            ]);

            $this->storeFailedCapture($device, $e->getMessage());

            return [
                'status' => 'failed',
                'message' => $e->getMessage(),
                'capture' => $device->fresh()->latestSuccessfulCapture,
            ];
        }
    }

    private function buildHttpRequest(Device $device)
    {
        $request = Http::timeout($device->cctv_timeout_seconds ?: 10)
            ->accept('image/*');

        if ($device->cctv_auth_type === 'basic' && $device->cctv_username && $device->cctv_password_or_token) {
            $request = $request->withBasicAuth($device->cctv_username, $device->cctv_password_or_token);
        }

        if ($device->cctv_auth_type === 'bearer' && $device->cctv_password_or_token) {
            $request = $request->withToken($device->cctv_password_or_token);
        }

        return $request;
    }

    private function storeCaptureImage(Device $device, string $contents, string $contentType): string
    {
        $directory = public_path('cctv-captures');
        File::ensureDirectoryExists($directory);

        $extension = match (true) {
            str_contains($contentType, 'png') => 'png',
            str_contains($contentType, 'webp') => 'webp',
            default => 'jpg',
        };

        $filename = sprintf(
            'device-%s-%s.%s',
            $device->id,
            Str::uuid()->toString(),
            $extension
        );

        $absolutePath = $directory . DIRECTORY_SEPARATOR . $filename;
        File::put($absolutePath, $contents);

        return 'cctv-captures/' . $filename;
    }

    private function storeFailedCapture(Device $device, string $message): void
    {
        DeviceCapture::create([
            'device_id' => $device->id,
            'source_type' => $device->cctv_source_type,
            'status' => 'failed',
            'captured_at' => now(),
            'error_message' => Str::limit($message, 1000),
        ]);
    }
}
