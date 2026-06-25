import { useState } from 'react';

export default function OrderCard({ order }) {
    const [expanded, setExpanded] = useState(false);

    const getStatusColor = (status) => {
        const colors = {
            pending: '#FFA500',
            accepted: '#4CAF50',
            preparing: '#2196F3',
            ready: '#9C27B0',
            completed: '#4CAF50',
            cancelled: '#F44336',
        };
        return colors[status] || '#999';
    };

    const getPaymentStatusColor = (status) => {
        const colors = {
            pending: '#FFA500',
            paid: '#4CAF50',
            refunded: '#F44336',
        };
        return colors[status] || '#999';
    };

    return (
        <div className="order-card">
            <div className="order-header" onClick={() => setExpanded(!expanded)}>
                <div className="order-info">
                    <span className="order-number">#{order.order_number}</span>
                    <span className="order-date">{order.created_at}</span>
                </div>
                <div className="order-statuses">
                    <span 
                        className="status-badge"
                        style={{ backgroundColor: getStatusColor(order.status) }}
                    >
                        {order.status_label}
                    </span>
                    <span 
                        className="payment-status-badge"
                        style={{ backgroundColor: getPaymentStatusColor(order.payment_status) }}
                    >
                        {order.payment_status_label}
                    </span>
                </div>
                <div className="order-total">
                    {new Intl.NumberFormat('ru-RU').format(order.total_amount)} ₽
                </div>
            </div>

            {expanded && (
                <div className="order-details">
                    <div className="order-meta">
                        <div className="meta-item">
                            <span className="meta-label">Кафе:</span>
                            <span className="meta-value">{order.cafe_name}</span>
                        </div>
                        {order.scheduled_at && (
                            <div className="meta-item">
                                <span className="meta-label">Время получения:</span>
                                <span className="meta-value">{order.scheduled_at}</span>
                            </div>
                        )}
                    </div>

                    <div className="order-items">
                        <h4>Состав заказа:</h4>
                        {order.items.map(item => (
                            <div key={item.id} className="order-item">
                                {item.image && (
                                    <img 
                                        src={`http://localhost:8000/${item.image}`} 
                                        alt={item.name}
                                        className="item-image"
                                    />
                                )}
                                <div className="item-info">
                                    <span className="item-name">{item.name}</span>
                                    <span className="item-quantity">× {item.quantity}</span>
                                </div>
                                <div className="item-price">
                                    {new Intl.NumberFormat('ru-RU').format(item.total)} ₽
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}