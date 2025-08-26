<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use App\Models\Address;
use App\Models\Transaction;
use App\Models\OrderItem;
use App\Models\Order;
use App\Models\Coupon;
use Carbon\Carbon;
use App\Models\User;

class CartController extends Controller
{

    public function index()
    {
        $items = Cart::instance('cart')->content();
        return view('cart', compact('items'));
    }


    public function add_to_cart(Request $request)
    {
        $request->validate([
            'id' => 'required',
            'name' => 'required',
            'price' => 'required|numeric|min:0',
            'qty' => 'required|integer|min:1'
        ]);

        $quantity = max(1, (int)$request->qty);

        Cart::instance('cart')->add(
            $request->id,
            $request->name,
            $quantity,
            $request->price
        )->associate('App\Models\Product');

        return redirect()->route('cart.index')->with('success', 'Product added to cart successfully');
    }


    public function increase_cart_quantity($rowId)
    {
        $product = Cart::instance('cart')->get($rowId);
        $qty = $product->qty + 1;
        Cart::instance('cart')->update($rowId, $qty);
        return redirect()->back();
    }


    public function decrease_cart_quantity($rowId)
    {
        $product = Cart::instance('cart')->get($rowId);
        $qty = $product->qty - 1;
        Cart::instance('cart')->update($rowId, $qty);
        return redirect()->back();
    }


    public function remove_item($rowId)
    {
        Cart::instance('cart')->remove($rowId);
        return redirect()->back();
    }


    public function clear_cart()
    {
        Cart::instance('cart')->destroy();
        return redirect()->back();
    }


    public function apply_coupon_code(Request $request)
    {
        $coupon_code = $request->coupon_code;
        if(isset($coupon_code))
        {
            $cartSubtotal = floatval(str_replace(['$', ','], '', Cart::instance('cart')->subtotal()));
            $coupon = Coupon::where('code', $coupon_code)
                ->where('expiry_date', '>=', Carbon::today())
                ->where('cart_value', '<=', $cartSubtotal)
                ->first();
            
            if(!$coupon){
                return redirect()->back()->with('error', 'Invalid coupon code');
            }
            else{
                Session::put('coupon', [
                    'code' => $coupon->code,
                    'type' => $coupon->type,
                    'value' => $coupon->value,
                    'cart_value' => $coupon->cart_value,
                ]);
                $this->calculateDiscount();
                return redirect()->back()->with('success', 'Coupon applied successfully');
            }
        }
        else{
            return redirect()->back()->with('error', 'Invalid coupon code');
        }
    }


    public function calculateDiscount()
    {
        if(Session::has('coupon'))
        {
            $subtotal = floatval(str_replace(['$', ','], '', Cart::instance('cart')->subtotal()));
            
            if(Session::get('coupon')['type'] == 'fixed')
            {
                $discount = Session::get('coupon')['value'];
            }
            else
            {
                $discount = ($subtotal * Session::get('coupon')['value']) / 100;
            }

            $subtotalAfterDiscount = $subtotal - $discount;
            $taxAfterDiscount = ($subtotalAfterDiscount * config('cart.tax')) / 100;
            $totalAfterDiscount = $subtotalAfterDiscount + $taxAfterDiscount;

            Session::put('discounts', [
                'discount' => number_format($discount, 2, '.', ''),
                'subtotal' => number_format($subtotalAfterDiscount, 2, '.', ''),
                'tax' => number_format($taxAfterDiscount, 2, '.', ''),
                'total' => number_format($totalAfterDiscount, 2, '.', ''),
            ]);
        }
    }


    public function remove_coupon_code()
    {
        Session::forget('coupon');
        Session::forget('discounts');
        return redirect()->back()->with('success', 'Coupon removed successfully');
    }


    public function checkout()
    {
        if(!Auth::check())
        {
            return redirect()->route('login');
        }
        
        $address = Address::where('user_id', Auth::user()->id)->where('isdefault', 'true')->first();
        return view('checkout', compact('address'));
    }


