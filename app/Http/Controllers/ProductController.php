<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Models\Product;
use App\Models\ProductDetail;

class ProductController extends Controller
{
    /**
     * Retrieve all products (for view or API)
     */
    public function index(Request $request)
    {
        $products = Product::with('productDetail')->get();

        
        if ($request->expectsJson()) {
            return response()->json($products);
        }

        return view('adminproduct', compact('products'));
    }

    /**
     * Insert a new product
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'productName' => 'required|string|max:100|unique:products,productName',
            'productCategory' => 'required|string|in:Racquet,Shuttlecock,Bags,Footwear,Apparel',
            'productBrand' => 'required|string|max:50',
            'description' => 'required|string',
            'stock' => 'required|integer|min:0',
            'equipPrice' => 'required|numeric|min:0',
            'productImage' => 'required|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        try {
            DB::beginTransaction();

            // Handle image upload
            $image = $request->file('productImage');
            $imageName = $validatedData['productName'] . '.' . $image->getClientOriginalExtension();
            $imagePath = $validatedData['productCategory'] . '/' . $imageName;
            $destinationPath = public_path('images/' . $imagePath);
            File::makeDirectory(dirname($destinationPath), 0755, true, true);
            $image->move(dirname($destinationPath), $imageName);

            // Create product
            $product = Product::create([
                'productName' => $validatedData['productName'],
                'productCategory' => $validatedData['productCategory'],
                'productBrand' => $validatedData['productBrand'],
            ]);

            // Create product details
            ProductDetail::create([
                'product_id' => $product->id,
                'description' => $validatedData['description'],
                'stock' => $validatedData['stock'],
                'imgPath' => $imagePath,
                'equipPrice' => $validatedData['equipPrice'],
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Product created successfully!',
                'product' => $product->load('productDetail')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create product',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    /**
     * Update the specific product's information
     */
    public function update(Request $request, $id)
    {
        try {
            $product = Product::findOrFail($id);
            $productDetails = ProductDetail::where('product_id', $id)->firstOrFail();

            $validatedData = $request->validate([
                'productName' => 'required|string|max:100|unique:products,productName,' . $id,
                'productCategory' => 'required|string|in:Racquet,Shuttlecock,Bags,Footwear,Apparel',
                'productBrand' => 'required|string|max:50',
                'description' => 'required|string',
                'stock' => 'required|integer|min:0',
                'equipPrice' => 'required|numeric|min:0',
                'productImage' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            ]);

            DB::beginTransaction();

            // Handle image upload
            $imagePath = $productDetails->imgPath;
            if ($request->hasFile('productImage')) {
                // Delete old image
                if ($imagePath && File::exists(public_path('images/' . $imagePath))) {
                    File::delete(public_path('images/' . $imagePath));
                }
                // Upload new image
                $image = $request->file('productImage');
                $imageName = $validatedData['productName'] . '.' . $image->getClientOriginalExtension();
                $imagePath = $validatedData['productCategory'] . '/' . $imageName;
                $destinationPath = public_path('images/' . $imagePath);
                File::makeDirectory(dirname($destinationPath), 0755, true, true);
                $image->move(dirname($destinationPath), $imageName);
            } elseif ($product->productName !== $validatedData['productName'] || $product->productCategory !== $validatedData['productCategory']) {
                // Update image path if name or category changed
                $extension = pathinfo($imagePath, PATHINFO_EXTENSION);
                $newImageName = $validatedData['productName'] . '.' . $extension;
                $newImagePath = $validatedData['productCategory'] . '/' . $newImageName;
                if ($imagePath !== $newImagePath && File::exists(public_path('images/' . $imagePath))) {
                    File::move(public_path('images/' . $imagePath), public_path('images/' . $newImagePath));
                }
                $imagePath = $newImagePath;
            }

            // Update product
            $product->update([
                'productName' => $validatedData['productName'],
                'productCategory' => $validatedData['productCategory'],
                'productBrand' => $validatedData['productBrand'],
            ]);

            // Update product details
            $productDetails->update([
                'description' => $validatedData['description'],
                'stock' => $validatedData['stock'],
                'imgPath' => $imagePath,
                'equipPrice' => $validatedData['equipPrice'],
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Product updated successfully',
                'product' => $product->load('productDetail')
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Product or details not found'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to update product',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete the specific existing product
     */
    public function destroy($id)
    {
        try {
            $product = Product::findOrFail($id);
            $productDetails = ProductDetail::where('product_id', $id)->first();

            // Delete associated image
            if ($productDetails && $productDetails->imgPath && File::exists(public_path('images/' . $productDetails->imgPath))) {
                File::delete(public_path('images/' . $productDetails->imgPath));
            }

            // Delete product and its details
            $product->delete();

            return response()->json(['message' => 'Product deleted successfully'], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Product not found'], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete product',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Search products by name or ID
     */
    public function search(Request $request)
    {
        try {
            $query = $request->input('search_query');
            if (empty($query)) {
                return response()->json(['message' => 'Search query is required'], 400);
            }

            $products = Product::with('productDetail')
                ->where('productName', 'LIKE', "%{$query}%")
                ->orWhere('id', $query)
                ->get();

            return response()->json($products);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to search products',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show a single product
     */
    public function show($id)
    {
        try {
            $product = Product::with('productDetail')->findOrFail($id);
            return view('productdetail', compact('product'));
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404);
        }
    }

    /**
     * Show products by category
     */
    public function showByCategory($category)
    {
        try {
            $products = Product::with('productDetail')
                ->where('productCategory', $category)
                ->get();
            return view('category', compact('products', 'category'));
        } catch (\Exception $e) {
            abort(500);
        }
    }
}