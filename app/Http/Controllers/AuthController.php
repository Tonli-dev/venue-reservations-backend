<?php
namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{

    public function login(Request $request)
    {
        $user = User::where('email', $request->email)
            ->orWhere('username', $request->email)
            ->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['User with provided email/username does not exist'],
            ]);
        }

        if (! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['Provided password is incorrect'],
            ]);
        }

        $apiToken = $user->createToken('test')->plainTextToken;

        return [
            'data' => [
                'api_token' => $apiToken,
                'user'      => new UserResource($user),
            ],
        ];
    }

    public function userDetails(Request $request)
    {
        return new UserResource(auth()->user());
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
    }


}
