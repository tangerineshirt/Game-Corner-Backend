<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function register(Request $req)
    {
        $data = $req->validate([
            'name'     => ['required', 'string', 'max:120'],
            'nim'      => ['required', 'string', 'max:30', 'unique:users,nim'],
            'email'    => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'nim'      => $data['nim'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $this->otp->send($user, 'email_verification');

        return response()->json([
            'message' => 'Registrasi berhasil. OTP dikirim ke email untuk verifikasi.',
        ], 201);
    }

    public function verifyEmail(Request $req)
    {
        $data = $req->validate([
            'email' => ['required', 'email', Rule::exists('users', 'email')],
            'code'  => ['required', 'digits:6'],
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();

        if (!$this->otp->consume($user, $data['code'], 'email_verification')) {
            return response()->json(['message' => 'OTP tidak valid atau kadaluarsa'], 422);
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        return response()->json(['message' => 'Email terverifikasi. Silakan login.']);
    }

    public function resendOtp(Request $req)
    {
        $data = $req->validate([
            'email' => ['required', 'email', Rule::exists('users', 'email')],
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();
        $this->otp->send($user, 'email_verification');

        return response()->json(['message' => 'OTP baru sudah dikirim.']);
    }

    public function login(Request $req)
    {
        $data = $req->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Kredensial salah'], 401);
        }
        if (is_null($user->email_verified_at)) {
            return response()->json(['message' => 'Email belum diverifikasi'], 403);
        }

        // Token Sanctum
        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                'name' => $user->name,
                'nim'  => $user->nim,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function logout(Request $req)
    {
        $req->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout berhasil']);
    }
}
