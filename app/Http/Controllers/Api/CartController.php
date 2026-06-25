<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
/**
 * @group Корзина
 *
 * Работа с корзиной пользователя.
 * Поддерживает как авторизованных пользователей, так и гостей (через сессию).
 */
class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService
    ) {}
    /**
     * Получить содержимое корзины
     *
     * @response 200 {
     *   "cart": [array of items],
     *   "total": 1250.50,
     *   "count": 3
     * }
     */
    public function index(): JsonResponse
    {
        $cart = $this->cartService->getCart();

        $total = collect($cart)->sum(fn($item) => $item['price'] * $item['quantity']);
        $count = collect($cart)->sum('quantity');

        return response()->json([
            'cart'  => $cart,
            'total' => $total,
            'count' => $count,
        ]);
    }

    /**
     * Добавить товар в корзину
     *
     * @bodyParam product_id integer required
     * @bodyParam quantity integer optional (по умолчанию 1)
     *
     * @response 200 {"success": true}
     */
    public function add(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'integer|min:1|max:100',
        ]);

        $this->cartService->addProduct(
            $validated['product_id'],
            $validated['quantity'] ?? 1
        );

        return response()->json(['success' => true]);
    }
    /**
     * Обновить количество товара
     *
     * @urlParam productId integer required
     * @bodyParam quantity integer required
     *
     * @response 200 {"success": true}
     */
    public function update(Request $request, int $productId): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => 'integer|min:0|max:100',
        ]);

        $this->cartService->updateQuantity($productId, $validated['quantity']);

        return response()->json(['success' => true]);
    }

    /**
     * Удалить товар из корзины
     *
     * @urlParam productId integer required
     *
     * @response 200 {"success": true}
     */
    public function remove(int $productId): JsonResponse
    {
        $this->cartService->removeProduct($productId);

        return response()->json(['success' => true]);
    }
    /**
     * Полностью очистить корзину
     *
     * @response 200 {"success": true}
     */
    public function clear(): JsonResponse
    {
        $this->cartService->clearCart();

        return response()->json(['success' => true]);
    }
}
