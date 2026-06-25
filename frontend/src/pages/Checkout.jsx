import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useCart } from '../context/CartContext';

export default function CheckoutPage() {
    const navigate = useNavigate();
    const { cart, total, count, clearCart, loading: cartLoading } = useCart();

    const API_URL = 'http://localhost:8000';

    // Состояния
    const [user, setUser] = useState(null);
    const [cafes, setCafes] = useState([]);
    const [selectedCafe, setSelectedCafe] = useState(null);
    const [timeType, setTimeType] = useState('asap');
    const [scheduledTime, setScheduledTime] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState({});
    const [successOrder, setSuccessOrder] = useState(null);

    // Форма контактов
    const [formData, setFormData] = useState({
        contact_name: '',
        contact_phone: '',
        contact_email: '',
        comment: '',
    });

    // Форма карты (имитация)
    const [cardData, setCardData] = useState({
        card_number: '',
        card_expiry: '',
        card_cvv: '',
    });

    // Загрузка пользователя и кафе
    useEffect(() => {
        fetchUser();
        fetchCafes();
    }, []);

    // Автозаполнение из профиля
    useEffect(() => {
        if (user) {
            setFormData(prev => ({
                ...prev,
                contact_name: `${user.first_name || ''} ${user.last_name || ''}`.trim(),
                contact_email: user.email || '',
                contact_phone: user.phone || '',
            }));
        }
    }, [user]);

    // Если корзина пуста — редирект
    useEffect(() => {
        if (!cartLoading && cart.length === 0 && !successOrder) {
            navigate('/cart');
        }
    }, [cart, cartLoading, successOrder, navigate]);

    const fetchUser = async () => {
        try {
            const res = await fetch(`${API_URL}/api/user`, {
                credentials: 'include',
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) {
                const data = await res.json();
                setUser(data);
            }
        } catch (err) {
            console.error('Ошибка загрузки пользователя:', err);
        }
    };

    const fetchCafes = async () => {
        try {
            const res = await fetch(`${API_URL}/api/cafes`);
            if (res.ok) {
                const data = await res.json();
                setCafes(data.cafes);
                if (data.cafes.length > 0) {
                    setSelectedCafe(data.cafes[0]);
                }
            }
        } catch (err) {
            console.error('Ошибка загрузки кафе:', err);
        }
    };

    const handleInputChange = (e) => {
        const { name, value } = e.target;
        setFormData(prev => ({ ...prev, [name]: value }));
    };

    const handleCardChange = (e) => {
        const { name, value } = e.target;
        
        // Форматирование номера карты (XXXX XXXX XXXX XXXX)
        if (name === 'card_number') {
            const digits = value.replace(/\D/g, '').slice(0, 16);
            const formatted = digits.replace(/(.{4})/g, '$1 ').trim();
            setCardData(prev => ({ ...prev, [name]: formatted }));
            return;
        }
        
        // Форматирование срока (MM/YY)
        if (name === 'card_expiry') {
            const digits = value.replace(/\D/g, '').slice(0, 4);
            const formatted = digits.length > 2 
                ? `${digits.slice(0, 2)}/${digits.slice(2)}`
                : digits;
            setCardData(prev => ({ ...prev, [name]: formatted }));
            return;
        }
        
        // CVV — только цифры
        if (name === 'card_cvv') {
            const digits = value.replace(/\D/g, '').slice(0, 3);
            setCardData(prev => ({ ...prev, [name]: digits }));
            return;
        }
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setErrors({});

        if (cart.length === 0) {
            setErrors({ cart: 'Корзина пуста' });
            return;
        }

        if (!selectedCafe) {
            setErrors({ cafe: 'Выберите кафе' });
            return;
        }

        setSubmitting(true);

        try {
            const payload = {
                cafe_id: selectedCafe.id,
                contact_name: formData.contact_name,
                contact_phone: formData.contact_phone,
                contact_email: formData.contact_email,
                comment: formData.comment,
                scheduled_at: timeType === 'scheduled' && scheduledTime 
                    ? new Date(scheduledTime).toISOString()
                    : null,
                cart: cart.map(item => ({
                    id: item.id,
                    quantity: item.quantity,
                })),
                ...cardData,
            };

            const res = await fetch(`${API_URL}/api/orders`, {
                method: 'POST',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            const data = await res.json();

            if (!res.ok) {
                if (data.errors) {
                    setErrors(data.errors);
                } else {
                    setErrors({ general: data.message || 'Ошибка оформления' });
                }
                return;
            }

            // Успех!
            setSuccessOrder(data);
            clearCart();

        } catch (err) {
            console.error('Ошибка:', err);
            setErrors({ general: 'Ошибка соединения с сервером' });
        } finally {
            setSubmitting(false);
        }
    };

    // Экран успеха
    if (successOrder) {
        return (
            <div className="checkout-page section_padding">
                <div className="success-container">
                    <div className="success-card">
                        <div className="success-icon">✓</div>
                        <h1>Заказ оформлен!</h1>
                        <p className="success-order-number">
                            Номер заказа: <strong>{successOrder.order_number}</strong>
                        </p>
                        <p className="success-message">
                            Оплата прошла успешно. Мы уже начали готовить ваш заказ.
                        </p>
                        <div className="success-details">
                            <div className="success-detail">
                                <span>Сумма:</span>
                                <strong>{new Intl.NumberFormat('ru-RU').format(successOrder.total)} ₽</strong>
                            </div>
                            <div className="success-detail">
                                <span>Кафе:</span>
                                <strong>{selectedCafe?.name}</strong>
                            </div>
                            <div className="success-detail">
                                <span>Адрес:</span>
                                <strong>{selectedCafe?.address}</strong>
                            </div>
                        </div>
                        <button 
                            className="auth-btn" 
                            onClick={() => navigate('/dashboard')}
                            style={{ marginTop: '30px' }}
                        >
                            Перейти в личный кабинет
                        </button>
                    </div>
                </div>
            </div>
        );
    }

    if (cartLoading) {
        return (
            <div className="checkout-page section_padding">
                <div className="loading">Загрузка...</div>
            </div>
        );
    }

    return (
        <div className="checkout-page section_padding">
            <h1 className="checkout-title">ОФОРМЛЕНИЕ ЗАКАЗА</h1>

            <form onSubmit={handleSubmit} className="checkout-form-wrapper">
                <div className="checkout-grid">
                    <div className="checkout-main">
                        
                        {/* Общие ошибки */}
                        {errors.general && (
                            <div className="checkout-section" style={{ background: '#FFE5E5' }}>
                                <p style={{ color: '#C00', fontFamily: 'Comfortaa-Bold' }}>
                                    {errors.general}
                                </p>
                            </div>
                        )}

                        {/* Выбор кафе */}
                        <div className="checkout-section">
                            <h2 className="section-title">Выберите кафе для самовывоза</h2>
                            <div className="cafe-selector">
                                {cafes.map(cafe => (
                                    <label 
                                        key={cafe.id}
                                        className={`cafe-option ${selectedCafe?.id === cafe.id ? 'selected' : ''}`}
                                    >
                                        <input 
                                            type="radio" 
                                            name="cafe"
                                            checked={selectedCafe?.id === cafe.id}
                                            onChange={() => setSelectedCafe(cafe)}
                                        />
                                        <div className="cafe-info">
                                            <strong>{cafe.name}</strong>
                                            <span>{cafe.address}</span>
                                            <small>
                                                Ежедневно {cafe.opens_at}–{cafe.closes_at}
                                                {cafe.phone && ` • ${cafe.phone}`}
                                            </small>
                                        </div>
                                    </label>
                                ))}
                            </div>
                            {errors.cafe && <span className="error">{errors.cafe[0]}</span>}

                            {/* Мини-карта для выбранного кафе */}
                            {selectedCafe && (
                                <div className="cafe-map" style={{ marginTop: '15px' }}>
                                    <iframe
                                        src={`https://yandex.ru/map-widget/v1/?ll=${selectedCafe.lng}%2C${selectedCafe.lat}&z=16&pt=${selectedCafe.lng},${selectedCafe.lat},pm2rdm`}
                                        width="100%"
                                        height="250"
                                        frameBorder="0"
                                        style={{ borderRadius: '20px', border: 'none' }}
                                        title={selectedCafe.name}
                                    />
                                </div>
                            )}
                        </div>

                        {/* Время получения */}
                        <div className="checkout-section">
                            <h2 className="section-title">Время получения</h2>
                            <div className="time-selector">
                                <label className={`time-option ${timeType === 'asap' ? 'selected' : ''}`}>
                                    <input 
                                        type="radio" 
                                        name="time_type"
                                        checked={timeType === 'asap'}
                                        onChange={() => setTimeType('asap')}
                                    />
                                    Как можно скорее
                                </label>
                                <label className={`time-option ${timeType === 'scheduled' ? 'selected' : ''}`}>
                                    <input 
                                        type="radio" 
                                        name="time_type"
                                        checked={timeType === 'scheduled'}
                                        onChange={() => setTimeType('scheduled')}
                                    />
                                    К определённому времени
                                </label>
                            </div>
                            {timeType === 'scheduled' && (
                                <div className="form-group" style={{ marginTop: '15px' }}>
                                    <label>Выберите дату и время</label>
                                    <input 
                                        type="datetime-local" 
                                        value={scheduledTime}
                                        onChange={(e) => setScheduledTime(e.target.value)}
                                        min={new Date().toISOString().slice(0, 16)}
                                    />
                                </div>
                            )}
                        </div>

                        {/* Контактные данные */}
                        <div className="checkout-section">
                            <h2 className="section-title">Контактные данные</h2>
                            <div className="form-row">
                                <div className="form-group">
                                    <label>Имя</label>
                                    <input 
                                        type="text" 
                                        name="contact_name"
                                        value={formData.contact_name}
                                        onChange={handleInputChange}
                                        required 
                                    />
                                    {errors.contact_name && <span className="error">{errors.contact_name[0]}</span>}
                                </div>
                                <div className="form-group">
                                    <label>Телефон</label>
                                    <input 
                                        type="tel" 
                                        name="contact_phone"
                                        value={formData.contact_phone}
                                        onChange={handleInputChange}
                                        required 
                                    />
                                    {errors.contact_phone && <span className="error">{errors.contact_phone[0]}</span>}
                                </div>
                            </div>
                            <div className="form-group">
                                <label>Email</label>
                                <input 
                                    type="email" 
                                    name="contact_email"
                                    value={formData.contact_email}
                                    onChange={handleInputChange}
                                    required 
                                />
                                {errors.contact_email && <span className="error">{errors.contact_email[0]}</span>}
                            </div>
                        </div>

                        {/* Комментарий */}
                        <div className="checkout-section">
                            <h2 className="section-title">Комментарий</h2>
                            <div className="form-group">
                                <textarea 
                                    name="comment"
                                    rows="3"
                                    value={formData.comment}
                                    onChange={handleInputChange}
                                    placeholder="Дополнительные пожелания..."
                                />
                            </div>
                        </div>

                        {/* Оплата картой онлайн */}
                        <div className="checkout-section">
                            <h2 className="section-title">Оплата картой онлайн</h2>
                            {/* <div className="payment-info">
                                <span className="payment-icon">💳</span>
                                <div>
                                    <strong>Безопасная оплата</strong>
                                    <p style={{ fontSize: '13px', color: '#888', margin: '5px 0 0' }}>
                                        Данные карты передаются по защищённому каналу
                                    </p>
                                </div>
                            </div> */}

                            <div className="form-group" style={{ marginTop: '15px' }}>
                                <label>Номер карты</label>
                                <input 
                                    type="text" 
                                    name="card_number"
                                    value={cardData.card_number}
                                    onChange={handleCardChange}
                                    placeholder="0000 0000 0000 0000"
                                    maxLength="19"
                                    required 
                                />
                                {errors.card_number && <span className="error">{errors.card_number[0]}</span>}
                            </div>

                            <div className="form-row">
                                <div className="form-group">
                                    <label>Срок действия</label>
                                    <input 
                                        type="text" 
                                        name="card_expiry"
                                        value={cardData.card_expiry}
                                        onChange={handleCardChange}
                                        placeholder="MM/YY"
                                        maxLength="5"
                                        required 
                                    />
                                    {errors.card_expiry && <span className="error">{errors.card_expiry[0]}</span>}
                                </div>
                                <div className="form-group">
                                    <label>CVV</label>
                                    <input 
                                        type="password" 
                                        name="card_cvv"
                                        value={cardData.card_cvv}
                                        onChange={handleCardChange}
                                        placeholder="•••"
                                        maxLength="3"
                                        required 
                                    />
                                    {errors.card_cvv && <span className="error">{errors.card_cvv[0]}</span>}
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Правая колонка — итог */}
                    <div className="checkout-sidebar">
                        <div className="order-summary">
                            <h3>Ваш заказ</h3>
                            <div className="summary-items">
                                {cart.map(item => (
                                    <div key={item.id} className="summary-item">
                                        <span>{item.name} × {item.quantity}</span>
                                        <span>
                                            {new Intl.NumberFormat('ru-RU').format(item.price * item.quantity)} ₽
                                        </span>
                                    </div>
                                ))}
                            </div>
                            <div className="summary-total">
                                <span>Итого:</span>
                                <span className="total-price">
                                    {new Intl.NumberFormat('ru-RU').format(total)} ₽
                                </span>
                            </div>
                            <button 
                                type="submit" 
                                className="checkout-submit-btn"
                                disabled={submitting}
                            >
                                {submitting ? 'Обработка...' : `Оплатить ${new Intl.NumberFormat('ru-RU').format(total)} ₽`}
                            </button>
                            <p style={{ fontSize: '12px', color: '#888', textAlign: 'center', marginTop: '10px' }}>
                                Нажимая кнопку, вы соглашаетесь с условиями оплаты
                            </p>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    );
}