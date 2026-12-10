<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Services\Media\MediaStorage;
use App\Services\Media\MediaStorageException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', ['user' => $request->user()->load('roles')]);
    }

    public function update(UpdateProfileRequest $request, MediaStorage $media): RedirectResponse
    {
        $user = $request->user();
        $user->fill(Arr::except($request->validated(), ['avatar', 'remove_avatar']));

        if ($request->boolean('remove_avatar')) {
            $user->avatar_url = null;
        }

        if ($request->hasFile('avatar')) {
            try {
                $user->avatar_url = $media->upload($request->file('avatar'), 'avatars', $user->id)->url;
            } catch (MediaStorageException $exception) {
                throw ValidationException::withMessages(['avatar' => $exception->getMessage()]);
            }
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return back()->with('status', 'প্রোফাইল আপডেট হয়েছে।');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::min(8)],
        ], attributes: [
            'current_password' => 'বর্তমান পাসওয়ার্ড',
            'password' => 'নতুন পাসওয়ার্ড',
        ]);

        $request->user()->forceFill(['password' => $validated['password']])->save();

        return back()->with('status', 'পাসওয়ার্ড বদলানো হয়েছে।');
    }
}
