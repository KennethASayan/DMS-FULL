<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\DMS\Users;
use App\DMS\Logs;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class DmsAuthController extends Controller
{

    public function forgotpassword(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email|exists:pgsql_third.users,email',
            ]);

            $token = Str::random(64);
            $email = $request->email;

            Log::info('Password reset request initiated.', ['email' => $email]);

            DB::connection('pgsql_third')->table('password_resets')
                ->where('email', $email)
                ->delete();

            DB::connection('pgsql_third')->table('password_resets')->insert([
                'email' => $email,
                'token' => $token,
                'created_at' => Carbon::now()
            ]);

            Log::info('Reset token created.', ['email' => $email, 'token' => $token]);

            try {
                Mail::send('emails.forgot-password', ['token' => $token], function ($message) use ($email) {
                    $message->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                    $message->to($email);
                    $message->subject('Reset Password Notification');
                });

                Log::info('Password reset email sent successfully.', ['email' => $email]);
            } catch (\Exception $mailError) {
                Log::error('Mail sending failed.', [
                    'error' => $mailError->getMessage(),
                    'email' => $email,
                    'trace' => $mailError->getTraceAsString()
                ]);
                throw new \Exception('Failed to send password reset email: ' . $mailError->getMessage());
            }

            return response()->json([
                'message' => 'Password reset link has been sent to your email',
                'status' => 'success'
            ]);
        } catch (\Exception $e) {
            Log::error('Password reset error.', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Failed to process password reset request: ' . $e->getMessage(),
                'status' => 'error'
            ], 500);
        }
    }

    public function resetPasswords(Request $request)
    {
        try {
            $request->validate([
                'password' => 'required|string|min:6|confirmed',
                'password_confirmation' => 'required',
                'token' => 'required'
            ]);

            $resetRecord = DB::connection('pgsql_third')
                ->table('password_resets')
                ->where('token', $request->token)
                ->first();

            if (!$resetRecord) {
                Log::warning('Invalid password reset token submitted.', ['token' => $request->token]);
                return response()->json([
                    'message' => 'Invalid reset token',
                    'status' => 'error'
                ], 400);
            }

            if (Carbon::parse($resetRecord->created_at)->addMinutes(value: 5)->isPast()) {
                Log::warning('Expired password reset token submitted.', ['email' => $resetRecord->email]);
                return response()->json([
                    'message' => 'Reset link has expired',
                    'status' => 'error'
                ], 400);
            }

            $user = Users::where('email', $resetRecord->email)->first();
            if ($user) {
                $user->password = Hash::make($request->password);
                $user->save();
                Logs::create([
                    'user_id' => $user->user_id,
                    'action' => 'Password reset via token.',
                    'action_author' => $user->name,
                ]);

                Log::info('Password successfully reset via token.', ['user_id' => $user->user_id, 'email' => $user->email]);
            }


            DB::connection('pgsql_third')
                ->table('password_resets')
                ->where('token', $request->token)
                ->delete();

            return response()->json([
                'message' => 'Password has been reset successfully',
                'status' => 'success'
            ]);
        } catch (\Exception $e) {
            Log::error('Password reset error: ' . $e->getMessage(), ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'message' => 'Failed to reset password',
                'status' => 'error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle user login and generate a Sanctum token.
     */
    public function login(Request $request)
{
    try {
        $credentials = $request->validate([
            // NOTE: The validation key should match the input field name used for user identification.
            // Based on your code, this seems to be the 'department' field (which acts as a username).
            'department' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = Users::where('department', $credentials['department'])->first();
        $isPasswordCorrect = false;

        if ($user) {
            $password = $credentials['password'];
            $storedHash = $user->password;

            // 🎯 1. CHECK FOR PLAIN TEXT MATCH (FOR MIGRATION)
            if ($password === $storedHash) {
                // Password matches plain text stored in DB (Legacy Account)
                $isPasswordCorrect = true;

                // HASH AND SAVE THE NEW PASSWORD IMMEDIATELY
                $user->password = Hash::make($password);
                $user->save();
                Log::info('Login successful. Plain-text password was found and automatically hashed.', ['user_id' => $user->user_id]);

            }

            // 🎯 2. CHECK HASHED PASSWORD (For new/migrated accounts)
            // Use else if so we don't double-check if the plain text check succeeded.
            // Use Hash::check() for security, checking the provided password against the stored hash.
            elseif (Hash::check($password, $storedHash)) {
                $isPasswordCorrect = true;
                Log::info('Login successful. Hashed password verified.', ['user_id' => $user->user_id]);
            }
        }

        if (!$user || !$isPasswordCorrect) {
            Log::warning('Login failed: Invalid credentials.', ['department' => $credentials['department']]);
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        // Authentication succeeded
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'user' => $this->formatUserResponse($user),
            'token' => $token,
            'message' => 'Login successful'
        ]);
    } catch (\Exception $e) {
        Log::error('Login error: ' . $e->getMessage(), ['error' => $e->getMessage()]);
        return response()->json([
            'message' => 'Login failed',
            'error' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Log the user out by revoking their tokens.
     */
    public function logout(Request $request)
    {
        try {
            $user = $request->user();
            $user->tokens()->delete();

            Log::info('User logged out successfully.', ['user_id' => $user->user_id]);
            return response()->json(['message' => 'Logged out successfully']);
        } catch (\Exception $e) {
            Log::error('Logout error: ' . $e->getMessage(), ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Logout failed'], 500);
        }
    }

    public function me(Request $request)
    {
        try {
            Log::info('ME endpoint called.', ['user_id' => $request->user()->user_id ?? 'guest']);

            $user = $request->user();

            if (!$user) {
                Log::warning('ME endpoint: No authenticated user found.');
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $dbUser = Users::find($user->user_id);
            if (!$dbUser) {
                Log::warning('ME endpoint: User not found in database.', ['user_id' => $user->user_id]);
                return response()->json(['message' => 'User not found'], 404);
            }

            Log::info('ME endpoint: User authenticated successfully.', ['user_id' => $user->user_id, 'department' => $user->department]);

            return response()->json([
                'user' => $this->formatUserResponse($user),
                'message' => 'User data retrieved successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('ME endpoint error.', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'message' => 'Internal server error',
                'error' => config('app.debug') ? $e->getMessage() : 'Authentication failed'
            ], 500);
        }
    }

    // ⬅️ Add this new method to fetch and return logs.
    public function getSystemLogs()
    {
        try {
            $logs = Logs::orderBy('created_at', 'desc')->get();
            return response()->json($logs);
        } catch (\Exception $e) {
            Log::error('Error fetching system logs: ' . $e->getMessage(), ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to fetch system logs.'], 500);
        }
    }

    public function getAllUsers()
    {
        $users = Users::select(
            'user_id as id',
            'name',
            'department',
            'user_dept as division',
            'email',
            'status',
            'role'
        )
            ->orderBy('user_id', 'desc')
            ->get();

        Log::info('Admin accessed all users list.', ['user_id' => Auth::user()->user_id]);

        return response()->json($users->map(function ($user) {
            return [
                'id' => $user->id,
                'fullName' => $user->name,
                'name' => $user->department,
                'email' => $user->email,
                'division' => $user->division,
                'status' => $user->status ? 'Activated' : 'Deactivated',
                'role' => $user->role,
                'office' => [
                    'id' => $user->user_dept,
                    'name' => $user->division,
                    'code' => substr($user->division, 0, 3)
                ],
            ];
        }));
    }

    public function updateProfile(Request $request)
    {
        try {
            $user = $request->user();

            $validated = $request->validate([
                'fullName' => 'required|string',
                'email' => 'required|email|unique:pgsql_third.users,email,' . $user->user_id . ',user_id',
            ]);

            $oldEmail = $user->email;
            $oldName = $user->name;

            $user->name = $validated['fullName'];
            $user->email = $validated['email'];
            $user->save();

            Log::info('User profile updated.', [
                'user_id' => $user->user_id,
                'old_name' => $oldName,
                'new_name' => $user->name,
                'old_email' => $oldEmail,
                'new_email' => $user->email
            ]);

            return response()->json([
                'message' => 'Profile updated successfully',
                'user' => $this->formatUserResponse($user)
            ]);
        } catch (\Exception $e) {
            Log::error('Profile update error.', ['user_id' => $request->user()->user_id, 'error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Error updating profile',
                'error' => $e->getMessage()
            ], 422);
        }
    }

    public function createUser(Request $request)
    {
        try {
            $validated = $request->validate([
                'fullName' => 'required|string',
                'name' => 'required|string|unique:pgsql_third.users,department',
                'email' => 'required|email|unique:pgsql_third.users,email',
                'password' => 'required|string|min:6',
                'division' => 'required|string',
                'status' => 'required|in:Activated,Deactivated',
                'role' => 'required|string|in:admin,user,guest'
            ], [
                'name.unique' => 'This username is already taken',
                'email.unique' => 'This email address is already registered',
                'password.required' => 'Password is required',
                'password.min' => 'Password must be at least 6 characters'
            ]);

            $user = new Users();
            $user->name = $validated['fullName'];
            $user->department = $validated['name'];
            $user->email = $validated['email'];
            $user->password = Hash::make($validated['password']);
            $user->user_dept = $validated['division'];
            $user->status = $validated['status'] === 'Activated' ? 1 : 0;
            $user->role = $validated['role'];
            $user->save();

            Logs::create([
                'user_id' => Auth::id(),
                'action' => 'Created new user: ' . $user->name . ' with role ' . $user->role . '.',
                'action_author' => Auth::user()->name,
            ]);

            Log::info('New user created by admin.', ['admin_id' => Auth::user()->user_id, 'new_user_id' => $user->user_id, 'role' => $user->role]);

            return response()->json([
                'message' => 'User created successfully',
                'user' => $this->formatUserResponse($user)
            ], 201);
        } catch (ValidationException $e) {
            Log::warning('User creation validation failed.', ['admin_id' => Auth::user()->user_id, 'errors' => $e->errors()]);
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('User creation error: ' . $e->getMessage(), ['admin_id' => Auth::user()->user_id, 'error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Error creating user',
                'error' => $e->getMessage()
            ], 422);
        }
    }

    public function updateUser(Request $request, $id)
    {
        try {
            $user = Users::findOrFail($id);

            $validated = $request->validate([
                'fullName' => 'required|string',
                'name' => 'required|string|unique:pgsql_third.users,department,' . $id . ',user_id',
                'email' => 'required|email|unique:pgsql_third.users,email,' . $id . ',user_id',
                'division' => 'required|string',
                'status' => 'required|in:Activated,Deactivated',
                'password' => 'nullable|string|min:6',
                'role' => 'required|string|in:admin,user,guest'
            ]);

            $oldData = $user->only('name', 'department', 'email', 'user_dept', 'status', 'role');

            $user->name = $validated['fullName'];
            $user->department = $validated['name'];
            $user->email = $validated['email'];
            $user->user_dept = $validated['division'];
            $user->status = $validated['status'] === 'Activated' ? 1 : 0;
            $user->role = $validated['role'];

            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            $user->save();

            Logs::create([
                'user_id' => Auth::id(),
                'action' => 'Updated user: ' . $user->name,
                'action_author' => Auth::user()->name,
            ]);

            Log::info('User account updated by admin.', [
                'admin_id' => Auth::user()->user_id,
                'updated_user_id' => $user->user_id,
                'old_data' => $oldData,
                'new_data' => $user->only('name', 'department', 'email', 'user_dept', 'status', 'role')
            ]);

            return response()->json([
                'message' => 'User updated successfully',
                'type' => 'success',
                'user' => $this->formatUserResponse($user)
            ]);
        } catch (ValidationException $e) {
            Log::warning('User update validation failed.', ['admin_id' => Auth::user()->user_id, 'errors' => $e->errors()]);
            return response()->json([
                'message' => 'Validation failed',
                'type' => 'error',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('User update error: ' . $e->getMessage(), ['admin_id' => Auth::user()->user_id, 'error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Error updating user',
                'type' => 'error',
                'error' => $e->getMessage()
            ], 422);
        }
    }

    public function deleteUser($id)
    {
        try {
            $user = Users::findOrFail($id);
            $userName = $user->name;
            $user->delete();

            Logs::create([
                'user_id' => Auth::id(),
                'action' => 'Deleted user: ' . $userName,
                'action_author' => Auth::user()->name,
            ]);

            Log::info('User account deleted by admin.', ['admin_id' => Auth::user()->user_id, 'deleted_user_id' => $id, 'deleted_user_name' => $userName]);

            return response()->json([
                'message' => 'Success',
                'description' => "User '$userName' has been deleted successfully",
                'type' => 'success'
            ]);
        } catch (\Exception $e) {
            Log::error('User deletion error: ' . $e->getMessage(), ['admin_id' => Auth::user()->user_id, 'error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Error',
                'description' => 'Failed to delete user',
                'type' => 'error'
            ], 422);
        }
    }

    public function changePassword(Request $request)
    {
        try {
            $user = $request->user();

            $validated = $request->validate([
                'currentPassword' => 'required|string',
                'password' => 'required|string|min:6|confirmed',
            ]);

            if (!Hash::check($validated['currentPassword'], $user->password)) {
                Log::warning('Password change failed: Incorrect current password.', ['user_id' => $user->user_id]);
                return response()->json([
                    'message' => 'Current password is incorrect'
                ], 422);
            }

            $user->password = Hash::make($validated['password']);
            $user->save();

            Logs::create([
                'user_id' => $user->user_id,
                'action' => 'Changed own password.',
                'action_author' => $user->name,
            ]);

            Log::info('User changed their password successfully.', ['user_id' => $user->user_id]);

            return response()->json([
                'message' => 'Password changed successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Password change error: ' . $e->getMessage(), ['user_id' => $request->user()->user_id, 'error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Error changing password',
                'error' => $e->getMessage()
            ], 422);
        }
    }

    public function resetPassword($id)
    {
        try {
            $user = Users::findOrFail($id);
            $user->password = Hash::make('Windows7');
            $user->save();

            Logs::create([
                'user_id' => Auth::id(),
                'action' => 'Reset password for user: ' . $user->name,
                'action_author' => Auth::user()->name,
            ]);

            Log::info('Admin reset a user\'s password to default.', ['admin_id' => Auth::user()->user_id, 'reset_user_id' => $user->user_id]);

            return response()->json([
                'message' => 'Password reset successfully!',
                'type' => 'success',
                'description' => "Password has been reset to default"
            ]);
        } catch (\Exception $e) {
            Log::error('Password reset error: ' . $e->getMessage(), ['admin_id' => Auth::user()->user_id, 'error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Error resetting password',
                'type' => 'error',
                'description' => $e->getMessage()
            ], 422);
        }
    }

    private function formatUserResponse($user)
    {
        return [
            'id' => $user->user_id,
            'fullName' => $user->name,
            'name' => $user->department,
            'email' => $user->email,
            'division' => $user->user_dept,
            'status' => $user->status ? 'Activated' : 'Deactivated',
            'role' => $user->role,
            'office' => [
                'id' => $user->user_dept,
                'name' => $user->user_dept,
                'code' => substr($user->user_dept, 0, 3)
            ],
        ];
    }
}
