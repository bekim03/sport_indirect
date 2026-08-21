<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Models\Address;
use App\Models\Product;
use App\Models\ProductDetail;
use App\Models\StoreLocation;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AdminOrderController extends Controller
{
    /**
     * Retrieve all orders for admin
     */
    public function index(Request $request)
    {
        try {
            $query = Order::with(['user', 'address', 'orderDetails.product'])
                ->orderBy('created_at', 'desc');

            if ($request->has('status') && $request->status !== 'All') {
                $query->where('status', $request->status);
            }

            if ($request->has('delivery_method') && $request->delivery_method !== 'All') {
                $query->where('delivery_method', $request->delivery_method);
            }

            $orders = $query->get();
            Log::info('Admin orders retrieved', [
                'count' => $orders->count(),
                'status_filter' => $request->status ?? 'All',
                'delivery_filter' => $request->delivery_method ?? 'All',
                'order_ids' => $orders->pluck('id')->toArray(),
                'request_ip' => $request->ip()
            ]);

            return response()->json([
                'message' => 'Orders retrieved successfully',
                'orders' => $orders
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error fetching admin orders', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_ip' => $request->ip()
            ]);
            return response()->json([
                'message' => 'Failed to fetch orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Retrieve all products with details
     */
    public function getProducts()
    {
        try {
            $products = Product::with('productDetail')->get();
            Log::info('Products retrieved', ['count' => $products->count()]);
            return response()->json([
                'message' => 'Products retrieved successfully',
                'products' => $products
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error fetching products', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Failed to fetch products',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Retrieve all store locations
     */
    public function getStoreLocations()
    {
        try {
            $storeLocations = StoreLocation::all();
            Log::info('Store locations retrieved', ['count' => $storeLocations->count()]);
            return response()->json([
                'message' => 'Store locations retrieved successfully',
                'store_locations' => $storeLocations
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error fetching store locations', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Failed to fetch store locations',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new order
     */
    public function store(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'user_id' => 'nullable|integer|exists:users,id',
                'address_id' => 'nullable|integer|exists:addresses,id',
                'delivery_method' => 'required|string|in:delivery,pickup',
                'payment_method' => 'required|string|in:Credit/Debit Card,PayPal,Online Banking,Grab Pay',
                'recipient_name' => 'required|string|max:50',
                'recipient_phone' => 'required|string|max:20',
                'pickup_branch' => 'nullable|string|required_if:delivery_method,pickup',
                'totalPrice' => 'required|numeric|min:0',
                'status' => 'required|string|in:To Ship,Shipped,Received,Cancelled',
                'products' => 'required|array|min:1',
                'products.*.product_id' => 'required|integer|exists:products,id',
                'products.*.quantity' => 'required|integer|min:1',
                'products.*.subPrice' => 'required|numeric|min:0',
            ]);

            DB::beginTransaction();

            $userId = $validatedData['user_id'];
            if ($userId && !User::find($userId)) {
                throw new \Exception("Invalid user ID: {$userId}");
            }

            $addressId = null;
            if ($validatedData['delivery_method'] === 'delivery' && $validatedData['address_id']) {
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
            }

            if ($validatedData['delivery_method'] === 'pickup' && $validatedData['pickup_branch']) {
                $store = StoreLocation::where('storeName', $validatedData['pickup_branch'])->first();
                if (!$store) {
                    throw new \Exception("Invalid store location: {$validatedData['pickup_branch']}");
                }
            }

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
                'user_id' => $userId,
                'address_id' => $addressId,
                'delivery_method' => $validatedData['delivery_method'],
                'payment_method' => $validatedData['payment_method'],
                'recipient_name' => $validatedData['recipient_name'],
                'recipient_phone' => $validatedData['recipient_phone'],
                'pickup_branch' => $validatedData['pickup_branch'] ?? null,
                'totalPrice' => $validatedData['totalPrice'],
                'status' => $validatedData['status'],
                'service_fee' => 0,
                'estimated_delivery' => now()->addDays(7)->toDateString(),
            ]);

            foreach ($validatedData['products'] as $product) {
                OrderDetail::create([
                    'order_id' => $order->id,
                    'product_id' => $product['product_id'],
                    'quantity' => $product['quantity'],
                    'subPrice' => $product['subPrice'],
                ]);
            }

            DB::commit();
            Log::info('Admin order created', ['order_id' => $order->id]);

            return response()->json([
                'message' => 'Order created successfully',
                'order' => $order
            ], 201);
        } catch (ValidationException $e) {
            Log::error('Validation error creating admin order: ' . json_encode($e->errors()));
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating admin order: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to create order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Search orders by id or recipient_name
     */
    public function search(Request $request)
    {
        try {
            $query = $request->input('search_query');
            if (empty($query)) {
                return response()->json(['message' => 'Search query is required'], 400);
            }

            $orders = Order::with(['user', 'address', 'orderDetails.product'])
                ->where('id', is_numeric($query) ? $query : -1)
                ->orWhere('recipient_name', 'LIKE', "%{$query}%")
                ->orderBy('created_at', 'desc')
                ->get();

            Log::info('Admin search results', [
                'count' => $orders->count(),
                'query' => $query,
                'order_ids' => $orders->pluck('id')->toArray()
            ]);

            return response()->json([
                'message' => 'Search results retrieved successfully',
                'orders' => $orders
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error searching admin orders: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to search orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ship an order (update status to Shipped)
     */
    public function ship(Request $request, $id)
    {
        try {
            $order = Order::findOrFail($id);

            if ($order->status !== 'To Ship') {
                return response()->json(['message' => 'Order is not in To Ship status'], 400);
            }

            $order->status = 'Shipped';
            $order->save();

            Log::info('Admin order shipped', ['order_id' => $id]);

            return response()->json([
                'message' => 'Order shipped successfully',
                'order' => $order
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error shipping admin order: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to ship order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel an order (admin)
     */
    public function cancel($id)
    {
        try {
            $order = Order::findOrFail($id);

            if ($order->status !== 'To Ship') {
                return response()->json(['message' => 'Order is not in To Ship status'], 400);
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

            Log::info('Admin order cancelled', ['order_id' => $id]);

            return response()->json([
                'message' => 'Order cancelled successfully',
                'order' => $order
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error cancelling admin order: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to cancel order',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}