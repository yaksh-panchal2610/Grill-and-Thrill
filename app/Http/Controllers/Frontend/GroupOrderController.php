<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\GroupOrder;
use App\Models\GroupOrderItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Setting;
use App\Services\CartHelper;
use Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Group Order: the host shares a link, friends add their own food without logging in,
 * then the host pays once and the kitchen sees every item with the person's name.
 */
class GroupOrderController extends Controller
{
    const MAX_ITEMS = 60;

    /** Landing page that explains the feature and lets a logged-in customer start one. */
    public function intro()
    {
        return view('frontend/group/intro', [
            'pageName' => 'group',
            'customer' => session('customer'),
            'shopOpen' => Setting::isShopOpen(),
        ]);
    }

    public function start(Request $request)
    {
        $customer = session('customer');
        if (!$customer) {
            return redirect()->route('customer.login.basic')->withErrors('Please log in to start a group order.');
        }
        if (!Setting::isShopOpen()) {
            return redirect()->route('group.intro')->withErrors(Setting::closedMessage());
        }

        $request->validate(['title' => 'nullable|max:60']);

        $group = GroupOrder::create([
            'code' => GroupOrder::newCode(),
            'customer_id' => $customer->id,
            'title' => $request->title ?: $customer->first_name . "'s group order",
            'status' => 'open',
            'expires_at' => now()->addHours(24),
        ]);

        // The host joins automatically.
        $this->rememberMember($group, $customer->first_name ?: 'Host');

        return redirect()->route('group.show', $group->code);
    }

    public function show($code)
    {
        $group = $this->findGroup($code);

        $categories = Category::where('status', 'active')
            ->with(['category_products' => function ($q) {
                $q->where('status', 'active')->with('product_variations', 'product_flavours', 'product_sides', 'product_sauces', 'product_drinks', 'product_removables');
            }])
            ->get();

        return view('frontend/group/show', [
            'pageName' => 'group',
            'group' => $group,
            'categories' => $categories,
            'member' => $this->member($group),
            'isHost' => $this->isHost($group),
            'shopOpen' => Setting::isShopOpen(),
            'order' => $group->status == 'ordered' ? Order::where('group_order_id', $group->id)->paid()->latest('id')->first() : null,
        ]);
    }

    public function join(Request $request, $code)
    {
        $group = $this->findGroup($code);
        $request->validate(['member_name' => 'required|string|min:2|max:30']);

        $this->rememberMember($group, strip_tags(trim($request->member_name)));

        return redirect()->route('group.show', $group->code);
    }

    public function addItem(Request $request, $code)
    {
        $group = $this->findGroup($code);
        $member = $this->member($group);

        if (!$member) {
            return $this->fail($request, $group, 'Please enter your name first.');
        }
        if (!$group->isOpen()) {
            return $this->fail($request, $group, 'This group order is closed for changes.');
        }
        if (!Setting::isShopOpen()) {
            return $this->fail($request, $group, Setting::closedMessage());
        }
        if ($group->items()->count() >= self::MAX_ITEMS) {
            return $this->fail($request, $group, 'This group bag is full.');
        }

        $product = Product::with('product_flavours', 'product_sides', 'product_sauces', 'product_drinks', 'product_removables')->find($request->product_id);
        if (!$product || !$product->isOrderable()) {
            return $this->fail($request, $group, 'Sorry, that item is sold out.');
        }

        $variation = ProductVariation::where('product_id', $product->id)->where('name', $request->variation)->first();

        // Every choice must be one of this product's real options.
        $rules = [
            'quantity' => 'required|integer|min:1|max:20',
            'variation' => 'required',
        ];
        $optionRules = [
            'flavour' => $product->product_flavours->pluck('name')->all(),
            'side' => $product->product_sides->pluck('name')->all(),
            'sauce' => $product->product_sauces->pluck('name')->all(),
        ];
        foreach ($optionRules as $field => $allowed) {
            if (count($allowed)) {
                $rules[$field] = ['required', 'in:' . implode(',', array_map([$this, 'escapeIn'], $allowed))];
            }
        }
        $drinks = $product->product_drinks->pluck('name')->all();
        if ($variation && $variation->type == 'meal' && count($drinks)) {
            $rules['drink'] = ['required', 'in:' . implode(',', array_map([$this, 'escapeIn'], $drinks))];
        }

        try {
            $request->validate($rules, [
                'flavour.required' => 'Please choose a flavour.',
                'side.required' => 'Please choose a side.',
                'sauce.required' => 'Please choose a sauce.',
                'drink.required' => 'Please choose a drink for the meal.',
            ]);
        } catch (ValidationException $e) {
            return $this->fail($request, $group, collect($e->errors())->flatten()->first());
        }

        if (!$variation) {
            return $this->fail($request, $group, 'Please choose a size.');
        }

        $removables = array_values(array_intersect($product->product_removables->pluck('name')->all(), (array) $request->removables));

        GroupOrderItem::create([
            'group_order_id' => $group->id,
            'member_name' => $member['name'],
            'member_token' => $member['token'],
            'product_id' => $product->id,
            'variation' => $variation->name,
            'flavour' => $request->flavour,
            'side' => $request->side,
            'sauce' => $request->sauce,
            'drink' => $variation->type == 'meal' ? $request->drink : null,
            'removable' => count($removables) ? implode(', ', $removables) : null,
            'price' => $variation->price,
            'quantity' => (int) $request->quantity,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'html' => $this->bagHtml($group)]);
        }

