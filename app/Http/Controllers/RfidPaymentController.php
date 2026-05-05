<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Card;
use App\Models\Transaction;

class RfidPaymentController extends Controller
{
    public function receiveTap(Request $request)
    {
        $request->validate([
            'uid' => 'required|string'
        ]);

        $card = Card::where('uid', $request->uid)->first();

        if (!$card) {
            return response()->json(['message' => 'Card not found'], 404);
        }

        $orderId = 'TRX-' . time() . '-' . rand(100, 999);
        $amount = 10000;

        // Create transaction record first
        $transaction = Transaction::create([
            'card_id' => $card->id,
            'order_id' => $orderId,
            'status' => 'pending',
        ]);

        // Midtrans config
        $serverKey = env('MIDTRANS_SERVER_KEY');
        $isProduction = env('MIDTRANS_IS_PRODUCTION', false);
        $url = $isProduction ? 'https://app.midtrans.com/snap/v1/transactions' : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $card->nama,
            ]
        ];

        // Call Midtrans API
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($serverKey . ':')
        ]);

        $error = curl_error($ch);
        $result = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        $response = json_decode($result);

        if (isset($response->token)) {
            $transaction->update(['snap_token' => $response->token]);
            return response()->json([
                'message' => 'Tap successful',
                'order_id' => $orderId,
                'snap_token' => $response->token
            ]);
        }

        return response()->json([
            'message' => 'Failed to generate snap token',
            'curl_error' => $error,
            'midtrans_response' => $response ?? $result,
        ], 500);
    }

    public function showScreen()
    {
        // Get the latest pending transaction within the last 1 minute to avoid showing old/expired ones
        $transaction = Transaction::with('card')
            ->where('status', 'pending')
            ->whereNotNull('snap_token')
            ->where('created_at', '>=', now()->subMinutes(1))
            ->latest()
            ->first();

        $snapToken = $transaction ? $transaction->snap_token : null;
        $orderId = $transaction ? $transaction->order_id : null;

        // If it's an AJAX request, return JSON for polling
        if (request()->ajax()) {
            return response()->json([
                'snap_token' => $snapToken,
                'order_id' => $orderId
            ]);
        }

        return view('layar-kasir', compact('snapToken', 'orderId'));
    }
}
