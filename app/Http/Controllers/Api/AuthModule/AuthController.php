<?php

namespace App\Http\Controllers\Api\AuthModule;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Customer;
use App\Models\ShippingModule\ShipmentContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;


use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;


/**
 * This did not exist before — the frontend's src/api/auth.js has been
 * calling /login, /forgot-password, /logout this whole time with
 * nothing behind them. login() is real. forgotPassword() is a stub
 * (no email is actually sent — see comment inside). If Laravel Sanctum
 * isn't installed, login() falls back to returning the user with no
 * token, which means nothing is actually protecting your other routes
 * yet — see the note at the bottom of this file.
 */
class AuthController extends Controller
{
 
    public function login(Request $request)
{
    $validated = $request->validate([
        'email' => 'required|email',
        'password' => 'required|string',
    ]);

    $user = User::where('email', $validated['email'])->first();

    if (!$user || !Hash::check($validated['password'], $user->password)) {
        return response()->json([
            'message' => 'Invalid email or password.'
        ], 401);
    }

    $user->load('userType');

    // Create Sanctum token
    $token = $user->createToken('erp-token')->plainTextToken;

    return response()->json([
        'user' => $user,
        'token' => $token,
    ]);
}

public function mobileLogin(Request $request)
{
    $validated = $request->validate([
        'phone' => 'required|string',
        'password' => 'required|string',
    ]);

    $user = User::where('phone', $validated['phone'])->first();

    if (!$user || !Hash::check($validated['password'], $user->password)) {
        return response()->json([
            'message' => 'Invalid phone number or password.'
        ], 401);
    }

    $user->load('userType');

    $token = $user->createToken('devparcel-token')->plainTextToken;

    return response()->json([
        'user' => $user,
        'token' => $token,
    ]);
}    /**
     * STUB — validates the email format and always returns success
     * (so the frontend UI works end to end), but sends NO actual email.
     * A real version needs Laravel's password reset notification system
     * wired up (Password::sendResetLink()), which requires a mail
     * driver to be configured. Tell me when you're ready for that and
     * I'll build the real version — this is intentionally not it.
     */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        return response()->json(['message' => 'If an account exists for this email, a reset link has been sent.']);
    }

    public function logout(Request $request)
    {
        // With Sanctum: $request->user()->currentAccessToken()->delete();
        // Without it, there's no server-side session to destroy — this
        // just gives the frontend a clean 200 to clear its own state.
        return response()->json(['message' => 'Logged out.']);
    }

public function completeProfile(Request $request)
{
    
    $data = $request->validate([
        'fullName' => 'required|string|max:255',
        'mobile' => 'required|regex:/^[6-9][0-9]{9}$/',
        'email' => 'required|email|max:255|unique:users,email',
        'city' => 'required|string|max:255',
        'state' => 'required|string|max:255',
        'company' => 'nullable|string|max:255',
        'gstin' => 'nullable|string|max:15',
        'pincode' =>  'nullable|string|max:15',
        'billingAddress' => 'required|string|max:500',
    ]);
    $webUserTypeId = 4;

    if (!$webUserTypeId) {
        return response()->json([
            'message' => 'Web user type is not configured.'
        ], 500);
    }
         // 1. Check if email is being updated and belongs to someone else
    if (!empty($data['email'])) {
        $emailExists = User::where('email', $data['email'])
                           ->where('mobile', '!=', $data['mobile']) // Ignores their own account
                           ->exists();
                           
        if ($emailExists) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email already exists.'
            ], 422);
        }
    }
        $result = DB::transaction(function () use ($data, $webUserTypeId) {

        $user = User::updateOrCreate(
        ['mobile' => $data['mobile']], 
        [
            'name' => $data['fullName'],
            'email' => $data['email'],
            'mobile' => $data['mobile'],
            //'mobile' => 'required|regex:/^[6-9][0-9]{9}$/|unique:users,mobile',
            'password' => Hash::make('Password@123'), // Set a default password or generate one
            'user_type_id' => $webUserTypeId,
            'is_active' => 1,
        ]);

        $customer = ShipmentContact::create([
            'user_id' => $user->id,
            'name' => $data['company'] ?: $data['fullName'],
            'email' => $data['email'],
            'mobile' => $data['mobile'],
            'address' => $data['billingAddress'],
            'city' => $data['city'],
            'pincode' => $data['pincode'],
            'state' => $data['state'],
            'gstin' => $data['gstin'] ?? null,
        ]);

        return [
            'user' => $user,
            'customer' => $customer,
            //'login_token' => $token,
        ];
    });

    $token = $result['user']->createToken('devparcel-web')->plainTextToken;
    return response()->json([
        'message' => 'Registration successful.',
        'user' => $result['user'],
        'login_token' => $token,
        //'customer' => $result['customer'],
    ], 201);
}
}