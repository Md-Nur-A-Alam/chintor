<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesImageInput;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAnalyticsSettingsRequest;
use App\Services\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Settings → Analytics & SEO: Google Analytics ID and Search Console
 * verification. Swapping accounts later is just changing these two values.
 */
class AnalyticsSettingsController extends Controller
{
    use HandlesImageInput;

    public function edit(SiteSettings $settings): View
    {
        return view('admin.settings.analytics', ['analytics' => $settings->analytics()]);
    }

    public function update(UpdateAnalyticsSettingsRequest $request, SiteSettings $settings): RedirectResponse
    {
        $settings->updateAnalytics([
            ...$request->safe()->except(['share_image_file', 'share_image_url', 'share_image_remove']),
            'share_image_url' => $this->resolveImageUrl($request, 'share_image', $settings->analytics()['share_image_url']),
        ], $request->user()->id);

        return back()->with('status', 'অ্যানালিটিক্স সেটিং সেভ হয়েছে। ওয়েবসাইটে সাথে সাথে কার্যকর হবে।');
    }
}
