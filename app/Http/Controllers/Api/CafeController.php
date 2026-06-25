<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cafe;
use Illuminate\Http\JsonResponse;
/**
 * @group Кафе
 *
 * Управление информацией о кафе
 */
class CafeController extends Controller
{
    /**
     * Получить список активных кафе
     *
     * Возвращает все активные кафе с координатами и графиком работы.
     * Используется на странице выбора кафе при оформлении заказа.
     *
     * @response 200 {
     *   "cafes": [
     *     {
     *       "id": 1,
     *       "name": "Sweet Bear - Центральное",
     *       "address": "Ижевск, ул. Пушкина, 100",
     *       "lat": 56.8527,
     *       "lng": 53.2049,
     *       "opens_at": "09:00",
     *       "closes_at": "21:00",
     *       "phone": "+79991234567"
     *     }
     *   ]
     * }
     */
    public function index(): JsonResponse
    {
        $cafes = Cafe::active()
            ->orderBy('name')
            ->get()
            ->map(fn($cafe) => [
                'id'        => $cafe->id,
                'name'      => $cafe->name,
                'address'   => $cafe->address,
                'lat'       => (float) $cafe->lat,
                'lng'       => (float) $cafe->lng,
                'opens_at'  => $cafe->opens_at,
                'closes_at' => $cafe->closes_at,
                'phone'     => $cafe->phone,
            ]);

        return response()->json(['cafes' => $cafes]);
    }
}
