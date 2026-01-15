<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordResetController extends Controller
{
    /**
     * Send password reset link to email.
     */
    public function sendResetLink(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $request->email)->first();

        // Always return success to prevent email enumeration
        if (!$user) {
            return response()->json([
                'message' => 'Se o e-mail existir em nossa base, você receberá um link para redefinir sua senha.',
            ]);
        }

        // Delete any existing tokens for this user
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        // Generate new token
        $token = Str::random(64);

        // Store token
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make($token),
            'created_at' => now(),
        ]);

        // Send notification
        $user->notify(new ResetPasswordNotification($token));

        return response()->json([
            'message' => 'Se o e-mail existir em nossa base, você receberá um link para redefinir sua senha.',
        ]);
    }

    /**
     * Verify reset token is valid.
     */
    public function verifyToken(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (! $record) {
            return response()->json([
                'valid' => false,
                'message' => 'Token inválido ou expirado.',
            ], 400);
        }

        // Check if token matches
        if (! Hash::check($request->token, $record->token)) {
            return response()->json([
                'valid' => false,
                'message' => 'Token inválido ou expirado.',
            ], 400);
        }

        // Check if token is expired (60 minutes)
        $createdAt = \Carbon\Carbon::parse($record->created_at);
        if ($createdAt->addMinutes(60)->isPast()) {
            return response()->json([
                'valid' => false,
                'message' => 'Token expirado. Solicite um novo link.',
            ], 400);
        }

        return response()->json([
            'valid' => true,
            'message' => 'Token válido.',
        ]);
    }

    /**
     * Reset user password.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (! $record) {
            return response()->json([
                'message' => 'Token inválido ou expirado.',
            ], 400);
        }

        // Check if token matches
        if (! Hash::check($request->token, $record->token)) {
            return response()->json([
                'message' => 'Token inválido ou expirado.',
            ], 400);
        }

        // Check if token is expired (60 minutes)
        $createdAt = \Carbon\Carbon::parse($record->created_at);
        if ($createdAt->addMinutes(60)->isPast()) {
            return response()->json([
                'message' => 'Token expirado. Solicite um novo link.',
            ], 400);
        }

        // Find and update user
        $user = User::where('email', $request->email)->first();

        if (! $user) {
            return response()->json([
                'message' => 'Usuário não encontrado.',
            ], 404);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // Delete the token
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        // Revoke all existing tokens (logout from all devices)
        $user->tokens()->delete();

        return response()->json([
            'message' => 'Senha redefinida com sucesso.',
        ]);
    }
}