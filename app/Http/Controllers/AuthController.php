<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserStats;
use App\Mail\PasswordResetMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * POST /api/auth/register
     */
    public function register(Request $request)
    {
        try {
            $validated = $request->validate([
                'name'     => 'required|string|max:255',
                'email'    => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:8',
            ]);

            $user = User::create([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => 'user',
                'status'   => 'active',
            ]);

            // Bootstrap gamification stats
            UserStats::forUser((string) $user->_id);

            $token = $user->createToken('access_token')->plainTextToken;

            return response()->json([
                'message'       => 'User registered successfully',
                'user'          => $this->formatUser($user),
                'access_token'  => $token,
                'refresh_token' => $token, // Sanctum uses same token; alias for frontend
                'token_type'    => 'Bearer',
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation error',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Registration error: ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all()
            ]);
            return response()->json([
                'message' => 'Registration failed',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/auth/login
     */
    public function login(Request $request)
    {
        try {
            $validated = $request->validate([
                'email'    => 'required|email',
                'password' => 'required|string',
            ]);

            $user = User::where('email', $validated['email'])->first();

            if (!$user || !Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'message' => 'Invalid credentials',
                ], 401);
            }

            if (!$user->isActive()) {
                return response()->json([
                    'message' => 'This account has been suspended.',
                    'code' => 'account_suspended',
                ], 403);
            }

            // Revoke previous tokens
            $user->tokens()->delete();

            $token = $user->createToken('access_token')->plainTextToken;

            return response()->json([
                'message'       => 'Login successful',
                'user'          => $this->formatUser($user),
                'access_token'  => $token,
                'refresh_token' => $token,
                'token_type'    => 'Bearer',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation error',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Login failed',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    /**
     * GET /api/auth/me
     */
    public function me(Request $request)
    {
        return response()->json($this->formatUser($request->user()));
    }

    /**
     * POST /api/auth/refresh
     */
    public function refresh(Request $request)
    {
        // With Sanctum, we just issue a new token
        try {
            $user = $request->user();
            if (!$user) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }
            $user->tokens()->delete();
            $token = $user->createToken('access_token')->plainTextToken;

            return response()->json([
                'access_token'  => $token,
                'refresh_token' => $token,
                'token_type'    => 'Bearer',
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Token refresh failed'], 401);
        }
    }

    /**
     * POST /api/auth/forgot-password
     */
    public function forgotPassword(Request $request)
    {
        try {
            $validated = $request->validate([
                'email' => 'required|email|exists:users,email',
            ]);

            $user = User::where('email', $validated['email'])->first();

            $token = Str::random(60);

            Cache::put('password_reset_' . $user->email, $token, now()->addMinutes(60));

            $frontendUrl = $this->frontendUrl();
            $resetLink = $frontendUrl . '/reset-password?' . http_build_query([
                'token' => $token,
                'email' => $user->email,
            ], '', '&', PHP_QUERY_RFC3986);
            $appName = config('app.name', 'NextStep');
            $expiresAt = now()->addMinutes(60)->toDayDateTimeString();

            $textBody = "Hi {$user->name},\n\n"
                . "We received a request to reset the password for your {$appName} account.\n\n"
                . "Open the link below to choose a new password:\n{$resetLink}\n\n"
                . "This link expires on {$expiresAt}.\n\n"
                . "If you did not request a password reset, you can safely ignore this email "
                . "and your current password will continue to work.\n\n"
                . "Regards,\nThe {$appName} Team";

            $htmlBody = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.6;color:#1f2937;max-width:560px;">'
                . '<h2 style="margin:0 0 16px;font-size:20px;color:#111827;">Reset your ' . htmlspecialchars($appName) . ' password</h2>'
                . '<p>Hi ' . htmlspecialchars($user->name) . ',</p>'
                . '<p>We received a request to reset the password for your ' . htmlspecialchars($appName) . ' account.</p>'
                . '<p><a href="' . htmlspecialchars($resetLink) . '" style="display:inline-block;background:#2563eb;color:#ffffff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:600;">Reset my password</a></p>'
                . '<p style="font-size:13px;color:#6b7280;">Or paste this link into your browser:<br>'
                . '<a href="' . htmlspecialchars($resetLink) . '">' . htmlspecialchars($resetLink) . '</a></p>'
                . '<p style="font-size:13px;color:#6b7280;">This link expires on ' . htmlspecialchars($expiresAt) . '.</p>'
                . '<p style="font-size:13px;color:#6b7280;">If you did not request a password reset, you can safely ignore this email and your current password will continue to work.</p>'
                . '<p>Regards,<br>The ' . htmlspecialchars($appName) . ' Team</p>'
                . '</div>';

            Mail::to($user->email)->queue(new PasswordResetMail($textBody, $htmlBody, $appName));

            return response()->json([
                'message' => 'If an account exists for that email, password reset instructions will arrive shortly.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation error',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Forgot password error: ' . $e->getMessage(), [
                'exception' => $e,
                'request'   => $request->all(),
            ]);
            return response()->json([
                'message' => 'Failed to send reset link',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/auth/reset-password
     */
    public function resetPassword(Request $request)
    {
        try {
            $validated = $request->validate([
                'email'    => 'required|email',
                'token'    => 'required|string',
                'password' => 'required|string|min:8|confirmed',
            ]);

            $cachedToken = Cache::get('password_reset_' . $validated['email']);

            if (!$cachedToken || $cachedToken !== $validated['token']) {
                return response()->json([
                    'message' => 'Invalid or expired reset token.',
                ], 400);
            }

            $user = User::where('email', $validated['email'])->first();

            if (!$user) {
                return response()->json([
                    'message' => 'User not found.',
                ], 404);
            }

            $user->password = Hash::make($validated['password']);
            $user->save();

            Cache::forget('password_reset_' . $validated['email']);

            return response()->json([
                'message' => 'Password has been reset successfully.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation error',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Reset password error: ' . $e->getMessage(), [
                'exception' => $e,
                'request'   => $request->all(),
            ]);
            return response()->json([
                'message' => 'Failed to reset password',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/auth/google
     */
    public function googleRedirect()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    /**
     * GET /api/auth/google/callback
     */
    public function googleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
            
            $user = User::where('email', $googleUser->getEmail())->first();

            if (!$user) {
                // Create user if doesn't exist
                $user = User::create([
                    'name'      => $googleUser->getName(),
                    'email'     => $googleUser->getEmail(),
                    'password'  => Hash::make(\Illuminate\Support\Str::random(16)),
                    'role'      => 'user',
                    'avatar'    => $googleUser->getAvatar(),
                    'google_id' => $googleUser->getId(),
                ]);
                
                // Bootstrap gamification stats
                UserStats::forUser((string) $user->_id);
            }

            $token = $user->createToken('access_token')->plainTextToken;

            // Redirect back to frontend with token
            $frontendUrl = $this->frontendUrl();
            $callbackQuery = http_build_query([
                'token' => $token,
                'refresh_token' => $token,
            ], '', '&', PHP_QUERY_RFC3986);

            return redirect()->to($frontendUrl . '/auth/google/callback?' . $callbackQuery);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Google Auth callback error: ' . $e->getMessage());
            return redirect()->to($this->frontendUrl() . '/login?error=google_failed');
        }
    }

    // -------------------------------------------------------

    private function frontendUrl(): string
    {
        $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');
        $frontendHost = parse_url($frontendUrl, PHP_URL_HOST);

        if (app()->environment('production') && (
            $frontendUrl === ''
            || in_array($frontendHost, ['localhost', '127.0.0.1', '::1'], true)
        )) {
            return 'https://nextstepai-frontend-4n65.vercel.app';
        }

        return $frontendUrl;
    }

    private function formatUser(User $user): array
    {
        return [
            'id'     => (string) $user->_id,
            'name'   => $user->name,
            'email'  => $user->email,
            'role'   => $user->role ?? 'user',
            'status' => $user->status ?? 'active',
            'avatar' => $user->avatar ?? null,
        ];
    }
}
