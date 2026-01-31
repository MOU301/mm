<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use App\Mail\ContactMail;

class OTPController extends Controller
{
public function requestOtp(Request $request)
{

    $request->validate([
        'name' => 'required',
        'email' => 'required|email',
        'password' => 'required',
    ]);

    if (User::where('email', $request->email)->exists()) {
        return response()->json(['message' => 'Email already registered']);
    }

    $otp = rand(10000, 99999);
    // Store data temporarily
    Session::put('pending_user', [
        'name' => $request->name,
        'email' => $request->email,
        'password' => bcrypt($request->password),
        'otp' => $otp,
        'expires' => now()->addMinutes(5),
        'is_verified' => false,
    ]);

    // Send OTP
    try{
        //  Mail::to($email)->send(new OTPMail($name, $otp));
        Mail::to($request->email)->queue(new ContactMail($request->name, $otp));
    //       Mail::raw("Your OTP is: $otp", function ($message) use ($request) {
    //     $message->to($request->email)->subject("Verify your email");
    // });
    return response()->json(['message' => 'success','otp'=>$otp]);

    }catch (\Exception $e) {
        // Optional: log the error
        Log::error('Failed to send OTP email: ' . $e->getMessage());

        return response()->json([
            'message' => '❌ Failed to send email. Please try again.',
            'error' => $e->getMessage()
        ], 500);
    }
  
}
public function verifyOtp(Request $request)
{
    $request->validate([
        'email' => 'required|email',
        'otp' => 'required',
    ]);

    $pendingUser = Session::get('pending_user');

    if (!$pendingUser) {
        return response()->json(['message' => 'No pending user found'], 400);
    }

    if ($pendingUser['email'] !== $request->email) {
        return response()->json(['message' => 'Email mismatch'], 400);
    }

    if ($pendingUser['otp'] != $request->otp) {
        return response()->json(['message' => 'Invalid OTP'], 400);
    }

    if (now()->greaterThan($pendingUser['expires'])) {
        return response()->json(['message' => 'OTP expired'], 400);
    }

    // Save user now that OTP is verified
    $user = User::create([
        'name' => $pendingUser['name'],
        'email' => $pendingUser['email'],
        'password' => $pendingUser['password'],
        'is_verified' => true,
    ]);

    // Clear session
    Session::forget('pending_user');

    return response()->json(['message' => 'success']);
}

// public function verifyOtp(Request $request)
// {
//     $request->validate([
//         'email' => 'required|email',
//         'otp' => 'required',
//     ]);

//     $user = User::where('email', $request->email)->first();

//     if (!$user || $user->otp !== $request->otp) {
//         return response()->json(['message' => 'Invalid OTP'], 400);
//     }

//     if (now()->greaterThan($user->otp_expires_at)) {
//         return response()->json(['message' => 'OTP expired'], 400);
//     }

//     $user->is_verified = true;
//     $user->otp = null;
//     $user->otp_expires_at = null;
//     $user->save();

//     return response()->json(['message' => 'success']);
// }
}
