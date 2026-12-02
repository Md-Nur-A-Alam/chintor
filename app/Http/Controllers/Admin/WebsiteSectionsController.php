<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SiteFeatures;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Settings → Website sections: show or hide whole parts of the public
 * website (course selling, free videos, Exam Arena). Nothing is deleted.
 */
class WebsiteSectionsController extends Controller
{
    public function edit(SiteFeatures $features): View
    {
        return view('admin.settings.website-sections', ['features' => $features->all()]);
    }

    public function update(Request $request, SiteFeatures $features): RedirectResponse
    {
        $request->validate([
            'features' => ['array'],
            'features.*' => ['boolean'],
        ]);

        $values = [];

        foreach (array_keys(SiteFeatures::FEATURES) as $feature) {
            $values[$feature] = $request->boolean("features.{$feature}");
        }

        $features->update($values, $request->user()->id);

        return back()->with('status', 'ওয়েবসাইটের অংশগুলো সেভ হয়েছে। সাথে সাথে কার্যকর।');
    }
}
