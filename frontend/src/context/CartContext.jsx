import { createContext, useContext, useState, useEffect, useCallback } from 'react';

const CartContext = createContext();

export function useCart() {
    const context = useContext(CartContext);
    if (!context) {
        throw new Error('useCart must be used within a CartProvider');
    }
    return context;
}

export function CartProvider({ children }) {
    const [cart, setCart] = useState([]);
    const [loading, setLoading] = useState(true);

    const API_URL = 'http://localhost:8000';

    useEffect(() => {
        loadCart();
    }, []);

    const loadCart = async () => {
        try {
            const response = await fetch(`${API_URL}/api/cart`, {
                method: 'GET',
                credentials: 'include',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                }
            });

            if (response.ok) {
                const data = await response.json();
                setCart(data.cart);
            }
        } catch (error) {
            console.error('Ошибка загрузки корзины:', error);
        } finally {
            setLoading(false);
        }
    };

    const addToCart = useCallback(async (productId, quantity = 1) => {
        try {
            const response = await fetch(`${API_URL}/api/cart/add`, {
                method: 'POST',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: quantity,
                }),
            });

            if (response.ok) {
                await loadCart();
                return true;
            }
        } catch (error) {
            console.error('Ошибка добавления в корзину:', error);
        }
        return false;
    }, []);

    const updateQuantity = useCallback(async (productId, quantity) => {
        try {
            const response = await fetch(`${API_URL}/api/cart/update/${productId}`, {
                method: 'PUT',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ quantity }),
            });

            if (response.ok) {
                await loadCart();
            }
        } catch (error) {
            console.error('Ошибка обновления количества:', error);
        }
    }, []);

    const removeFromCart = useCallback(async (productId) => {
        try {
            const response = await fetch(`${API_URL}/api/cart/remove/${productId}`, {
                method: 'DELETE',
                credentials: 'include',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                }
            });

            if (response.ok) {
                await loadCart();
            }
        } catch (error) {
            console.error('Ошибка удаления из корзины:', error);
        }
    }, []);

    const clearCart = useCallback(async () => {
        try {
            const response = await fetch(`${API_URL}/api/cart/clear`, {
                method: 'DELETE',
                credentials: 'include',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                }
            });

            if (response.ok) {
                setCart([]);
            }
        } catch (error) {
            console.error('Ошибка очистки корзины:', error);
        }
    }, []);

    const total = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
    const count = cart.reduce((sum, item) => sum + item.quantity, 0);

    return (
        <CartContext.Provider
            value={{
                cart,
                loading,
                addToCart,
                updateQuantity,
                removeFromCart,
                clearCart,
                total,
                count,
            }}
        >
            {children}
        </CartContext.Provider>
    );
}