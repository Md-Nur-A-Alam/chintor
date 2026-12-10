<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCouponRequest;
use App\Models\Book;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Promo codes. They are never shown on the website: staff share them
 * through ads, referrals and messages.
 */
class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->withCount('redemptions')->withSum('redemptions', 'discount_amount')->latest('id')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('admin.coupons.form', ['coupon' => new Coupon(['type' => Coupon::Fixed, 'is_active' => true]), 'books' => $this->books()]);
    }

    public function store(SaveCouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::create($request->attributesForModel());
        $coupon->books()->sync($request->bookIds());

        return redirect()->route('admin.coupons.index')->with('status', 'কুপন তৈরি হয়েছে।');
    }

    public function edit(Coupon $coupon): View
    {
        $coupon->loadCount('redemptions')->load('books');

        return view('admin.coupons.form', ['coupon' => $coupon, 'books' => $this->books()]);
    }

    public function update(SaveCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->attributesForModel());
        $coupon->books()->sync($request->bookIds());

        return redirect()->route('admin.coupons.index')->with('status', 'কুপন আপডেট হয়েছে।');
    }

    /**
     * A coupon that was used is only switched off, so past orders keep their record.
     */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        if ($coupon->redemptions()->exists()) {
            $coupon->update(['is_active' => false]);

            return redirect()->route('admin.coupons.index')->with('status', 'কুপনটি ব্যবহার হয়েছে, তাই মোছা হয়নি। বন্ধ করে দেওয়া হয়েছে।');
        }

        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('status', 'কুপন মুছে ফেলা হয়েছে।');
    }

    /**
     * @return array<int, string>
     */
    private function books(): array
    {
        return Book::query()->orderBy('id')->get()->mapWithKeys(fn (Book $book): array => [$book->id => $book->translate('title', 'bn')])->all();
    }
}
