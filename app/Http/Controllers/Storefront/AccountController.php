<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Services\Shop\CustomerActivityLog;
use App\Support\Seo\SeoData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** The signed-in shopper's own area: profile and orders. */
class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('storefront.account.profile', [
            'customer' => $this->customer($request),
            'seo' => SeoData::make('My account', 'Your account.')->noindex(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $customer = $this->customer($request);
        $request->merge(['phone' => preg_replace('/\D/', '', (string) $request->input('phone'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
        ], ['phone.regex' => 'Enter a 10-digit Indian mobile number.']);

        $before = $customer->only(['name', 'phone']);
        $customer->update($data);
        $changed = array_keys(array_diff_assoc($customer->only(['name', 'phone']), $before));
        if ($changed) {
            CustomerActivityLog::record($customer, 'profile_updated', 'Changed their '.implode(' and ', $changed),
                null, collect($changed)->mapWithKeys(fn ($f) => [$f => [$before[$f], $customer->{$f}]])->all());
        }

        return back()->with('status', 'Your details are saved.');
    }

    public function password(Request $request): RedirectResponse
    {
        $customer = $this->customer($request);
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        if (! Hash::check($data['current_password'], $customer->password)) {
            return back()->withErrors(['current_password' => 'Your current password is not right.']);
        }
        $customer->forceFill(['password' => $data['password']])->save();
        CustomerActivityLog::record($customer, 'password_changed', 'Changed their password');

        return back()->with('status', 'Your password has been changed.');
    }

    public function orders(Request $request): View
    {
        $customer = $this->customer($request);

        return view('storefront.account.orders', [
            'customer' => $customer,
            'orders' => $customer->orders()->with('items')->where('status', '!=', Order::EXPIRED)->latest('id')->paginate(10),
            'seo' => SeoData::make('My orders', 'Your orders.')->noindex(),
        ]);
    }

    private function customer(Request $request): Customer
    {
        return $request->user('customer');
    }
}
