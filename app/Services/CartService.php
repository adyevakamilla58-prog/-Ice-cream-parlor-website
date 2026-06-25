<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class CartService
{

    public function getCart(): array
    {
        if (Auth::check()) {
            return $this->getCartFromDatabase();
        }

        return $this->getCartFromSession();
    }

    public function addProduct(int $productId, int $quantity = 1): bool
    {
        $product = Product::findOrFail($productId);

        if (Auth::check()) {
            return $this->addToDatabase($product, $quantity);
        }

        return $this->addToSession($product, $quantity);
    }

    public function updateQuantity(int $productId, int $quantity): bool
    {
        if ($quantity <= 0) {
            return $this->removeProduct($productId);
        }

        if (Auth::check()) {
            return $this->updateInDatabase($productId, $quantity);
        }

        return $this->updateInSession($productId, $quantity);
    }

    public function removeProduct(int $productId): bool
    {
        if (Auth::check()) {
            return $this->removeFromDatabase($productId);
        }

        return $this->removeFromSession($productId);
    }
    public function clearCart(): bool
    {
        if (Auth::check()) {
            return $this->clearDatabase();
        }

        return $this->clearSession();
    }

    private function getCartFromDatabase(): array
    {
        $items = CartItem::with('product')
            ->where('user_id', Auth::id())
            ->get();

        return $items->map(fn($item) => $this->formatItem($item))->all();
    }

    private function addToDatabase(Product $product, int $quantity): bool
    {
        $cartItem = CartItem::where('user_id', Auth::id())
            ->where('product_id', $product->id)
            ->first();

        if ($cartItem) {
            $cartItem->quantity = min($cartItem->quantity + $quantity, 100);
            $cartItem->save();
        } else {
            CartItem::create([
                'user_id'    => Auth::id(),
                'product_id' => $product->id,
                'quantity'   => $quantity,
            ]);
        }

        return true;
    }

    private function updateInDatabase(int $productId, int $quantity): bool
    {
        $cartItem = CartItem::where('user_id', Auth::id())
            ->where('product_id', $productId)
            ->first();

        if (!$cartItem) {
            return false;
        }

        $cartItem->quantity = min($quantity, 100);
        $cartItem->save();

        return true;
    }

    private function removeFromDatabase(int $productId): bool
    {
        CartItem::where('user_id', Auth::id())
            ->where('product_id', $productId)
            ->delete();

        return true;
    }

    private function clearDatabase(): bool
    {
        CartItem::where('user_id', Auth::id())->delete();
        return true;
    }

    private function getCartFromSession(): array
    {
        return Session::get('cart', []);
    }

    private function addToSession(Product $product, int $quantity): bool
    {
        $cart = Session::get('cart', []);
        $found = false;

        foreach ($cart as &$item) {
            if ($item['id'] == $product->id) {
                $item['quantity'] = min($item['quantity'] + $quantity, 100);
                $found = true;
                break;
            }
        }
        unset($item);

        if (!$found) {
            $cart[] = $this->formatSessionItem($product, $quantity);
        }

        Session::put('cart', $cart);
        return true;
    }

    private function updateInSession(int $productId, int $quantity): bool
    {
        $cart = Session::get('cart', []);

        foreach ($cart as &$item) {
            if ($item['id'] == $productId) {
                $item['quantity'] = min($quantity, 100);
                break;
            }
        }
        unset($item);

        Session::put('cart', $cart);
        return true;
    }

    private function removeFromSession(int $productId): bool
    {
        $cart = Session::get('cart', []);
        $cart = collect($cart)
            ->filter(fn($item) => $item['id'] != $productId)
            ->values()
            ->all();

        Session::put('cart', $cart);
        return true;
    }

    private function clearSession(): bool
    {
        Session::forget('cart');
        return true;
    }

    private function formatItem(CartItem $item): array
    {
        return [
            'id'          => $item->product_id,
            'name'        => $item->product->name,
            'price'       => (float) $item->product->price,
            'quantity'    => $item->quantity,
            'image'       => $item->product->image ? asset($item->product->image) : null,
            'description' => $item->product->description,
            'format'      => $item->product->format,
        ];
    }

    private function formatSessionItem(Product $product, int $quantity): array
    {
        return [
            'id'          => $product->id,
            'name'        => $product->name,
            'price'       => (float) $product->price,
            'quantity'    => $quantity,
            'image'       => $product->image ? asset($product->image) : null,
            'description' => $product->description,
            'format'      => $product->format,
        ];
    }
}
