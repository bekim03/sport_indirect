<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Cart;
use App\Models\Address;
use App\Models\ProductDetail;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Retrieve all the history orders
     */
    public function index(Request $request)
    {
        $orders = collect();
        $activeStatus = $request->query('status', 'To Ship');

        if (Auth::check()) {
            $user = auth()->user();
            $orders = Order::where('user_id', $user->id)->get();
        } elseif (session('guest_order_ids')) {
            $orderIds = session('guest_order_ids', []);
            $orders = Order::whereIn('id', $orderIds)
                ->whereNull('user_id')
                ->whereIn('status', ['To Ship', 'Shipped', 'Received', 'Cancelled'])
                ->get();
        }

        return view('order', compact('orders', 'activeStatus'));
    }

    /**
     * Retrieve the list of orders owned by the specific user
     */
    public function getUserOrders($id)
    {
        try {
            $orders = DB::table('orders')
                ->where('user_id', $id)
                ->get();

            if ($orders->isEmpty()) {
                return response()->json([
                    'message' => 'No orders found for this user.'
                ], 404);
            }

            return response()->json([
                'message' => 'Orders retrieved successfully',
                'orders' => $orders
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Something went wrong!',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark an order as received
     */
    public function receive(Request $request)
    {
        try {
            $request->validate([
                'order_id' => 'required|integer|exists:orders,id',
            ]);

            $order = Order::findOrFail($request->order_id);

            if (Auth::check()) {
                if ($order->user_id !== auth()->id() || $order->status !== 'Shipped') {
                    return response()->json([
                        'message' => 'Unauthorized or invalid order status',
                    ], 403);
                }
            } else {
                $orderIds = session('guest_order_ids', []);
                if ($order->user_id !== null || !in_array($order->id, $orderIds) || $order->status !== 'Shipped') {
                    return response()->json([
                        'message' => 'Unauthorized or invalid order status',
                    ], 403);
                }
            }

            $order->status = 'Received';
            $order->save();

            return response()->json([
                'message' => 'Order marked as received',
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to mark order as received', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Failed to mark order as received',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancel an order
     */
    public function cancel(Request $request)
    {
        try {
            $request->validate([
                'order_id' => 'required|integer|exists:orders,id',
            ]);

            $order = Order::findOrFail($request->order_id);

            if (Auth::check()) {
                if ($order->user_id !== auth()->id() || $order->status !== 'To Ship') {
                    return response()->json([
                        'message' => 'Unauthorized or order is not cancellable',
                    ], 403);
                }
            } else {
                $orderIds = session('guest_order_ids', []);
                if ($order->user_id !== null || !in_array($order->id, $orderIds) || $order->status !== 'To Ship') {
                    return response()->json([
                        'message' => 'Unauthorized or order is not cancellable',
                    ], 403);
                }
            }

            foreach ($order->orderDetails as $detail) {
                $productDetail = ProductDetail::where('product_id', $detail->product_id)->first();
                if ($productDetail) {
                    $productDetail->stock += $detail->quantity;
                    $productDetail->save();
                }
            }

            $order->status = 'Cancelled';
            $order->save();

            return response()->json([
                'message' => 'Order cancelled successfully',
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to cancel order', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Failed to cancel order',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create a new order record
     */
    public function store(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'user_id' => 'nullable|integer|exists:users,id',
                'address_id' => 'nullable|integer|exists:addresses,id',
                'delivery_method' => 'required|string|in:delivery,pickup',
                'service_fee' => 'required|numeric',
                'estimated_delivery' => 'required|string',
                'payment_method' => 'required|string',
                'recipient_name' => 'required|string',
                'recipient_phone' => 'required|string',
                'pickup_branch' => 'nullable|string',
                'totalPrice' => 'required|numeric|min:0',
                'products' => 'required|array|min:1',
                'products.*.product_id' => 'required|integer',
                'products.*.quantity' => 'required|integer|min:1',
                'products.*.subPrice' => 'required|numeric|min:0',
                'deliveryDetails' => 'nullable|array',
                'deliveryDetails.fullName' => [
                    'string',
                    'max:50',
                    Rule::requiredIf(function () use ($request) {
                        return $request->input('delivery_method') === 'delivery' && $request->input('address_id') === null;
                    }),
                ],
                'deliveryDetails.phoneNumber' => [
                    'string',
                    'max:20',
                    Rule::requiredIf(function () use ($request) {
                        return $request->input('delivery_method') === 'delivery' && $request->input('address_id') === null;
                    }),
                ],
                'deliveryDetails.addressLine' => [
                    'string',
                    Rule::requiredIf(function () use ($request) {
                        return $request->input('delivery_method') === 'delivery' && $request->input('address_id') === null;
                    }),
                ],
                'deliveryDetails.city' => [
                    'string',
                    'max:50',
                    Rule::requiredIf(function () use ($request) {
                        return $request->input('delivery_method') === 'delivery' && $request->input('address_id') === null;
                    }),
                ],
                'deliveryDetails.state' => [
                    'string',
                    'max:50',
                    Rule::requiredIf(function () use ($request) {
                        return $request->input('delivery_method') === 'delivery' && $request->input('address_id') === null;
                    }),
                ],
                'deliveryDetails.postcode' => [
                    'string',
                    'max:10',
                    Rule::requiredIf(function () use ($request) {
                        return $request->input('delivery_method') === 'delivery' && $request->input('address_id') === null;
                    }),
                ],
            ]);

            DB::beginTransaction();

            $userId = $validatedData['user_id'];
            if ($userId && !User::find($userId)) {
                throw new \Exception("Invalid user ID: {$userId}");
            }

            $addressId = null;
            if ($validatedData['address_id']) {
                if (!$userId) {
                    throw new \Exception("Guests cannot use saved addresses.");
                }
                $address = Address::where('id', $validatedData['address_id'])
                    ->where('user_id', $userId)
                    ->first();
                if (!$address) {
                    throw new \Exception("Invalid address ID: {$validatedData['address_id']}");
                }
                $addressId = $address->id;
            } elseif ($validatedData['delivery_method'] === 'delivery') {
                try {
                    $address = Address::create([
                        'user_id' => $validatedData['user_id'],
                        'name' => $validatedData['deliveryDetails']['fullName'],
                        'phoneNo' => $validatedData['deliveryDetails']['phoneNumber'],
                        'addressLine' => $validatedData['deliveryDetails']['addressLine'],
                        'city' => $validatedData['deliveryDetails']['city'],
                        'state' => $validatedData['deliveryDetails']['state'],
                        'postcode' => $validatedData['deliveryDetails']['postcode'],
                        'isDefault' => false,
                    ]);
                    $addressId = $address->id;
                } catch (\Exception $e) {
                    throw $e;
                }
            }

            $products = $validatedData['products'];

            foreach ($validatedData['products'] as $product) {
                $productDetail = ProductDetail::where('product_id', $product['product_id'])->first();
                if (!$productDetail) {
                    throw new \Exception("Product detail not found for product ID: {$product['product_id']}");
                }
                if ($productDetail->stock < $product['quantity']) {
                    throw new \Exception("Insufficient stock for product ID: {$product['product_id']}");
                }
                $productDetail->stock -= $product['quantity'];
                $productDetail->save();
            }

            $order = Order::create([
                'user_id' => $validatedData['user_id'],
                'address_id' => $addressId,
                'delivery_method' => $validatedData['delivery_method'],
                'service_fee' => $validatedData['service_fee'],
                'estimated_delivery' => $validatedData['estimated_delivery'],
                'payment_method' => $validatedData['payment_method'],
                'recipient_name' => $validatedData['recipient_name'],
                'recipient_phone' => $validatedData['recipient_phone'],
                'pickup_branch' => $validatedData['pickup_branch'] ?? null,
                'totalPrice' => $validatedData['totalPrice'],
                'status' => 'To Ship',
            ]);

            foreach ($validatedData['products'] as $product) {
                OrderDetail::create([
                    'order_id' => $order->id,
                    'product_id' => $product['product_id'],
                    'quantity' => $product['quantity'],
                    'subPrice' => $product['subPrice'],
                ]);
            }

            Cart::where('user_id', $validatedData['user_id'])->delete();
            session()->forget('cart');

            if (!$userId) {
                $orderIds = session('guest_order_ids', []);
                $orderIds[] = $order->id;
                session()->put('guest_order_ids', array_unique($orderIds));
            }

            DB::commit();

            return response()->json([
                'message' => 'Order created successfully',
                'order' => $order,
                'success_message' => 'Your order has been placed successfully!'
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show order details
     */
    public function show($id)
    {
        $order = Order::with(['orderDetails.product', 'address'])->findOrFail($id);

        if (!Auth::check()) {
            $orderIds = session('guest_order_ids', []);
            if ($order->user_id !== null || !in_array($id, $orderIds)) {
                abort(403, 'Unauthorized access to order details');
            }
        } elseif ($order->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access to order details');
        }

        return view('order_details', compact('order'));
    }
}