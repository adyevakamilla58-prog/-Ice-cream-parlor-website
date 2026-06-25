<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
/**
 * @group Кухня / Панель сотрудников
 *
 * Эндпоинты для сотрудников кафе (кондитеры, администраторы).
 * Требует middleware `staff`.
 */
class KitchenController extends Controller
{
    /**
     * Получить список активных заказов для кухни
     *
     * Возвращает заказы в статусах: pending, accepted, preparing, ready.
     * Используется в панели кондитера.
     *
     * @authenticated
     * @middleware staff
     *
     * @response 200 {
     *   "orders": [
     *     {
     *       "id": 45,
     *       "order_number": "SB-...",
     *       "status": "preparing",
     *       "status_label": "Готовится",
     *       "cafe_name": "...",
     *       "items": [...]
     *     }
     *   ]
     * }
     */
    public function activeOrders(): JsonResponse
    {
        $orders = Order::with(['items', 'cafe'])
            ->whereIn('status', [
                Order::STATUS_PENDING,
                Order::STATUS_ACCEPTED,
                Order::STATUS_PREPARING,
                Order::STATUS_READY,
            ])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn($order) => [
                'id'             => $order->id,
                'order_number'   => $order->order_number,
                'status'         => $order->status,
                'status_label'   => $order->getStatusLabel(),
                'cafe_name'      => $order->cafe?->name ?? 'Не указано',
                'total_amount'   => (float) $order->total_amount,
                'scheduled_at'   => $order->scheduled_at?->format('H:i'),
                'created_at'     => $order->created_at->format('H:i'),
                'comment'        => $order->comment,
                'items'          => $order->items->map(fn($item) => [
                    'name'     => $item->name,
                    'quantity' => $item->quantity,
                    'price'    => (float) $item->price,
                ]),
            ]);

        return response()->json(['orders' => $orders]);
    }
    /**
     * Получить детальную информацию по заказу (для кухни)
     *
     * @authenticated
     * @middleware staff
     * @urlParam orderId integer required
     */
    public function updateStatus(Request $request, int $orderId): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:accepted,preparing,ready,completed,cancelled',
        ]);

        $order = Order::findOrFail($orderId);

        // проверка можно ли изменить статус
        if (!$order->canChangeStatus($validated['status'])) {
            return response()->json([
                'error' => 'Нельзя изменить статус на "' . $validated['status'] . '"',
                'current_status' => $order->status,
            ], 400);
        }

        $oldStatus = $order->status;
        $order->update(['status' => $validated['status']]);

        Log::info('Order status updated by staff', [
            'order_id'   => $order->id,
            'order_number' => $order->order_number,
            'old_status' => $oldStatus,
            'new_status' => $validated['status'],
            'staff_id'   => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'order'   => [
                'id'           => $order->id,
                'status'       => $order->status,
                'status_label' => $order->getStatusLabel(),
            ],
        ]);
    }


    public function show(int $orderId): JsonResponse
    {
        $order = Order::with(['items', 'cafe'])
            ->findOrFail($orderId);

        return response()->json([
            'order' => [
                'id'             => $order->id,
                'order_number'   => $order->order_number,
                'status'         => $order->status,
                'status_label'   => $order->getStatusLabel(),
                'cafe'           => [
                    'name'    => $order->cafe?->name,
                    'address' => $order->cafe?->address,
                ],
                'contact'        => [
                    'name'  => $order->contact_name,
                    'phone' => $order->contact_phone,
                ],
                'scheduled_at'   => $order->scheduled_at?->format('d.m.Y H:i'),
                'comment'        => $order->comment,
                'created_at'     => $order->created_at->format('d.m.Y H:i'),
                'items'          => $order->items->map(fn($item) => [
                    'id'       => $item->id,
                    'name'     => $item->name,
                    'quantity' => $item->quantity,
                    'price'    => (float) $item->price,
                    'total'    => (float) $item->total,
                ]),
            ],
        ]);
    }
    /**
     * Изменить статус заказа
     *
     * Позволяет переводить заказ по разрешённым переходам (см. модель Order).
     *
     * @authenticated
     * @middleware staff
     *
     * @urlParam orderId integer required
     * @bodyParam status string required accepted|preparing|ready|completed|cancelled
     *
     * @response 200 {"success": true, "order": {...}}
     * @response 400 Нельзя изменить статус
     */
}
