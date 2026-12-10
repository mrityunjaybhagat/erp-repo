<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OtpController extends Controller
{
    public function send(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:mobile,email',
            'data' => 'required|string|max:255',
            'purpose' => 'required|in:login,booking,registration',
            'reference_id' => 'nullable|integer|min:1',
        ]);

        if ($data['type'] === 'email' &&
            !filter_var($data['data'], FILTER_VALIDATE_EMAIL)) {
            return response()->json(['message' => 'Invalid email.'], 422);
        }

        if ($data['type'] === 'mobile' &&
            !preg_match('/^[6-9][0-9]{9}$/', $data['data'])) {
            return response()->json(['message' => 'Invalid mobile number.'], 422);
        }

// Booking OTP must be associated with a booking.
// if ($data['purpose'] === 'booking' &&
//     empty($data['reference_id'])) {
//     return response()->json([
//         'message' => 'Booking reference is required.'
//     ], 422);
// }

// // =====================================
// // OTP RATE LIMITING - ADD FROM HERE
// // =====================================

// // Maximum 5 OTP requests per hour
// $otpCount = DB::table('otp_verifications')
//     ->where('type', $data['type'])
//     ->where('data', $data['data'])
//     ->where('purpose', $data['purpose'])
//     ->where('created_at', '>=', now()->subHour())
//     ->count();

// if ($otpCount >= 5) {
//     return response()->json([
//         'message' => 'You have reached the OTP request limit. Please try again later.'
//     ], 429);
// }

// // Minimum 30 seconds between OTP requests
// $lastOtp = DB::table('otp_verifications')
//     ->where('type', $data['type'])
//     ->where('data', $data['data'])
//     ->where('purpose', $data['purpose'])
//     ->latest('created_at')
//     ->first();

// if (
//     $lastOtp &&
//     \Carbon\Carbon::parse($lastOtp->created_at)
//         ->greaterThan(now()->subSeconds(30))
// ) {
//     return response()->json([
//         'message' => 'Please wait 30 seconds before requesting another OTP.'
//     ], 429);
// }
// =====================================
// OTP RATE LIMITING - END
// =====================================

// Your existing code continues unchanged
        $otp = (string) random_int(100000, 999999);

        DB::table('otp_verifications')->insert([
            'type' => $data['type'],
            'data' => $data['data'],
            'purpose' => $data['purpose'],
            'reference_id' => $data['reference_id'] ?? null,
            'otp' => Hash::make($otp),
            'expires_at' => now()->addMinutes(5),
            'consumed_at' => null,
            'attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // TODO: Send OTP through SMS gateway here.
        // $smsService->send($data['data'], $otp);

        return response()->json([
            'message' => 'OTP generated successfully.',
            // Development only: remove before production.
            'otp' => app()->environment('local') ? $otp : null,
        ]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:mobile,email',
            'data' => 'required|string|max:255',
            'purpose' => 'required|in:login,booking,registration',
            'reference_id' => 'nullable|integer|min:1',
            'otp' => 'required|digits:6',
        ]);

        $query = DB::table('otp_verifications')
            ->where('type', $data['type'])
            ->where('data', $data['data'])
            ->where('purpose', $data['purpose'])
            ->whereNull('consumed_at');

        if ($data['purpose'] === 'booking') {
            if (empty($data['reference_id'])) {
                return response()->json([
                    'message' => 'Booking reference is required.'
                ], 422);
            }

            $query->where('reference_id', $data['reference_id']);
        } else {
            $query->whereNull('reference_id');
        }

        $record = $query->orderByDesc('id')->first();

        if (!$record ||
            now()->greaterThanOrEqualTo($record->expires_at)) {
            return response()->json([
                'message' => 'OTP expired or not found.'
            ], 422);
        }

        if ($record->attempts >= 5) {
            return response()->json([
                'message' => 'Too many attempts. Request a new OTP.'
            ], 429);
        }

        if (!Hash::check($data['otp'], $record->otp)) {
            DB::table('otp_verifications')
                ->where('id', $record->id)
                ->increment('attempts');

            return response()->json([
                'message' => 'Invalid OTP.'
            ], 422);
        }

        DB::table('otp_verifications')
            ->where('id', $record->id)
            ->update([
                'consumed_at' => now(),
                'updated_at' => now(),
            ]);
        $webUserTypeId = 4; // Assuming 4 is the ID for web users. Adjust as necessary.
        $user = User::where('mobile', $data['data'])
        ->where('user_type_id', $webUserTypeId)
        ->first();

        if ($user) {
            $token = $user->createToken('devparcel-web')->plainTextToken;
            return response()->json([
                'message' => 'Login successful.',
                'verified' => true,
                'customerExists' => true,
                'login_token' => $token,
            ]);
        }else{
            return response()->json([
            'message' => 'OTP verified successfully.',
            'verified' => true,
            'customerExists' => false,
            'login_token' => '',
        ]);
        }
        
    }
}
