import { useCart } from '../context/CartContext';
import { Link, useNavigate } from 'react-router-dom';
import CartItem from '../components/CartItem';

export default function CartPage() {
    const { cart, loading, clearCart, total, count } = useCart();
    const navigate = useNavigate();

    const handleClearCart = () => {
        if (window.confirm('Точно очистить всю корзину?')) {
            clearCart();
        }
    };

    if (loading) {
        return (
            <div className="cart-page section_padding">
                <h1 className="cart-title">ВАША КОРЗИНА</h1>
                <div className="loading">Загрузка корзины...</div>
            </div>
        );
    }

    if (cart.length === 0) {
        return (
            <div className="cart-page section_padding">
                <h1 className="cart-title">ВАША КОРЗИНА</h1>
                <div className="cart-empty-wrapper">
                    <div className="cart-empty">
                        <img 
                            src="/img/user.png" 
                            alt="Empty" 
                            style={{ width: '150px', opacity: 0.5, marginBottom: '20px' }} 
                        />
                        <h2>Корзина пуста</h2>
                        <p>Добавьте что-нибудь вкусное из меню!</p>
                        <Link to="/menu" className="auth-btn" style={{ marginTop: '20px', display: 'inline-block' }}>
                            Перейти в меню
                        </Link>
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="cart-page section_padding">
            <h1 className="cart-title">ВАША КОРЗИНА</h1>
            
            <div className="cart-container">
                <div className="cart-items">
                    {cart.map(item => (
                        <CartItem key={item.id} item={item} />
                    ))}
                </div>

                <div className="cart-summary summary-card">
                    <h3>Итого:</h3>
                    <div className="summary-price">
                        {new Intl.NumberFormat('ru-RU').format(total)} ₽
                    </div>
                    <div className="summary-count">
                        {count} {count === 1 ? 'товар' : count < 5 ? 'товара' : 'товаров'}
                    </div>
                    
                    <button 
                        className="auth-btn checkout-btn" 
                        onClick={() => navigate('/checkout')}
                        style={{ width: '100%', marginBottom: '15px' }}
                    >
                        Оформить заказ
                    </button>
                    
                    <button 
                        type="button" 
                        className="clear-btn" 
                        onClick={handleClearCart}
                    >
                        Очистить корзину
                    </button>
                </div>
            </div>
        </div>
    );
}