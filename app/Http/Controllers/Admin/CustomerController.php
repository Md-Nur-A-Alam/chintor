<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Website customer accounts: who signed up, how complete their profile
 * is, how many orders they placed, and switching an account off.
 */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $phone = PhoneNumber::normalizeBangladeshMobile($search);

        $customers = User::query()
            ->where('type', User::TypeCustomer)
            ->withCount(['orders', 'examAttempts'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search, $phone): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', '%'.($phone ?? $search).'%');
            }))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.customers.index', compact('customers', 'search'));
    }

    public function update(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->isCustomer(), 404);

        $customer->forceFill(['is_active' => $request->boolean('is_active')])->save();

        return back()->with('status', $customer->is_active
            ? "{$customer->name}-এর অ্যাকাউন্ট চালু করা হয়েছে।"
            : "{$customer->name}-এর অ্যাকাউন্ট বন্ধ করা হয়েছে। তিনি আর লগইন করতে পারবেন না।");
    }
}