    public function setAmountForCheckout()
    {
        if(!Cart::instance('cart')->content()->count() > 0)
        {
            Session::forget('checkout');
            return;
        }

        if(Session::has('coupon'))
        {
            // Recalculate discounts to ensure they exist
            $this->calculateDiscount();
            
            if(Session::has('discounts'))
            {
                Session::put('checkout', [
                    'discount' => Session::get('discounts')['discount'],
                    'subtotal' => Session::get('discounts')['subtotal'],
                    'tax' => Session::get('discounts')['tax'],
                    'total' => Session::get('discounts')['total'],
                ]);
            }
        }
        else
        {
            $subtotal = floatval(str_replace(['$', ','], '', Cart::instance('cart')->subtotal()));
            $tax = ($subtotal * config('cart.tax')) / 100;
            $total = $subtotal + $tax;

            Session::put('checkout', [
                'discount' => 0,
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'tax' => number_format($tax, 2, '.', ''),
                'total' => number_format($total, 2, '.', ''),
            ]);
        }
    }

    public function place_an_order(Request $request)
    {
        if(!Auth::check())
        {
            return redirect()->route('login');
        }

        if(Cart::instance('cart')->content()->count() == 0)
        {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty');
        }

        $user_id = Auth::user()->id;
        $address = Address::where('user_id', $user_id)->where('isdefault', 'true')->first();

        if(!$address){
            $request->validate([
                'name' => 'required|max:100',
                'phone' => 'required|numeric|digits:10',
                'zip' => 'required|numeric|digits:6',
                'state' => 'required',
                'city' => 'required',
                'address' => 'required',
                'locality' => 'required',
                'landmark' => 'required',
            ]);

            $address = new Address();
            $address->user_id = $user_id;
            $address->name = $request->name;
            $address->phone = $request->phone;
            $address->zip = $request->zip;
            $address->state = $request->state;
            $address->city = $request->city;
            $address->address = $request->address;
            $address->locality = $request->locality;
            $address->landmark = $request->landmark;
            $address->country = 'Morocco';
            $address->isdefault = 'true';
            $address->save();
        }

        $this->setAmountForCheckout();

        if(!Session::has('checkout'))
        {
            return redirect()->route('cart.index')->with('error', 'Something went wrong with your checkout');
        }

        $checkout = Session::get('checkout');

        $order = new Order();
        $order->user_id = $user_id;
        $order->subtotal = $checkout['subtotal'];
        $order->discount = $checkout['discount'];
        $order->tax = $checkout['tax'];
        $order->total = $checkout['total'];
        $order->name = $address->name;
        $order->phone = $address->phone;
        $order->locality = $address->locality;
        $order->address = $address->address;
        $order->city = $address->city;
        $order->state = $address->state;
        $order->country = $address->country;
        $order->zip = $address->zip;
        $order->landmark = $address->landmark;
        $order->save();

        foreach(Cart::instance('cart')->content() as $item)
        {
            $orderItem = new OrderItem();
            $orderItem->product_id = $item->id;
            $orderItem->order_id = $order->id;
            $orderItem->quantity = $item->qty;
            $orderItem->price = $item->price;
            $orderItem->options = json_encode($item->options);
            $orderItem->rstatus = false;
            $orderItem->save();
        }

        if($request->mode == "card")
        {
            //
        }
        elseif($request->mode == "paypal")
        {
            //
        }
        elseif($request->mode == "cod")
        {
            $transaction = new Transaction();
            $transaction->user_id = $user_id;
            $transaction->order_id = $order->id;
            $transaction->mode = $request->mode;
            $transaction->status = 'pending';
            $transaction->save();  
        }

        Cart::instance('cart')->destroy();
        Session::forget('checkout');
        Session::forget('coupon');
        Session::forget('discounts');
        Session::put('order_id', $order->id);

        return redirect()->route('cart.order_confirmation');
    }


    public function order_confirmation()
    {
        $order = Order::with(['items.product'])->find(session()->get('order_id'));
        $transaction = Transaction::where('order_id', session()->get('order_id'))->first();
        $user = User::find($order->user_id);
        return view('order_confirmation', compact('order', 'transaction', 'user'));
    }
    



}
