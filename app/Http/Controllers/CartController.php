<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Cart; 
use App\Models\Product;
use App\Models\CartItem;
use App\Models\ProductDetail;

class CartController extends Controller
{
    /**
     * Retrieve all records from carts table
     */
     public function index()
    {
        $cart = Cart::all(); 
        return response()->json($cart);
    }

    /**
     * Retrieve the list of added equipment by the specific user
     */
    public function showCart()
    {
        if (auth()->check()) {
            $user = auth()->user();
            $cart = $user->cart;
            $cartItems = $cart?->items()->with('product')->get() ?? [];
        } else {
            $sessionCart = session('cart', []);
            $cartItems = [];

            foreach ($sessionCart as $item) {
                $product = Product::with('productDetail')->find($item['product_id']);
                if ($product) {
                    $cartItems[] = (object) [
                        'product' => $product,
                        'quantity' => $item['quantity']
                    ];
                }
            }
        }

        return view('cart', ['cartItems' => $cartItems]);
    }



    /**
     * Insert new equipment to cart
     */
    public function addToCart(Request $request)
    {
        $product = Product::with('productDetail')->findOrFail($request->product_id);
        $stock = $product->productDetail->stock ?? 0;

        if (auth()->check()) {
            $user = auth()->user();

            // Step 1: Get or create cart
            $cart = Cart::firstOrCreate([
                'user_id' => $user->id
            ]);

            // Step 2: Add or update item in DB
            $cartItem = $cart->items()->where('product_id', $product->id)->first();
            $currentQuantity = $cartItem ? $cartItem->quantity : 0;

            // Validate stock
            if ($currentQuantity + 1 > $stock) {
                return redirect()->back()->with('error', 'Not enough stock available for ' . $product->productName);
            }

            if ($cartItem) {
                $cart->items()->where('product_id', $product->id)->update(['quantity' => \DB::raw('quantity + 1'),]);
            } else {
                $cart->items()->create([
                    'product_id' => $product->id,
                    'quantity' => 1,
                ]);
            }

        } else {
            // Guest user – use session
            $cart = session()->get('cart', []);
            $cartItemKey = (string) $product->id;

            // Check current quantity in session
            $currentQuantity = isset($cart[$cartItemKey]) ? $cart[$cartItemKey]['quantity'] : 0;

            // Validate stock
            if ($currentQuantity + 1 > $stock) {
                return redirect()->back()->with('error', 'Not enough stock available for ' . $product->productName);
            }

            if (!isset($cart[$cartItemKey])) {
                $cart[$cartItemKey] = [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ];
            } else {
                $cart[$cartItemKey]['quantity']++;
            }

            session()->put('cart', $cart);
        }

        return redirect()->route('cart.view')->with('success', 'Product added to cart!');
    }

    /**
     * Update equipment quantity
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
        ]);
    
        $product = Product::with('productDetail')->find($validated['product_id']);
        $stock = $product->productDetail->stock ?? 0;

        if ($validated['quantity'] > $stock) { 
            return response()->json(['message' => 'Not enough stock available'], 400);
        }

        if (auth()->check()) {
            $user = auth()->user();
            $cart = Cart::where('user_id', $user->id)->first();
        
            if (!$cart) {
                return response()->json(['message' => 'Cart not found'], 404);
            }
        
            // Update the quantity of the cart item
            $updated = CartItem::where('cart_id', $cart->id)
                ->where('product_id', $validated['product_id'])
                ->update(['quantity' => $validated['quantity']]);
        
            if (!$updated) {
                return response()->json(['message' => 'Item not found or update failed'], 404);
            }
        
            return response()->json(['message' => 'Quantity updated']);
        
        } else {
            // Guest logic (session)
            $cart = session()->get('cart', []);
            $productId = (string) $validated['product_id'];
    
            if (isset($cart[$productId])) {
                $cart[$productId]['quantity'] = $validated['quantity'];
                session()->put('cart', $cart);
            }
    
            return response()->json(['message' => 'Quantity updated']);
        }
    }

    /**
     * Delete equipment from cart
     */
    public function destroy(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'product_id' => 'required|integer'
            ]);
    
            if (auth()->check()) {
                // 🧍 Authenticated user logic
                $user = auth()->user();
                $cart = Cart::where('user_id', $user->id)->first();
    
                if (!$cart) {
                    return response()->json(['message' => 'Cart not found'], 404);
                }
    
                // Use the deleteByComposite helper method to delete the cart item
                CartItem::deleteByComposite($cart->id, $validatedData['product_id']);
    
                if (!$cartItem) {
                    return response()->json(['message' => 'Item not found'], 404);
                }
    
                $cartItem->delete();
    
                if (CartItem::where('cart_id', $cart->id)->count() === 0) {
                    $cart->delete();
                }
    
                return redirect()->route('cart.view')->with('success', 'Item removed!');
            } else {
                // 🙋 Guest user logic – remove from session
                $cart = session()->get('cart', []);
                $productId = (string) $validatedData['product_id'];
    
                if (isset($cart[$productId])) {
                    unset($cart[$productId]);
                    session()->put('cart', $cart);
                }
    
                return redirect()->route('cart.view')->with('success', 'Item removed!');
            }
    
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->route('cart.view')->withErrors($e->errors());
        } catch (\Exception $e) {
            return redirect()->route('cart.view')->with('error', 'Something went wrong');
        }
    }

    public function checkout()
    {
        if (auth()->check()) {
            $user = auth()->user();
            $cart = $user->cart;
            $cartItems = $cart?->items()->with('product.productDetail')->get() ?? [];
        } else {
            $sessionCart = session('cart', []);
            $cartItems = [];

            foreach ($sessionCart as $item) {
                $product = Product::with('productDetail')->find($item['product_id']);
                if ($product) {
                    $cartItems[] = (object)[
                        'product' => $product,
                        'quantity' => $item['quantity']
                    ];
                }
            }
        }

        return view('checkout', ['cartItems' => $cartItems]);
    }

}

