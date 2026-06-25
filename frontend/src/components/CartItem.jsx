import { useCart } from '../context/CartContext';

export default function CartItem({ item }) {
    const { updateQuantity, removeFromCart } = useCart();

    const handleIncrement = () => {
        updateQuantity(item.id, item.quantity + 1);
    };

    const handleDecrement = () => {
        if (item.quantity > 1) {
            updateQuantity(item.id, item.quantity - 1);
        } else {
            removeFromCart(item.id);
        }
    };

    const handleRemove = () => {
        if (window.confirm('Удалить товар из корзины?')) {
            removeFromCart(item.id);
        }
    };

    return (
        <div className="cart-item-card">
            <div className="item-img">
                <img 
                    src={item.image || '/img/grid-img.png'} 
                    alt={item.name} 
                />
            </div>
            
            <div className="item-info">
                <h3>{item.name}</h3>
                <span className="item-price-one">
                    {new Intl.NumberFormat('ru-RU').format(item.price)} ₽ / шт
                </span>
            </div>

            <div className="item-actions">
                <div className="quantity-control">
                    <button 
                        className="qty-btn" 
                        onClick={handleDecrement}
                    >
                        −
                    </button>
                    <span className="qty-val">{item.quantity}</span>
                    <button 
                        className="qty-btn" 
                        onClick={handleIncrement}
                    >
                        +
                    </button>
                </div>

                <span className="item-sum">
                    {new Intl.NumberFormat('ru-RU').format(item.price * item.quantity)} ₽
                </span>

                <button 
                    className="item-remove" 
                    onClick={handleRemove}
                    title="Удалить"
                >
                    ×
                </button>
            </div>
        </div>
    );
}