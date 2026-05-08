<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class QzTrayController extends Controller
{
    /**
     * Sign a message for QZ Tray authentication.
     */
    public function signMessage(Request $request)
    {
        $req = $request->query('request');

        if (! $req) {
            return response('No request parameter provided', 400);
        }

        $keyPath = storage_path('qz-tray/private-key.pem');

        if (! file_exists($keyPath)) {
            Log::error('QZ Tray private key not found at: '.$keyPath);

            return response('Error signing message: Private key not found', 500);
        }

        $privateKey = openssl_get_privatekey(file_get_contents($keyPath));

        if (! $privateKey) {
            Log::error('Failed to load private key for QZ Tray signing');

            return response('Error signing message: Failed to load private key', 500);
        }

        $signature = null;
        openssl_sign($req, $signature, $privateKey, 'sha512');

        if ($signature) {
            return response(base64_encode($signature))
                ->header('Content-Type', 'text/plain');
        }

        return response('Error signing message', 500);
    }
}
