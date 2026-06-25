<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{

    public function createOrder(array $data, array $cartItems): Order
    {
        return DB::transaction(function () use ($data, $cartItems) {
            // 1. Проверяем наличие товаров и считаем сумму
            $orderItems = [];
            $totalAmount = 0;

            foreach ($cartItems as $cartItem) {
                $product = Product::findOrFail($cartItem['id']);

                if (!$product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => ["Товар \"{$product->name}\" больше недоступен"],
                    ]);
                }

                $itemTotal = $product->price * $cartItem['quantity'];
                $totalAmount += $itemTotal;

                $orderItems[] = [
                    'product_id' => $product->id,
                    'name'       => $product->name,
                    'price'      => $product->price,
                    'quantity'   => $cartItem['quantity'],
                    'total'      => $itemTotal,
                ];
            }

            if (empty($orderItems)) {
                throw ValidationException::withMessages([
                    'cart' => ['Корзина пуста'],
                ]);
            }

            $order = Order::create([
                'order_number'   => Order::generateOrderNumber(),
                'user_id'        => Auth::id(),
                'cafe_id'        => $data['cafe_id'],
                'contact_name'   => $data['contact_name'],
                'contact_phone'  => $data['contact_phone'],
                'contact_email'  => $data['contact_email'],
                'total_amount'   => $totalAmount,
                'status'         => 'pending',
                'payment_status' => 'pending',
                'scheduled_at'   => $data['scheduled_at'] ?? null,
                'comment'        => $data['comment'] ?? null,
            ]);

            // 3. Создаём позиции заказа
            foreach ($orderItems as $item) {
                $order->items()->create($item);
            }

            return $order;
        });
    }

    public function markAsPaid(Order $order): Order
    {
        $order->update([
            'payment_status' => 'paid',
            'status'         => 'preparing',
        ]);

        return $order->fresh();
    }
}
