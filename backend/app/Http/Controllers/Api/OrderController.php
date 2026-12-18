<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Traits\ApiErrorResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    use ApiErrorResponses;

    /**
     * Place a new chilled fresh bowl order and persist order + items in MySQL.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'parent_name' => ['required', 'string', 'max:255'],
                'email' => ['nullable', 'string', 'email', 'max:255'],
                'pet_name' => ['required', 'string', 'max:120'],
                'pet_type' => ['nullable', 'string', 'in:cat,dog'],
                'phone' => ['required', 'string', 'min:6', 'max:50'],
                'address' => ['required', 'string', 'min:5', 'max:500'],
                'instructions' => ['nullable', 'string', 'max:500'],
                'delivery_day' => ['nullable', 'string', 'max:60'],
                'delivery_slot' => ['nullable', 'string', 'max:80'],
                'frequency' => ['nullable', 'string', 'in:subscription,one-time'],
                'payment_method' => ['nullable', 'string', 'in:card,cod'],
                'promo_applied' => ['nullable', 'boolean'],
                'items' => ['nullable', 'array', 'max:30'],
                'items.*.id' => ['nullable', 'integer'],
                'items.*.name' => ['required_with:items', 'string', 'max:255'],
                'items.*.category' => ['nullable', 'string', 'max:50'],
                'items.*.price' => ['required_with:items', 'numeric', 'min:0', 'max:10000'],
                'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:50'],
                'items.*.image' => ['nullable', 'string', 'max:500'],
            ],
            [
                'parent_name.required' => 'Please enter your name.',
                'pet_name.required' => 'Please enter your pet’s name.',
                'pet_type.in' => 'Pet type must be either cat or dog.',
                'phone.required' => 'Please enter a contact phone number for delivery.',
                'phone.min' => 'Please enter a valid contact phone number.',
                'address.required' => 'Please enter your delivery address.',
                'address.min' => 'Please enter a complete delivery address.',
                'delivery_day.required' => 'Please select a chilled delivery day.',
                'frequency.in' => 'Please choose either subscription or one-time delivery.',
                'payment_method.in' => 'Please choose either card or cash on delivery.',
                'items.*.quantity.min' => 'Item quantity must be at least 1.',
                'items.*.quantity.max' => 'Maximum quantity per item is 50.',
            ]
        );

        $rawItems = $validated['items'] ?? [];
        if (count($rawItems) === 0) {
            $rawItems = [
                [
                    'id' => 1,
                    'name' => 'Wayora Fresh Tasting Box',
                    'category' => ($validated['pet_type'] ?? 'cat') === 'dog' ? 'Dogs' : 'Cats',
                    'price' => 48.00,
                    'quantity' => 1,
                    'image' => 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=400&q=80',
                ],
            ];
        }

        $subtotal = 0.0;
        foreach ($rawItems as $item) {
            $subtotal += ((float) $item['price']) * ((int) $item['quantity']);
        }
        $subtotal = round($subtotal, 2);

        $promoApplied = (bool) ($validated['promo_applied'] ?? false);
        $discountAmount = $promoApplied ? round($subtotal * 0.20, 2) : 0.0;
        $shippingFee = $subtotal >= 50.0 ? 0.0 : 5.0;
        $totalAmount = max(0.0, round($subtotal - $discountAmount + $shippingFee, 2));

        try {
            $authUser = $request->user('sanctum');

            $order = DB::transaction(function () use (
                $validated,
                $authUser,
                $rawItems,
                $subtotal,
                $discountAmount,
                $shippingFee,
                $totalAmount
            ) {
                $orderNumber = 'WAY-'.random_int(10000, 99999);
                while (Order::where('order_number', $orderNumber)->exists()) {
                    $orderNumber = 'WAY-'.random_int(10000, 99999);
                }

                $order = Order::create([
                    'user_id' => $authUser?->id,
                    'order_number' => $orderNumber,
                    'parent_name' => trim($validated['parent_name']),
                    'email' => isset($validated['email']) && trim($validated['email']) !== ''
                        ? strtolower(trim($validated['email']))
                        : $authUser?->email,
                    'pet_name' => trim($validated['pet_name']),
                    'pet_type' => $validated['pet_type'] ?? 'cat',
                    'phone' => trim($validated['phone']),
                    'address' => trim($validated['address']),
                    'instructions' => isset($validated['instructions']) ? trim($validated['instructions']) : null,
                    'delivery_day' => $validated['delivery_day'] ?? 'Standard Delivery',
                    'delivery_slot' => $validated['delivery_slot'] ?? 'Standard Window',
                    'frequency' => $validated['frequency'] ?? 'subscription',
                    'payment_method' => $validated['payment_method'] ?? 'card',
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'shipping_fee' => $shippingFee,
                    'total_amount' => $totalAmount,
                    'status' => 'packed',
                    'chilled_temp' => '3.2°C',
                ]);

                foreach ($rawItems as $item) {
                    $unitPrice = round((float) $item['price'], 2);
                    $qty = (int) $item['quantity'];

                    OrderItem::create([
                        'order_id' => $order->id,
                        'recipe_id' => $item['id'] ?? null,
                        'recipe_name' => $item['name'],
                        'category' => $item['category'] ?? null,
                        'unit_price' => $unitPrice,
                        'quantity' => $qty,
                        'line_total' => round($unitPrice * $qty, 2),
                        'image' => $item['image'] ?? null,
                    ]);
                }

                return $order->load('items');
            });

            return response()->json([
                'success' => true,
                'message' => 'Fresh bowl order confirmed and sent to our steam kitchen!',
                'order' => $order,
            ], 201);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'creating order',
                'Unable to place your order right now. Please try again in a moment.'
            );
        }
    }

    /**
     * List recent orders for the authenticated Pet Parent.
     */
    public function myOrders(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (! $user) {
                return $this->errorResponse(
                    'Session expired or unauthorized. Please sign in again.',
                    401,
                    'UNAUTHENTICATED'
                );
            }

            $orders = Order::with('items')
                ->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->orWhere('email', $user->email);
                })
                ->latest()
                ->take(15)
                ->get();

            return response()->json([
                'success' => true,
                'orders' => $orders,
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'fetching user orders',
                'Unable to load your order history right now.'
            );
        }
    }

    /**
     * Track an order by its order number (e.g. WAY-84920).
     */
    public function show(string $orderNumber): JsonResponse
    {
        $cleanNumber = strtoupper(trim($orderNumber));

        if ($cleanNumber === '' || strlen($cleanNumber) > 32 || ! preg_match('/^[A-Z0-9-]+$/', $cleanNumber)) {
            return $this->errorResponse(
                'Invalid order number format. Example: WAY-90715.',
                400,
                'INVALID_ORDER_NUMBER'
            );
        }

        try {
            $order = Order::with('items')
                ->where('order_number', $cleanNumber)
                ->first();

            if (! $order) {
                return $this->errorResponse(
                    'Order not found. Please check your order number.',
                    404,
                    'ORDER_NOT_FOUND'
                );
            }

            return response()->json([
                'success' => true,
                'order' => $order,
            ]);
        } catch (\Throwable $e) {
            return $this->handleServerException(
                $e,
                'looking up order',
                'Unable to look up that order right now.'
            );
        }
    }
}
