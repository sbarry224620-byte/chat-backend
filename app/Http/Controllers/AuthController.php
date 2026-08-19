<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Inscription
    public function register(Request $request)
    {
        $fields = $request->validate([
            'last_name' => 'required|string',
            'first_name' => 'required|string',
            'birth_date' => 'required|date',
            'phone' => 'required|string|unique:users,phone',
            'email' => 'required|string|email|unique:users,email',
            'password' => 'required|string|confirmed',
        ]);

        $user = User::create([
            'last_name' => $fields['last_name'],
            'first_name' => $fields['first_name'],
            'birth_date' => $fields['birth_date'],
            'phone' => $fields['phone'],
            'email' => $fields['email'],
            'password' => Hash::make($fields['password']),
        ]);

        $token = $user->createToken('chat_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    // Connexion avec Téléphone et Mot de passe
    public function login(Request $request)
    {
        $fields = $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('phone', $fields['phone'])->first();

        if (!$user || !Hash::check($fields['password'], $user->password)) {
            return response()->json([
                'message' => 'Numéro de téléphone ou mot de passe incorrect'
            ], 401);
        }

        $token = $user->createToken('chat_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ], 200);
    }
    
    public function getUsers(Request $request)
    {
        // Retourne tous les utilisateurs sauf celui qui est actuellement connecté
        return \App\Models\User::where('id', '!=', $request->user()->id)->get();
    }

    public function getProfile(Request $request)
    {
        $user = $request->user();
        // Ajouter l'URL complète de la photo de profil
        if ($user->profile_photo) {
            $user->profile_photo_url = asset('storage/' . $user->profile_photo);
        } else {
            $user->profile_photo_url = null;
        }
        return response()->json($user);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'last_name' => 'required|string',
            'first_name' => 'required|string',
            'phone' => 'required|string|unique:users,phone,' . $user->id,
            'email' => 'required|string|email|unique:users,email,' . $user->id,
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data = [
            'last_name' => $request->last_name,
            'first_name' => $request->first_name,
            'phone' => $request->phone,
            'email' => $request->email,
        ];

        if ($request->hasFile('profile_photo')) {
            $path = $request->file('profile_photo')->store('profiles', 'public');
            $data['profile_photo'] = $path;
        }

        $user->update($data);

        if ($user->profile_photo) {
            $user->profile_photo_url = asset('storage/' . $user->profile_photo);
        }

        return response()->json([
            'message' => 'Profil mis à jour avec succès',
            'user' => $user,
        ], 200);
    }
}