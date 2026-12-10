<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesImageInput;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateChatButtonSettingsRequest;
use App\Services\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Settings → Chat button: the floating WhatsApp button on the website.
 */
class ChatButtonSettingsController extends Controller
{
    use HandlesImageInput;

    public function edit(SiteSettings $settings): View
    {
        return view('admin.settings.chat-button', ['chat' => $settings->chatButton(), 'contact' => $settings->contact()]);
    }

    public function update(UpdateChatButtonSettingsRequest $request, SiteSettings $settings): RedirectResponse
    {
        $current = $settings->chatButton();

        $settings->updateChatButton([
            ...$request->safe()->except(['icon_file', 'icon_url', 'icon_remove']),
            'icon_url' => $this->resolveImageUrl($request, 'icon', $current['icon_url']),
        ], $request->user()->id);

        return back()->with('status', 'চ্যাট বাটনের সেটিং সেভ হয়েছে। ওয়েবসাইটে সাথে সাথে দেখাবে।');
    }
}
