<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class OtpService
{
    public function send(User $user, string $purpose = 'email_verification'): OtpCode
    {
        // Reuse OTP aktif, kalau ada
        $otp = OtpCode::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$otp) {
            $otp = OtpCode::create([
                'user_id'    => $user->id,
                'purpose'    => $purpose,
                'code'       => str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT),
                'expires_at' => now()->addMinutes(10),
            ]);
        } else {
            // bump send_count jika resend
            $otp->increment('send_count');
        }

        Mail::to($user->email)->send(new OtpMail($user->name, $otp->code));

        return $otp;
    }

    public function consume(User $user, string $code, string $purpose = 'email_verification'): bool
    {
        $otp = OtpCode::where([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'code'    => $code,
        ])->first();

        if (!$otp || !$otp->isValid()) {
            return false;
        }

        $otp->update(['consumed_at' => now()]);
        return true;
    }
}
