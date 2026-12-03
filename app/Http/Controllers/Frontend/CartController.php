<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\Product;
use App\Models\ProductDrink;
use App\Models\ProductFlavour;
use App\Models\ProductSauce;
use App\Models\ProductSide;
use App\Models\ProductVariation;
use App\Models\Setting;
use App\Services\CartHelper;
use App\Services\OrderPayment;
use App\Services\OrderPricing;
use Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CartController extends Controller
{
    public function index()
    {
        $pageName = 'cart';
        $cartItems = Cart::getContent();

        return view('frontend/cart', [
            'pageName' => $pageName,
            'cartItems' => $cartItems,
            'shopOpen' => Setting::isShopOpen(),
        ]);
    }

    public function create()
    {
    }

    public function store(Request $request)
    {
    }

    public function show($id)
    {
    }

    public function edit($id)
    {
    }

    public function update(Request $request, $id)
    {
    }

    public function destroy($id)
    {
        Cart::remove($id);
        session()->flash('success', 'Item Cart Remove Successfully !');

        return redirect()->route('cart.index');
    }

    public function updateCart(Request $request)
    {
        Cart::update($request->id, [
            'quantity' => ['relative' => false, 'value' => $request->quantity],
        ]);

        session()->flash('success', 'Item Cart is Updated Successfully !');

        return redirect()->route('cart.index');
    }

    public function updateProductCart($id, $quantity)
    {
        $quantity = max(1, (int) $quantity);
        Cart::update($id, [
            'quantity' => ['relative' => false, 'value' => $quantity],
        ]);

        return response()->json(['success' => true, 'id' => $id, 'message' => 'Successfully Added']);
    }

    public function clearAllCart()
    {
        Cart::clear();
        session()->flash('success', 'All Item Cart Clear Successfully !');

        return redirect()->route('cart.index');
    }

    public function addToCart(Request $request, $id)
    {
        // Shop hours + stock checks
        if (!Setting::isShopOpen()) {
            return response()->json(['errors' => ['variation' => [Setting::closedMessage()]]], 422);
        }

        $product = Product::find($id);
        if (!$product || !$product->isOrderable()) {
            return response()->json(['errors' => ['variation' => ['Sorry, this item is sold out right now.']]], 422);
        }

        //////validation start
        $productFlavourCount = ProductFlavour::where('product_id', $id)->count();
        $productDrinkCount = ProductDrink::where('product_id', $id)->count();
        $productSauceCount = ProductSauce::where('product_id', $id)->count();
        $productSideCount = ProductSide::where('product_id', $id)->count();

        $validationParameters = ['variation' => 'required', 'quantity' => 'required|integer|min:1|max:50'];

        if ($productFlavourCount > 0) {
            $validationParameters['flavour'] = 'required';
        }
        if ($productSideCount > 0) {
            $validationParameters['side'] = 'required';
        }
        if ($productSauceCount > 0) {
            $validationParameters['sauce'] = 'required';
        }

        $variationInfo = null;
        if ($request->variation != '') {
            $variationInfo = ProductVariation::where('product_id', $id)->where('name', $request->variation)->first();
            if ($variationInfo && $productDrinkCount > 0 && $variationInfo->type == 'meal') {
                $validationParameters['drink'] = 'required';
            }
        }
        $request->validate($validationParameters);

        if (!$variationInfo) {
            return response()->json(['errors' => ['variation' => ['Please choose a size.']]], 422);
        }
        //////validation ends

        $selectedRemovablesString = implode(', ', (array) $request->removables);

        $cartItems = Cart::getContent();
        $oldProductUniqueId = null;
        foreach ($cartItems as $key => $item) {
            if (
                $id == $item['attributes']['product_id'] && $request->variation == $item['attributes']['variation']
                && $request->flavour == $item['attributes']['flavour'] && $request->side == $item['attributes']['side']
                && $request->sauce == $item['attributes']['sauce'] && $request->drink == $item['attributes']['drink']
                && $selectedRemovablesString == $item['attributes']['removable'] && empty($item['attributes']['member'])
            ) {
                $oldProductUniqueId = $key;
            }
        }

        if ($oldProductUniqueId === null) {
            Cart::add([
                'id' => CartHelper::nextId(),
                'name' => $product->name,
                'price' => $variationInfo->price,
                'quantity' => (int) $request->quantity,
                'attributes' => [
                    'product_id' => $id,
                    'image' => $product->image,
                    'variation' => $request->variation,
                    'flavour' => $request->flavour,
                    'side' => $request->side,
                    'sauce' => $request->sauce,
                    'drink' => $request->drink,
                    'removable' => $selectedRemovablesString,
                    'member' => null,
                ],
            ]);
        } else {
            Cart::update($oldProductUniqueId, [
                'quantity' => ['relative' => true, 'value' => (int) $request->quantity],
            ]);
        }

        return response()->json([
            'oldOrNew' => $oldProductUniqueId === null ? 'new' : 'old',
            'success' => true,
            'id' => $id,
            'cqty' => Cart::getContent()->count(),
            'message' => 'Successfully Added',
        ]);
    }

    public function checkout()
    {
        $pageName = 'cart';
        $cartItems = Cart::getContent();
        if (count($cartItems) == 0) {
            return redirect()->route('cart.index');
        }

        if (!Setting::isShopOpen()) {
            return redirect()->route('cart.index')->withErrors(Setting::closedMessage());
        }

        $customerinfo = session()->get('customer');
        if (empty($customerinfo)) {
            return redirect()->route('customer.login');
        }

        $method = old('delivery_method', 'Pickup');
        $quote = OrderPricing::quote($cartItems, $method, old('post_code', $customerinfo->post_code), session('promo_code'));

        return view('frontend/checkout', [
            'pageName' => $pageName,
            'cartItems' => $cartItems,
            'customer' => $customerinfo,
            'quote' => $quote,
            'deliveryAvailable' => DeliveryZone::deliveryAvailable(),
        ]);
    }

    /** Live price check for the checkout page (delivery postcode + promo code). */
    public function quote(Request $request)
    {
        $cartItems = Cart::getContent();

        if ($request->has('promo_code')) {
            $code = strtoupper(trim((string) $request->promo_code));
            if ($code === '') {
                session()->forget('promo_code');
            } else {
                session()->put('promo_code', $code);
            }
        }

        $quote = OrderPricing::quote($cartItems, $request->get('delivery_method', 'Pickup'), $request->get('post_code'), session('promo_code'));

        // Do not keep a code that cannot be used.
        if ($quote['promo_error']) {
            session()->forget('promo_code');
        }

        return response()->json(OrderPricing::toJson($quote));
    }

    public function paymentProcess(Request $request)
    {
        $rules = ['delivery_method' => 'required|in:Pickup,Delivery'];
        if ($request->delivery_method == 'Delivery') {
            $rules['address'] = 'required|max:500';
            $rules['post_code'] = 'required|max:12';
        }
        $this->validate($request, $rules);

        if (!Setting::isShopOpen()) {
            return redirect()->route('cart.index')->withErrors(Setting::closedMessage());
        }

        $customerinfo = session()->get('customer');
        if (empty($customerinfo)) {
            return redirect()->route('customer.login');
        }

        $products = Cart::getContent();
        if (count($products) == 0) {
            return redirect()->route('cart.index');
        }

        // Re-check stock at payment time.
        foreach ($products as $item) {
            $product = Product::find($item->attributes['product_id']);
            if (!$product || !$product->isOrderable()) {
                return redirect()->route('cart.index')->withErrors($item->name . ' is sold out. Please remove it to continue.');
            }
        }

        $quote = OrderPricing::quote($products, $request->delivery_method, $request->post_code, session('promo_code'));
        if ($quote['delivery_error']) {
            return redirect()->route('checkout')->withInput()->withErrors(['post_code' => $quote['delivery_error']]);
        }

        // 1) Save the order first as "awaiting payment". It only reaches the kitchen once Stripe confirms payment.
        $order = DB::transaction(function () use ($request, $customerinfo, $products, $quote) {
            $order = new Order();
            $order->payment_status = 'unpaid';
            $order->status = 'awaiting_payment';
            $order->customer_id = $customerinfo->id;
            $order->total_price = $quote['subtotal'];
            $order->delivery_charge = $quote['delivery_charge'];
            $order->discount = $quote['discount'];
            $order->promo_code = $quote['promo'] ? $quote['promo']->code : null;
            $order->delivery_method = $request->delivery_method;
            $order->address = $request->delivery_method == 'Delivery' ? $request->address : 'N/A';
            $order->post_code = $request->delivery_method == 'Delivery' ? $quote['post_code'] : null;
            // Only link the group if the bag really holds group items.
            $hasGroupItems = $products->contains(function ($item) {
                return !empty($item->attributes['member']);
            });
            $order->group_order_id = $hasGroupItems ? session('group_order_id') : null;
            $order->date = date('Y-m-d');
            $order->session_id = 'pending';
            $order->save();

            foreach ($products as $item) {
                OrderDetails::create([
                    'order_id' => $order->id,
                    'product_id' => $item->attributes['product_id'],
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'variation' => $item->attributes['variation'],
                    'flavour' => $item->attributes['flavour'],
                    'side' => $item->attributes['side'],
                    'sauce' => $item->attributes['sauce'],
                    'drink' => $item->attributes['drink'],
                    'removable' => $item->attributes['removable'],
                    'member_name' => $item->attributes['member'] ?? null,
                ]);
            }

            return $order;
        });

        // 2) Stripe checkout
        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET_KEY'));

        $lineItems = [];
        foreach ($products as $item) {
            $name = $item->name;
            if (!empty($item->attributes['member'])) {
                $name .= ' (' . $item->attributes['member'] . ')';
            }
            $lineItems[] = [
                'price_data' => [
                    'currency' => 'gbp',
                    'product_data' => ['name' => $name],
                    'unit_amount' => (int) round($item->price * 100),
                ],
                'quantity' => (int) $item->quantity,
            ];
        }

        $sessionData = [
            'line_items' => $lineItems,
            'mode' => 'payment',
            'client_reference_id' => (string) $order->id,
            'metadata' => ['order_id' => $order->id],
            'shipping_options' => [[
                'shipping_rate_data' => [
                    'type' => 'fixed_amount',
                    'fixed_amount' => ['amount' => (int) round($quote['delivery_charge'] * 100), 'currency' => 'gbp'],
                    'display_name' => $request->delivery_method == 'Delivery' ? 'Delivery' : 'Pickup',
                ],
            ]],
            'success_url' => route('checkout.success', [], true) . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel', [], true),
        ];

        if (!empty($customerinfo->email)) {
            $sessionData['customer_email'] = $customerinfo->email;
        }

        try {
            if ($quote['discount'] > 0) {
                $coupon = \Stripe\Coupon::create([
                    'amount_off' => (int) round($quote['discount'] * 100),
                    'currency' => 'gbp',
                    'duration' => 'once',
                    'max_redemptions' => 1,
                    'name' => 'Promo ' . $order->promo_code,
                ]);
                $sessionData['discounts'] = [['coupon' => $coupon->id]];
            }

            $session = \Stripe\Checkout\Session::create($sessionData);
        } catch (\Throwable $e) {
            Log::error('Stripe session failed: ' . $e->getMessage());
            $order->status = 'cancelled';
            $order->save();

            return redirect()->route('checkout')->withErrors('Payment could not be started. Please try again.');
        }

        $order->session_id = $session->id;
        $order->save();

        return redirect($session->url);
    }

    public function success(Request $request)
    {
        $sessionId = $request->get('session_id');
        $order = $sessionId ? Order::where('session_id', $sessionId)->first() : null;

        if (!$order) {
            return redirect()->route('cart.index')->withErrors('We could not find your order. If you were charged, please call us.');
        }

        try {
            \Stripe\Stripe::setApiKey(env('STRIPE_SECRET_KEY'));
            $session = \Stripe\Checkout\Session::retrieve($sessionId);

            if ($session->payment_status !== 'paid') {
                return redirect()->route('checkout')->withErrors('Your payment is not complete yet.');
            }

            OrderPayment::markPaid($order);
        } catch (\Throwable $e) {
            Log::error('Stripe success check failed: ' . $e->getMessage());

            return redirect()->route('cart.index')->withErrors('We could not confirm your payment. Please contact us.');
        }

        Cart::clear();
        session()->forget(['promo_code', 'group_order_id']);
        session()->put('last_order_id', $order->id);

        return redirect()->route('cart.order.confirm');
    }

    public function cancel()
    {
        return redirect()->route('checkout')->withErrors('You Have cancel Your Payment');
    }

    /** Stripe calls this even if the customer closes the browser after paying. */
    public function webhook(Request $request)
    {
        $endpointSecret = env('STRIPE_WEBHOOK_SECRET');
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');

        try {
            $event = \Stripe\Webhook::constructEvent($payload, $sigHeader, $endpointSecret);
        } catch (\UnexpectedValueException $e) {
            return response('Invalid payload', 400);
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            return response('Invalid signature', 400);
        }

        if (in_array($event->type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'])) {
            $session = $event->data->object;
            if ($session->payment_status === 'paid') {
                $order = Order::where('session_id', $session->id)->first();
                if ($order) {
                    OrderPayment::markPaid($order);
                }
            }
        }

        return response('ok');
    }

    public function orderConfirm()
    {
        $pageName = 'cart';
        $order = session('last_order_id') ? Order::find(session('last_order_id')) : null;

        return view('frontend/order-confirm', ['pageName' => $pageName, 'order' => $order]);
    }
}