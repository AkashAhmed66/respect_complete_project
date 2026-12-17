<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Downloads the QR code that links to the mobile app. */
class QrCodeController extends Controller
{
    public function __invoke(): BinaryFileResponse
    {
        $path = public_path('images/qrcode/qrcode.jpg');
        abort_unless(is_file($path), 404, 'QR Code not found.');

        return response()->download($path, 'qrcode.jpg');
    }
}
