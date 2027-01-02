<?php

namespace App\Http\Controllers;

use App\Models\OrderDetail;
use App\Models\OrderDownload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductDownloadController extends Controller
{
    public function download($orderDetail, string $token)
    {
        if (!($orderDetail instanceof OrderDetail)) {
            $orderDetail = is_numeric($orderDetail)
                ? OrderDetail::find($orderDetail)
                : OrderDetail::where('order_detail_external_id', $orderDetail)->first();
        }

        abort_unless($orderDetail, 404, 'Download item not found.');

        // 1. Authorize token matching order external UUID (constant-time)
        abort_unless(
            $orderDetail->order
            && is_string($orderDetail->order->order_external_id)
            && hash_equals($orderDetail->order->order_external_id, $token),
            403,
            'Invalid download link or token.'
        );

        // 2. Ensure order status is paid / active (1=Pending, 2=Shipped, 5=Partially Shipped, 7=Completed, 8=Partially Refunded)
        abort_unless(
            in_array($orderDetail->order->order_status, [1, 2, 5, 7, 8]),
            403,
            'Order has not been paid or is not active.'
        );

        // 3. Ensure this item is actually a download item
        abort_unless(
            $orderDetail->download_item,
            403,
            'This product is not a downloadable item.'
        );

        // 4. Check if download link has expired
        if ($orderDetail->download_expiration && now()->greaterThan($orderDetail->download_expiration)) {
            abort(403, 'Your download link has expired.');
        }

        // 5. Check if maximum downloads limit is reached
        if ($orderDetail->downloads_counter >= $orderDetail->downloads_max_allowed) {
            abort(403, 'Maximum download attempts reached for this item.');
        }

        // 6. Record download attempt
        $orderDetail->increment('downloads_counter');
        OrderDownload::create([
            'order_details_id' => $orderDetail->id,
            'user_id' => auth()->id() ?? 0,
            'download_date' => now(),
        ]);

        // Load the variant to pull all file storage info dynamically
        $variant = $orderDetail->variant;
        abort_unless(
            $variant,
            404,
            'Associated product variant could not be found.'
        );

        // 6.5 Direct URL Download Mode (Memory-safe forced chunked stream with SSRF & TLS protection)
        if (!empty($variant->direct_download_url)) {
            $directUrl = trim($variant->direct_download_url);

            if (!preg_match('#^https?://#i', $directUrl)) {
                $directUrl = 'https://' . ltrim($directUrl, '/');
            }

            abort_unless($this->isSafeExternalDownloadUrl($directUrl), 403, 'Download source URL is not permitted.');

            $filename = preg_replace('/[^\w.\-\s()]/u', '_', basename((string) parse_url($directUrl, PHP_URL_PATH))) ?: 'download-file';
            if (!str_contains($filename, '.')) {
                $filename .= '.bin';
            }

            return response()->streamDownload(function () use ($directUrl) {
                $context = stream_context_create([
                    'http' => [
                        'follow_location' => 0,
                        'timeout' => 60,
                        'ignore_errors' => false,
                    ],
                    'ssl' => [
                        'verify_peer' => true,
                        'verify_peer_name' => true,
                    ],
                ]);

                $handle = @fopen($directUrl, 'rb', false, $context);
                if ($handle) {
                    while (!feof($handle) && connection_status() === CONNECTION_NORMAL) {
                        echo fread($handle, 1024 * 1024);
                        flush();
                    }
                    fclose($handle);
                }
            }, $filename, ['X-Content-Type-Options' => 'nosniff']);
        }

        // 7. Resolve storage disk
        $diskName = 'public';
        if ($variant->download_s3 == 1) {
            $diskName = 's3';
        } elseif ($variant->download_s3 == 2) {
            $diskName = 'custom_s3_var_' . $variant->id;
            config([
                "filesystems.disks.{$diskName}" => [
                    'driver' => 's3',
                    'key' => $variant->download_s3_access_key_id,
                    'secret' => $variant->download_s3_secret_access_key,
                    'region' => $variant->download_s3_region,
                    'bucket' => $variant->download_s3_bucket_name,
                    'use_path_style_endpoint' => false,
                ]
            ]);
        }

        // Ensure download location is set and file exists on storage
        abort_unless(
            !empty($variant->download_location) && Storage::disk($diskName)->exists($variant->download_location),
            404,
            'The requested file could not be found on storage.'
        );

        // 8. Pre-signed temporary URL for S3 (prevents link sharing beyond limits) or direct stream
        if ($variant->download_s3 == 1 || $variant->download_s3 == 2) {
            try {
                $signedUrl = Storage::disk($diskName)->temporaryUrl(
                    $variant->download_location,
                    now()->addMinutes(10)
                );
                return redirect()->away($signedUrl);
            } catch (\Throwable) {
                // Fallback to streaming from disk when temporaryUrl is unavailable (e.g. Storage::fake)
            }
        }

        return Storage::disk($diskName)->download($variant->download_location, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Block SSRF targets (loopback, RFC1918 private networks, link-local / cloud metadata IPs).
     */
    private function isSafeExternalDownloadUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host   = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0', 'metadata.google.internal'], true)) {
            return false;
        }

        // If host is an IP literal, validate directly; otherwise resolve DNS and check every returned IP
        $ips = filter_var($host, FILTER_VALIDATE_IP)
            ? [$host]
            : (gethostbynamel($host) ?: []);

        if (empty($ips)) {
            return false;
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }

        return true;
    }
}
