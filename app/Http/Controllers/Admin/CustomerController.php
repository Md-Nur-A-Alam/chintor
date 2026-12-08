<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerDevices;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Website customer accounts: who signed up, how complete their profile
 * is, how many orders they placed, switching an account off, and
 * unlocking one locked for signing in on too many devices.
 */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $phone = PhoneNumber::normalizeBangladeshMobile($search);

        $customers = User::query()
            ->where('type', User::TypeCustomer)
            ->withCount(['orders', 'examAttempts', 'devices'])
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

    /**
     * After the customer calls in: open the account again with an empty
     * device list, so they can sign in on up to the limit afresh.
     */
    public function unlockDevices(User $customer, CustomerDevices $devices): RedirectResponse
    {
        abort_unless($customer->isCustomer(), 404);

        $devices->unlock($customer);

        return back()->with('status', "{$customer->name}-এর অ্যাকাউন্ট আনলক হয়েছে। ডিভাইসের তালিকা খালি করা হয়েছে, এখন আবার লগইন করতে পারবেন।");
    }

    /**
     * Forgotten password: the customer calls, staff confirm who they are,
     * then give them this one-time password to sign in and change.
     */
    public function resetPassword(User $customer): RedirectResponse
    {
        abort_unless($customer->isCustomer(), 404);

        $temporary = (string) random_int(10000000, 99999999);
        $customer->forceFill(['password' => $temporary, 'remember_token' => Str::random(60)])->save();

        return back()->with('status', "{$customer->name}-এর নতুন অস্থায়ী পাসওয়ার্ড: {$temporary}। ফোনে জানিয়ে দিন এবং লগইন করে প্রোফাইল থেকে বদলে নিতে বলুন। (এটি আর দেখানো হবে না।)");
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
