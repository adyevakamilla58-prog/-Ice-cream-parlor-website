<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
/**
 * @group Заказы
 *
 * Оформление и просмотр заказов
 */
class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}
    /**
     * Создать новый заказ
     *
     * Оформляет заказ из корзины с имитацией оплаты картой.
     * После успешной оплаты корзина очищается.
     *
     * @authenticated
     *
     * @bodyParam cafe_id integer required ID кафе
     * @bodyParam contact_name string required
     * @bodyParam contact_phone string required
     * @bodyParam contact_email string required
     * @bodyParam scheduled_at string|null Дата и время (ISO)
     * @bodyParam comment string|null Комментарий к заказу
     * @bodyParam cart array required Массив товаров из корзины
     * @bodyParam cart.*.id integer required
     * @bodyParam cart.*.quantity integer required
     *
     * @bodyParam card_number string required (имитация: начинается с 4)
     * @bodyParam card_expiry string required (MM/YY)
     * @bodyParam card_cvv string required
     *
     * @response 201 {
     *   "message": "Заказ успешно оформлен",
     *   "order_number": "SB-20250622-ABC123",
     *   "order_id": 45,
     *   "total": 1250.50
     * }
     * @response 422 Ошибки валидации
     * @response 402 Платёж отклонён
     * @response 500 Ошибка сервера
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cafe_id'         => 'required|exists:cafes,id',
            'contact_name'    => 'required|string|max:160',
            'contact_phone'   => 'required|string|max:20',
            'contact_email'   => 'required|email|max:150',
            'scheduled_at'    => 'nullable|date|after:now',
            'comment'         => 'nullable|string|max:500',
            'cart'            => 'required|array|min:1',
            'cart.*.id'       => 'required|integer',
            'cart.*.quantity' => 'required|integer|min:1|max:100',

            'card_number'     => 'required|string|size:19',
            'card_expiry'     => 'required|string|size:5',
            'card_cvv'        => 'required|string|size:3',
        ], [
            'cafe_id.required'     => 'Выберите кафе',
            'contact_name.required'=> 'Укажите имя',
            'contact_phone.required'=> 'Укажите телефон',
            'contact_email.required'=> 'Укажите email',
            'cart.required'        => 'Корзина пуста',
            'card_number.size'     => 'Неверный номер карты',
            'card_expiry.size'     => 'Неверный срок карты',
            'card_cvv.size'        => 'Неверный CVV',
        ]);

        try {
            $order = $this->orderService->createOrder($validated, $validated['cart']);
            $paymentSuccess = $this->processPayment($validated['card_number'], $order->total_amount);

            if (!$paymentSuccess) {
                $order->update(['status' => 'cancelled']);
                return response()->json([
                    'message' => 'Платёж отклонён. Проверьте данные карты.',
                ], 402);
            }

            $this->orderService->markAsPaid($order);

            if (Auth::check()) {
                DB::table('cart_items')
                    ->where('user_id', Auth::id())
                    ->delete();
                session()->forget('cart');
            }

            return response()->json([
                'message'      => 'Заказ успешно оформлен',
                'order_number' => $order->order_number,
                'order_id'     => $order->id,
                'total'        => (float) $order->total_amount,
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Ошибка оформления заказа',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Order creation error', [
                'message' => $e->getMessage(),
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'message' => 'Ошибка при оформлении заказа. Попробуйте позже.',
            ], 500);
        }
    }

    /**
     * Получить все заказы текущего пользователя
     *
     * @authenticated
     *
     * @response 200 {
     *   "orders": [
     *     {
     *       "id": 45,
     *       "order_number": "SB-...",
     *       "status": "pending",
     *       "status_label": "Ожидает подтверждения",
     *       ...
     *     }
     *   ]
     * }
     */
    public function myOrders(): JsonResponse
    {
        if (!Auth::check()) {
            return response()->json(['orders' => []]);
        }

        $orders = Order::with(['cafe', 'items'])
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($order) => [
                'id'             => $order->id,
                'order_number'   => $order->order_number,
                'cafe_name'      => $order->cafe?->name ?? 'Не указано',
                'total_amount'   => (float) $order->total_amount,
                'status'         => $order->status,
                'status_label'   => $order->getStatusLabel(),
                'payment_status' => $order->payment_status,
                'payment_status_label' => $order->getPaymentStatusLabel(),
                'scheduled_at'   => $order->scheduled_at?->toISOString(),
                'created_at'     => $order->created_at->toISOString(),
                'can_change_status' => [
                    'accepted'  => $order->canChangeStatus(Order::STATUS_ACCEPTED),
                    'preparing' => $order->canChangeStatus(Order::STATUS_PREPARING),
                    'ready'     => $order->canChangeStatus(Order::STATUS_READY),
                    'completed' => $order->canChangeStatus(Order::STATUS_COMPLETED),
                    'cancelled' => $order->canChangeStatus(Order::STATUS_CANCELLED),
                ],
                'items' => $order->items->map(fn($item) => [
                    'id'       => $item->id,
                    'name'     => $item->name,
                    'quantity' => $item->quantity,
                    'price'    => (float) $item->price,
                    'total'    => (float) $item->total,
                    'image'    => $item->product?->image,
                ]),
            ]);

        return response()->json(['orders' => $orders]);
    }
    /**
     * Получить детальную информацию по одному заказу
     *
     * Только для владельца заказа.
     *
     * @authenticated
     * @urlParam orderId integer required
     *
     * @response 200 Подробная информация о заказе
     * @response 403 Доступ запрещён (не свой заказ)
     * @response 404 Заказ не найден
     */
    public function updateStatus(Request $request, int $orderId): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:accepted,preparing,ready,completed,cancelled',
        ]);

        $order = Order::findOrFail($orderId);

        if (!$order->canChangeStatus($validated['status'])) {
            return response()->json([
                'error' => 'Нельзя изменить статус на "' . $validated['status'] . '"',
                'current_status' => $order->status,
            ], 400);
        }

        $order->update([
            'status' => $validated['status'],
        ]);

        Log::info('Order status updated', [
            'order_id' => $order->id,
            'old_status' => $order->getOriginal('status'),
            'new_status' => $validated['status'],
        ]);

        return response()->json([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'status' => $order->status,
                'status_label' => $order->getStatusLabel(),
            ],
        ]);
    }

    public function show(int $orderId): JsonResponse
    {
        $order = Order::with(['items.product', 'cafe', 'user'])
            ->findOrFail($orderId);

        // Проверяем, что заказ принадлежит пользователю
        if ($order->user_id !== Auth::id()) {
            return response()->json(['error' => 'Доступ запрещен'], 403);
        }

        return response()->json([
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'status_label' => $order->getStatusLabel(),
                'payment_status' => $order->payment_status,
                'payment_status_label' => $order->getPaymentStatusLabel(),
                'total_amount' => $order->total_amount,
                'cafe' => [
                    'id' => $order->cafe?->id,
                    'name' => $order->cafe?->name,
                    'address' => $order->cafe?->address,
                ],
                'contact' => [
                    'name' => $order->contact_name,
                    'phone' => $order->contact_phone,
                    'email' => $order->contact_email,
                ],
                'scheduled_at' => $order->scheduled_at?->format('d.m.Y H:i'),
                'comment' => $order->comment,
                'created_at' => $order->created_at->format('d.m.Y H:i'),
                'items' => $order->items->map(fn($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'price' => $item->price,
                    'quantity' => $item->quantity,
                    'total' => $item->total,
                    'image' => $item->product?->image,
                ]),
            ],
        ]);
    }
    /**
     * Обновить статус заказа (для пользователя)
     *
     * @authenticated
     * @urlParam orderId integer required
     * @bodyParam status string required (accepted, preparing, ready, completed, cancelled)
     */
    private function processPayment(string $cardNumber, float $amount): bool
    {
        sleep(1);
        return str_starts_with($cardNumber, '4');
    }
}
