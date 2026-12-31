<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function photo(Request $request): StreamedResponse
    {
        $path = $request->user()->photoPath();
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, 'photo.jpg', ['Cache-Control' => 'private, no-store', 'Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $emailChanged = $request->input('email') !== $user->email;
        $sensitive = $emailChanged || $request->filled('password');
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'email' => ['required', 'email', 'max:254', Rule::unique('users')->ignore($user)],
            'current_password' => $sensitive ? 'required|string|current_password' : 'nullable|string',
            'password' => 'nullable|string|min:10|max:72|confirmed',
            'photo' => 'nullable|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=3000,max_height=3000',
            'remove_photo' => 'sometimes|boolean|prohibits:photo',
        ]);
        $disk = Storage::disk('local');
        if ($request->hasFile('photo')) {
            $image = @imagecreatefromstring($request->file('photo')->get());
            if (! $image) {
                throw ValidationException::withMessages(['photo' => 'Choose a valid image.']);
            }
            $width = imagesx($image);
            $height = imagesy($image);
            $edge = min($width, $height);
            $avatar = imagecreatetruecolor(320, 320);
            imagefill($avatar, 0, 0, 0xFFFFFF);
            imagecopyresampled($avatar, $image, 0, 0, intdiv($width - $edge, 2), intdiv($height - $edge, 2), 320, 320, $edge, $edge);
            ob_start();
            imagejpeg($avatar, null, 90);
            $bytes = ob_get_clean();
            if (! $bytes || ! $disk->put($user->photoPath(), $bytes)) {
                throw ValidationException::withMessages(['photo' => 'Could not save the photo.']);
            }
        } elseif ($request->boolean('remove_photo') && ! $disk->delete($user->photoPath())) {
            throw ValidationException::withMessages(['photo' => 'Could not remove the photo.']);
        }
        DB::transaction(function () use ($user, $request, $data, $emailChanged, $sensitive): void {
            if ($sensitive) {
                DB::table('password_reset_tokens')->whereIn('email', [$user->email, $data['email']])->delete();
                DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
                $user->setRememberToken(Str::random(60));
            }
            if ($emailChanged) {
                $user->email_verified_at = null;
            }
            if ($request->filled('password')) {
                $user->password = $data['password'];
            }
            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->save();
        });
        if ($sensitive) {
            $request->session()->regenerate();
        }

        return redirect()->route('profile.edit')->with('ok', 'Profile updated successfully.');
    }
}
