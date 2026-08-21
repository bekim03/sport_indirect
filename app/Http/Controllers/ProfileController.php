<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware('auth'); // Restrict all methods to authenticated users
    }

    /**
     * Retrieve the specific user's account
     */
    public function showProfile()
    {
        $userProfile = Auth::user();

        return view('profile', compact('userProfile'));
    }

    /**
     * Update the user's profile
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'username' => 'required|string|max:255',
        ]);

        if ($request->has('username')) {
            $user->username = $request->input('username');
        }

        $user->save();

        return view('profile', ['userProfile' => $user])->with('success', 'Profile updated successfully');
    }
}