        return redirect()->route('group.show', $group->code)->with('success', $product->name . ' added for ' . $member['name'] . '.');
    }

    public function removeItem(Request $request, $code, $itemId)
    {
        $group = $this->findGroup($code);
        $member = $this->member($group);
        $item = GroupOrderItem::where('group_order_id', $group->id)->where('id', $itemId)->firstOrFail();

        $canRemove = $this->isHost($group) || ($member && hash_equals($item->member_token, $member['token']));
        if (!$group->isOpen() || !$canRemove) {
            return $this->fail($request, $group, 'You can only remove your own items while the group is open.');
        }

        $item->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'html' => $this->bagHtml($group)]);
        }

        return redirect()->route('group.show', $group->code);
    }

    /** Polled every few seconds so everyone sees the bag update live. */
    public function bag($code)
    {
        $group = $this->findGroup($code);

        return response()->json([
            'status' => $group->status,
            'count' => $group->items->count(),
            'html' => $this->bagHtml($group),
        ]);
    }

    /** Host locks the bag and moves everything into their cart to pay once. */
    public function checkout($code)
    {
        $group = $this->findGroup($code);
        if (!$this->isHost($group)) {
            abort(403);
        }
        if ($group->status == 'ordered') {
            return redirect()->route('group.show', $group->code);
        }
        if ($group->items->isEmpty()) {
            return redirect()->route('group.show', $group->code)->withErrors('The group bag is empty.');
        }
        if (!Setting::isShopOpen()) {
            return redirect()->route('group.show', $group->code)->withErrors(Setting::closedMessage());
        }

        $group->status = 'locked';
        $group->save();

        Cart::clear();
        $skipped = [];
        foreach ($group->items as $item) {
            $product = Product::find($item->product_id);
            if (!$product || !$product->isOrderable()) {
                $skipped[] = $item->member_name . "'s " . ($product->name ?? 'item');
                continue;
            }
            Cart::add([
                'id' => CartHelper::nextId(),
                'name' => $product->name,
                'price' => $item->price,
                'quantity' => $item->quantity,
                'attributes' => [
                    'product_id' => $product->id,
                    'image' => $product->image,
                    'variation' => $item->variation,
                    'flavour' => $item->flavour,
                    'side' => $item->side,
                    'sauce' => $item->sauce,
                    'drink' => $item->drink,
                    'removable' => $item->removable,
                    'member' => $item->member_name,
                ],
            ]);
        }

        session()->put('group_order_id', $group->id);

        $redirect = redirect()->route('checkout');
        if (count($skipped)) {
            $redirect->withErrors('Sold out and removed: ' . implode(', ', $skipped) . '.');
        }

        return $redirect;
    }

    /** Host can open the bag again (e.g. someone forgot a drink) before paying. */
    public function reopen($code)
    {
        $group = $this->findGroup($code);
        if (!$this->isHost($group)) {
            abort(403);
        }
        if ($group->status == 'locked') {
            $group->status = 'open';
            if (!$group->expires_at || $group->expires_at->isPast()) {
                $group->expires_at = now()->addHours(24);
            }
            $group->save();
            session()->forget('group_order_id');
        }

        return redirect()->route('group.show', $group->code);
    }

    // ----------------------------------------------------------------

    protected function findGroup($code)
    {
        return GroupOrder::with('items.product', 'host')->where('code', strtoupper($code))->firstOrFail();
    }

    protected function member(GroupOrder $group)
    {
        return session('group_member.' . $group->code);
    }

    protected function rememberMember(GroupOrder $group, $name)
    {
        $existing = $this->member($group);
        session()->put('group_member.' . $group->code, [
            'name' => $name,
            'token' => $existing['token'] ?? Str::random(32),
        ]);
    }

    protected function isHost(GroupOrder $group)
    {
        $customer = session('customer');

        return $customer && (int) $customer->id === (int) $group->customer_id;
    }

    protected function bagHtml(GroupOrder $group)
    {
        $group->load('items.product');

        return view('frontend/group/_bag', [
            'group' => $group,
            'member' => $this->member($group),
            'isHost' => $this->isHost($group),
        ])->render();
    }

    protected function fail(Request $request, GroupOrder $group, $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return redirect()->route('group.show', $group->code)->withErrors($message)->withInput();
    }

    /** Values inside Laravel's "in:" rule must have commas and quotes escaped. */
    public function escapeIn($value)
    {
        return '"' . str_replace('"', '""', $value) . '"';
    }
}