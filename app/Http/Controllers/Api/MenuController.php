<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
/**
 * @group Меню
 *
 * Работа с каталогом товаров (меню)
 */
class MenuController extends Controller
{
    /**
     * Получить список товаров с фильтрами
     *
     * @queryParam format string Фильтр по формату (scoops, cake и т.д.)
     * @queryParam category_id integer Фильтр по категории
     * @queryParam new boolean Только новинки
     * @queryParam promo boolean Только акционные
     * @queryParam search string Поиск по названию
     * @queryParam sort string Поле для сортировки
     *
     * @response 200 {
     *   "products": [ProductResource],
     *   "count": 15
     * }
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with('category')
            ->where('is_active', true);

        // фильтр по формату
        if ($request->filled('format')) {
            $query->where('format', $request->format);
        }

        // фильтр по категории
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // только новые
        if ($request->boolean('new')) {
            $query->where('is_new', true);
        }

        // только акционные
        if ($request->boolean('promo')) {
            $query->where('is_promo', true);
        }

        // поиск по названию
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // сортировка
        $sortBy = $request->get('sort', 'created_at');
        $sortOrder = $request->get('order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $products = $query->get();

        return response()->json([
            'products' => ProductResource::collection($products),
            'count'    => $products->count(),
        ]);
    }
    /**
     * Получить один продукт по slug
     *
     * @urlParam slug string required
     *
     * @response 200 {"product": ProductResource}
     * @response 404 Товар не найден
     */
    public function show(string $slug): JsonResponse
    {
        $product = Product::query()
            ->with('category')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return response()->json([
            'product' => new ProductResource($product),
        ]);
    }

    /**
     * Получить новинки
     *
     * @response 200 {
     *   "products": [ProductResource],
     *   "count": 5
     * }
     */
    public function newProducts(): JsonResponse
    {
        $products = Product::query()
            ->with('category')
            ->where('is_new', true)
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'products' => ProductResource::collection($products),
            'count'    => $products->count(),
        ]);
    }
}
