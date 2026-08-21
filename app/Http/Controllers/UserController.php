<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\SecurityQuestion;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Session;

class UserController extends Controller
{
    public function store(Request $request)
    {
        $isAdmin = Auth::check() && Auth::user()->userRole === 'Admin';
        $isAjax = $request->expectsJson() || $request->is('api/*');

        // Define validation rules
        $rules = [
            'email' => 'required|email|unique:users,email|max:191',
            'username' => [
                'required',
                'unique:users,username',
                'max:30',
                $isAdmin ? 'string' : 'regex:/^[A-Za-z0-9]{2,}$/'
            ],
            'dob' => $isAdmin ? 'nullable|date|before:today' : 'required|date|before:today',
            'password' => 'required|min:6|confirmed|regex:/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&#]).*$/',
            'security_question' => 'required|string',
            'security_answers' => 'required|json',
        ];

        // Add userRole validation only for admin
        if ($isAdmin) {
            $rules['userRole'] = 'required|in:User,Admin';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            \Illuminate\Support\Facades\Log::error('Validation failed for user registration', [
                'errors' => $validator->errors(),
                'input' => $request->except(['password', 'password_confirmation'])
            ]);
            if ($isAjax) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Validate security_answers JSON format
        $securityAnswers = json_decode($request->security_answers, true);
        if (!is_array($securityAnswers) || !isset($securityAnswers['question']) || !isset($securityAnswers['answer']) || empty($securityAnswers['answer'])) {
            \Illuminate\Support\Facades\Log::error('Invalid security_answers format', [
                'security_answers' => $request->security_answers
            ]);
            if ($isAjax) {
                return response()->json([
                    'message' => 'Invalid security answer format',
                    'errors' => ['security_answers' => 'Security answer must have question and answer keys']
                ], 422);
            }
            return redirect()->back()->withErrors(['security_answers' => 'Invalid security answer format'])->withInput();
        }

        // Verify security question exists
        $securityQuestion = SecurityQuestion::where('question', $request->security_question)->first();
        if (!$securityQuestion) {
            \Illuminate\Support\Facades\Log::error('Invalid security question', [
                'security_question' => $request->security_question
            ]);
            if ($isAjax) {
                return response()->json([
                    'message' => 'Invalid security question',
                    'errors' => ['security_question' => 'The selected security question is invalid']
                ], 422);
            }
            return redirect()->back()->withErrors(['security_question' => 'Invalid security question'])->withInput();
        }

        // Ensure the security question matches the one in security_answers
        if ($securityAnswers['question'] !== $request->security_question) {
            \Illuminate\Support\Facades\Log::error('Security question mismatch', [
                'form_question' => $request->security_question,
                'answers_question' => $securityAnswers['question']
            ]);
            if ($isAjax) {
                return response()->json([
                    'message' => 'Security question mismatch',
                    'errors' => ['security_question' => 'Security question does not match the provided answer']
                ], 422);
            }
            return redirect()->back()->withErrors(['security_question' => 'Security question does not match the provided answer'])->withInput();
        }

        try {
            $user = User::create([
                'userRole' => $isAdmin ? $request->userRole : 'User',
                'email' => $request->email,
                'username' => $request->username,
                'password' => Hash::make($request->password),
                'dob' => $request->dob,
                'security_answers' => json_encode([
                    'question' => $securityAnswers['question'],
                    'answer' => trim($securityAnswers['answer'])
                ]),
            ]);

            \Illuminate\Support\Facades\Log::info('User created successfully', [
                'user_id' => $user->id,
                'email' => $user->email,
                'username' => $user->username
            ]);

            if ($isAjax) {
                return response()->json([
                    'message' => 'User created successfully',
                    'user' => $user
                ], 201);
            }

            Auth::login($user);
            return redirect()->route('home')->with('success', 'Registration successful!');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('User creation failed', [
                'error' => $e->getMessage(),
                'input' => $request->except(['password', 'password_confirmation'])
            ]);
            if ($isAjax) {
                return response()->json([
                    'message' => 'Failed to create user',
                    'error' => $e->getMessage()
                ], 500);
            }
            return redirect()->back()->with('error', 'Failed to create user: ' . $e->getMessage())->withInput();
        }
    }

    // The rest of the UserController methods remain unchanged
    public function index()
    {
        $users = User::all();
        // Exclude the password field from the response
        $users->transform(function ($user) {
            $user->password = '******';  // Mask password
            return $user;
        });

        return response()->json($users);
    }

    public function securityQuestions()
    {
        try {
            $questions = SecurityQuestion::all();
            return response()->json($questions);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to load security questions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $user = User::find($id);
            if (!$user) {
                return response()->json([
                    'message' => 'User not found'
                ], 404);
            }

            $rules = [
                'userRole' => 'required|in:User,Admin',
                'email' => 'required|email|unique:users,email,' . $id . '|max:191',
                'username' => 'required|string|unique:users,username,' . $id . '|max:30',
                'password' => 'nullable|string|min:6',
                'dob' => 'nullable|date',
                'security_answers' => 'nullable|json',
            ];

            if ($request->filled('password')) {
                $rules['password'] = 'nullable|string|min:6|confirmed';
            }

            $validatedData = $request->validate($rules);

            $user->userRole = $validatedData['userRole'];
            $user->email = $validatedData['email'];
            $user->username = $validatedData['username'];
            if (!empty($validatedData['password'])) {
                $user->password = bcrypt($validatedData['password']);
            }
            $user->dob = $validatedData['dob'];

            // Only update security_answers if provided
            if ($request->has('security_answers')) {
                $securityAnswers = json_decode($request->security_answers, true);
                if (!isset($securityAnswers['question']) || !isset($securityAnswers['answer']) || empty($securityAnswers['question']) || empty($securityAnswers['answer'])) {
                    return response()->json([
                        'message' => 'Invalid security answer format',
                        'errors' => ['security_answers' => 'Security answer must have question and answer keys']
                    ], 422);
                }
                $user->security_answers = json_encode([
                    'question' => $securityAnswers['question'],
                    'answer' => $securityAnswers['answer']
                ]);
            }

            $user->save();

            return response()->json([
                'message' => 'User account updated successfully',
                'user' => $user
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $user = User::find($id);
            if (!$user) {
                return response()->json([
                    'message' => "User's account not found"
                ], 404);
            }

            $user->delete();

            return response()->json([
                'message' => "User's account deleted successfully"
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function search(Request $request)
    {
        $query = $request->input('search_query');
        $users = User::where('id', $query)
            ->orWhere('username', 'LIKE', "%{$query}%")
            ->get();
        return response()->json($users);
    }

    public function showRegisterForm()
    {
        $securityQuestions = SecurityQuestion::all();
        return view('register', compact('securityQuestions'));
    }

    public function showForgotPasswordForm()
    {
        $securityQuestions = SecurityQuestion::all();
        return view('forgotpassword', compact('securityQuestions'));
    }

    public function showLoginForm()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username_or_email' => 'required',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $field = filter_var($request->username_or_email, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $credentials = [$field => $request->username_or_email, 'password' => $request->password];

        if (Auth::attempt($credentials, $request->has('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();
            if ($user->userRole === 'Admin') {
                return redirect()->route('admin.orders.index');
            } else {
                return redirect()->route('home');
            }
        }

        return redirect()->back()->with('error', 'Invalid credentials')->withInput();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|exists:users,username',
            'security_question' => 'required',
            'security_answer' => 'required',
            'password' => 'required|min:6|confirmed|regex:/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&#]).*$/',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $user = User::where('username', $request->username)->first();
        $securityAnswers = json_decode($user->security_answers, true);

        // Check if security_answers is valid and has the expected format
        if (!$securityAnswers || !isset($securityAnswers['question']) || !isset($securityAnswers['answer'])) {
            return redirect()->back()->with('error', 'No valid security answer set for this user')->withInput();
        }

        // Verify the security question and answer
        $securityQuestion = SecurityQuestion::where('question', $request->security_question)->first();
        if (!$securityQuestion) {
            return redirect()->back()->with('error', 'Invalid security question')->withInput();
        }

        if ($request->security_question !== $securityAnswers['question'] || $request->security_answer !== $securityAnswers['answer']) {
            return redirect()->back()->with('error', 'Invalid security question or answer')->withInput();
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return redirect()->route('login')->with('success', 'Password reset successful!');
    }
}