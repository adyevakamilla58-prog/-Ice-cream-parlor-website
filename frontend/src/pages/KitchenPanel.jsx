import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';

export default function KitchenPanel() {
    const [orders, setOrders] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const navigate = useNavigate();
    const API_URL = 'http://localhost:8000';

    useEffect(() => {
        checkAuth();
    }, []);

    const checkAuth = async () => {
        try {
            const res = await fetch(`${API_URL}/api/user`, {
                credentials: 'include',
                headers: { 'Accept': 'application/json' }
            });

            if (!res.ok) {
                navigate('/login');
                return;
            }

            const user = await res.json();
            
            // Проверяем роль
            if (user.role !== 'chef' && user.role !== 'admin') {
                setError('Доступ запрещен. Требуются права сотрудника.');
                setLoading(false);
                return;
            }

            fetchOrders();
        } catch (err) {
            console.error('Ошибка авторизации:', err);
            navigate('/login');
        }
    };

    const fetchOrders = async () => {
        try {
            const res = await fetch(`${API_URL}/api/kitchen/orders`, {
                credentials: 'include',
                headers: { 'Accept': 'application/json' }
            });

            if (res.ok) {
                const data = await res.json();
                setOrders(data.orders);
            } else {
                setError('Ошибка загрузки заказов');
            }
        } catch (err) {
            console.error('Ошибка:', err);
            setError('Ошибка соединения с сервером');
        } finally {
            setLoading(false);
        }
    };

    const updateStatus = async (orderId, newStatus) => {
        try {
            const res = await fetch(`${API_URL}/api/kitchen/orders/${orderId}/status`, {
                method: 'PUT',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ status: newStatus }),
            });

            if (res.ok) {
                fetchOrders(); // Обновляем список
            } else {
                const data = await res.json();
                alert(data.error || 'Ошибка изменения статуса');
            }
        } catch (err) {
            console.error('Ошибка:', err);
            alert('Ошибка соединения с сервером');
        }
    };

    const getStatusColor = (status) => {
        const colors = {
            pending: '#FFA500',
            accepted: '#2196F3',
            preparing: '#9C27B0',
            ready: '#4CAF50',
            completed: '#808080',
            cancelled: '#F44336',
        };
        return colors[status] || '#999';
    };

    const getNextStatus = (currentStatus) => {
        const transitions = {
            pending: 'accepted',
            accepted: 'preparing',
            preparing: 'ready',
            ready: 'completed',
        };
        return transitions[currentStatus] || null;
    };

    const getNextStatusLabel = (status) => {
        const labels = {
            accepted: 'Принять',
            preparing: 'Готовится',
            ready: 'Готов',
            completed: 'Завершен',
        };
        return labels[status] || 'Изменить';
    };

    if (loading) {
        return (
            <div className="kitchen-panel">
                <div className="loading">Загрузка заказов...</div>
            </div>
        );
    }

    if (error) {
        return (
            <div className="kitchen-panel">
                <div className="error-message">{error}</div>
                <button onClick={() => navigate('/')} className="back-btn">
                    На главную
                </button>
            </div>
        );
    }

    return (
        <div className="kitchen-panel">
            <div className="kitchen-header">
                <h1>Панель кондитера</h1>
                <button onClick={fetchOrders} className="refresh-btn">
                    Обновить
                </button>
            </div>

            {orders.length === 0 ? (
                <div className="no-orders">
                    <p>Нет активных заказов</p>
                </div>
            ) : (
                <div className="orders-grid">
                    {orders.map(order => {
                        const nextStatus = getNextStatus(order.status);
                        return (
                            <div 
                                key={order.id} 
                                className="order-card"
                                style={{ borderLeft: `5px solid ${getStatusColor(order.status)}` }}
                            >
                                <div className="order-header">
                                    <div className="order-number">
                                        #{order.order_number}
                                    </div>
                                    <div className="order-time">
                                        {order.scheduled_at || order.created_at}
                                    </div>
                                </div>

                                <div className="order-status">
                                    <span 
                                        className="status-badge"
                                        style={{ backgroundColor: getStatusColor(order.status) }}
                                    >
                                        {order.status_label}
                                    </span>
                                </div>

                                <div className="order-items">
                                    {order.items.map((item, idx) => (
                                        <div key={idx} className="order-item">
                                            <span className="item-quantity">×{item.quantity}</span>
                                            <span className="item-name">{item.name}</span>
                                        </div>
                                    ))}
                                </div>

                                {order.comment && (
                                    <div className="order-comment">
                                        <strong>Комментарий:</strong> {order.comment}
                                    </div>
                                )}

                                {nextStatus && (
                                    <button
                                        onClick={() => updateStatus(order.id, nextStatus)}
                                        className="action-btn"
                                        style={{ backgroundColor: getStatusColor(nextStatus) }}
                                    >
                                        {getNextStatusLabel(nextStatus)}
                                    </button>
                                )}
                            </div>
                        );
                    })}
                </div>
            )}
        </div>
    );
}