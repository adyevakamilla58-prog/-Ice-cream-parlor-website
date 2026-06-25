<?php

namespace Tests\Unit\Services;

use App\Models\Cafe;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $orderService;
    private User $user;
    private Cafe $cafe;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        if (!request()->hasSession()) {
            request()->setLaravelSession(app('session.store'));
        }

        $this->orderService = app(OrderService::class);

        $category = Category::create([
            'name' => 'Шарики',
            'slug' => 'scoops',
            'is_active' => true,
        ]);

        $this->user = User::create([
            'first_name' => 'Test',
            'last_name'  => 'User',
            'email'      => 'test@example.com',
            'password'   => bcrypt('secret'),
            'role'       => 'user',
            'is_active'  => true,
        ]);

        $this->cafe = Cafe::create([
            'name'      => 'Тестовое кафе',
            'address'   => 'Ижевск, ул. Тестовая, 1',
            'lat'       => 56.835,
            'lng'       => 53.207,
            'opens_at'  => '09:00',
            'closes_at' => '21:00',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'name'        => 'Пломбир',
            'slug'        => 'plombir-test',
            'price'       => 150.00,
            'format'      => 'scoops',
            'is_active'   => true,
            'category_id' => $category->id,
        ]);

        Auth::login($this->user);
    }

    public function test_it_can_create_an_order(): void
    {
        $data = [
            'cafe_id'       => $this->cafe->id,
            'contact_name'  => 'Камилла',
            'contact_phone' => '+79991234567',
            'contact_email' => 'kamilla@example.com',
            'scheduled_at'  => null,
            'comment'       => 'Без сахара',
        ];

        $cartItems = [
            ['id' => $this->product->id, 'quantity' => 2],
        ];

        $order = $this->orderService->createOrder($data, $cartItems);

        $this->assertInstanceOf(Order::class, $order);
        $this->assertEquals($this->user->id, $order->user_id);
        $this->assertEquals($this->cafe->id, $order->cafe_id);
        $this->assertEquals(300.00, (float) $order->total_amount);
        $this->assertEquals('pending', $order->status);
        $this->assertEquals('pending', $order->payment_status);

        $this->assertDatabaseHas('order_items', [
            'order_id'   => $order->id,
            'product_id' => $this->product->id,
            'quantity'   => 2,
        ]);
    }

    public function test_it_generates_unique_order_number(): void
    {
        $data = [
            'cafe_id'       => $this->cafe->id,
            'contact_name'  => 'Test',
            'contact_phone' => '123',
            'contact_email' => 'a@b.com',
        ];
        $cartItems = [['id' => $this->product->id, 'quantity' => 1]];

        $order1 = $this->orderService->createOrder($data, $cartItems);
        $order2 = $this->orderService->createOrder($data, $cartItems);

        $this->assertNotEquals($order1->order_number, $order2->order_number);
    }

    public function test_it_can_mark_order_as_paid(): void
    {
        $order = $this->orderService->createOrder(
            [
                'cafe_id'       => $this->cafe->id,
                'contact_name'  => 'Test',
                'contact_phone' => '123',
                'contact_email' => 'a@b.com',
            ],
            [['id' => $this->product->id, 'quantity' => 1]]
        );

        $this->assertEquals('pending', $order->payment_status);

        $paidOrder = $this->orderService->markAsPaid($order);

        $this->assertEquals('paid', $paidOrder->payment_status);
        $this->assertEquals('preparing', $paidOrder->status);
    }

    public function test_it_throws_exception_for_empty_cart(): void
    {
        $this->expectException(ValidationException::class);

        $this->orderService->createOrder(
            [
                'cafe_id'       => $this->cafe->id,
                'contact_name'  => 'Test',
                'contact_phone' => '123',
                'contact_email' => 'a@b.com',
            ],
            []
        );
    }
}
