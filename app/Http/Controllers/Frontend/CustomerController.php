<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Setting;
use App\Services\CartHelper;
use Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;

class CustomerController extends Controller
{
    protected $redirectTo = '/cart';

    public function guard()
    {
        return Auth::guard('customer');
    }

    public function customerLogin()
    {
        $pageName = 'Login';
        return view('frontend/customer/login', ['pageName' => $pageName]);
    }

    public function customerRegistration()
    {
        $pageName = 'Login';
        return view('frontend/customer/registration', ['pageName' => $pageName]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');
        if (Auth::guard('customer')->attempt($credentials)) {
            $customer_info = Customer::where('email', $request->email)->first();
            session()->put('customer', $customer_info);
            return redirect()->route('checkout');
        }

        return redirect("customerlogin")->withInput($request->only('email', 'remember'))->withErrors('Login details are not valid');
    }

    public function storeCustomer(Request $request)
    {
        $this->validate($request, [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:customers'],
            'contact_no' => ['required', 'numeric'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $customer = Customer::create([
            'first_name' => $request->first_name,
            'last_name'  => $request->last_name,
            'email'      => $request->email,
            'contact_no' => $request->contact_no,
            'password'   => Hash::make($request->password),
            'address'    => $request->address,
            'post_code'  => $request->post_code,
        ]);

        session()->put('customer', $customer);

        return redirect()->route('checkout');
    }

    public function customerLogout(Request $request)
    {
        Auth::guard('customer')->logout();

        session()->forget('customer');

        return redirect('/');
    }

    public function customerDashboard()
    {
        $customerinfo = session()->get('customer');
        $customerOrderCount = $this->customerOrderCount($customerinfo->id);

        $pageName = 'CustomerDashboard';
        return view('customer/dashboard', ['pageName' => $pageName, 'customerOrderCount' => $customerOrderCount]);
    }

    public function customerBasicLogin()
    {
        $pageName = 'Login';
        return view('frontend/customer/basicLogin', ['pageName' => $pageName]);
    }

    public function basicLogin(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');
        if (Auth::guard('customer')->attempt($credentials)) {
            $customer_info = Customer::where('email', $request->email)->first();
            session()->put('customer', $customer_info);
            return redirect('/');
        }

        return redirect("/customer/login")->withInput($request->only('email', 'remember'))->withErrors('Login details are not valid');
    }

    public function orderList($status)
    {
        $customerinfo = session()->get('customer');
        if ($status == 'current') {
            $allOrders = Order::paid()->whereNotIn('status', ['completed', 'cancelled'])->where('customer_id', $customerinfo->id)->with('order_details', 'customer', 'order_details.product')->orderByDesc('id')->get();
            $pageName = 'customer_current_order';
        } else if ($status == 'completed') {
            $allOrders = Order::paid()->where('status', 'completed')->where('customer_id', $customerinfo->id)->with('order_details', 'customer', 'order_details.product')->orderByDesc('id')->get();
            $pageName = 'customer_completed_order';
        } else if ($status == 'cancelled') {
            $allOrders = Order::paid()->where('status', 'cancelled')->where('customer_id', $customerinfo->id)->with('order_details', 'customer', 'order_details.product')->orderByDesc('id')->get();
            $pageName = 'customer_cancelled_order';
        } else {
            abort(404);
        }

        $customerOrderCount = $this->customerOrderCount($customerinfo->id);

        return view('customer/order/list', ['pageName' => $pageName, 'allOrders' => $allOrders, 'customerOrderCount' => $customerOrderCount]);
    }

    public function customerOrderDetails($id)
    {
        $customerinfo = session()->get('customer');
        $customerOrderCount = $this->customerOrderCount($customerinfo->id);

        // A customer can only open their own orders.
        $orderData = Order::with('order_details.product', 'customer')
            ->where('id', $id)->where('customer_id', $customerinfo->id)->firstOrFail();
        $pageName = 'customer_order_details';

        return view('customer/order/details', ['pageName' => $pageName, 'orderData' => $orderData, 'customerOrderCount' => $customerOrderCount]);
    }

    protected function customerOrderCount($customerId)
    {
        $base = Order::paid()->where('customer_id', $customerId);

        return [
            'current' => (clone $base)->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'completed' => (clone $base)->where('status', 'completed')->count(),
            'cancelled' => (clone $base)->where('status', 'cancelled')->count(),
        ];
    }

    /** Small JSON used by the order page to refresh itself when the status changes. */
    public function orderStatus($id)
    {
        $customerinfo = session()->get('customer');
        $order = Order::where('id', $id)->where('customer_id', $customerinfo->id)->firstOrFail();

        return response()->json(['status' => $order->status, 'label' => $order->statusLabel()]);
    }

    /** Put the items of an old order back in the bag, at today's prices. */
    public function reorder($id)
    {
        $customerinfo = session()->get('customer');
        $order = Order::with('order_details')->where('id', $id)->where('customer_id', $customerinfo->id)->firstOrFail();

        if (!Setting::isShopOpen()) {
            return redirect()->route('cart.index')->withErrors(Setting::closedMessage());
        }

        $added = 0;
        $skipped = [];

        foreach ($order->order_details as $detail) {
            $product = Product::find($detail->product_id);
            $variation = $product ? ProductVariation::where('product_id', $product->id)->where('name', $detail->variation)->first() : null;

            if (!$product || !$product->isOrderable() || !$variation) {
                $skipped[] = $product ? $product->name : 'An item';
                continue;
            }

            Cart::add([
                'id' => CartHelper::nextId(),
                'name' => $product->name,
                'price' => $variation->price,
                'quantity' => $detail->quantity,
                'attributes' => [
                    'product_id' => $product->id,
                    'image' => $product->image,
                    'variation' => $detail->variation,
                    'flavour' => $detail->flavour,
                    'side' => $detail->side,
                    'sauce' => $detail->sauce,
                    'drink' => $detail->drink,
                    'removable' => $detail->removable,
                    'member' => null,
                ],
            ]);
            $added++;
        }

        $redirect = redirect()->route('cart.index');
        if (count($skipped)) {
            $redirect->withErrors('Not available right now: ' . implode(', ', array_unique($skipped)) . '.');
        }
        if ($added) {
            session()->flash('success', $added . ' item(s) added to your bag.');
        }

        return $redirect;
    }
}