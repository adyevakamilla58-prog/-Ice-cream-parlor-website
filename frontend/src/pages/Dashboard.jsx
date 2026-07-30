import { useEffect, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';

export default function Dashboard() {
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(true);
    const navigate = useNavigate();
    const [searchParams] = useSearchParams();

    const API_URL = 'http://localhost:8000';

    useEffect(() => {
        const checkAuth = async () => {
            try {
                const res = await fetch(`${API_URL}/api/user`, {
                    method: 'GET',
                    credentials: 'include',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    }
                });

                if (!res.ok) {
                    throw new Error('Не авторизован');
                }

                const data = await res.json();
                setUser(data); 
            } catch (err) {
                console.error('Ошибка авторизации:', err);
                navigate('/login');
            } finally {
                setLoading(false);
            }
        };

        checkAuth();
    }, [navigate]);

    useEffect(() => {
        if (searchParams.get('oauth') === 'success') {
            console.log('Успешный вход через Google');
        }
    }, [searchParams]);

    const handleLogout = async () => {
        try {
            await fetch(`${API_URL}/api/logout`, {
                method: 'POST',
                credentials: 'include',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                }
            });
            navigate('/login');
        } catch (err) {
            console.error('Ошибка выхода:', err);
        }
    };

    if (loading) {
        return <div className="loading">Загрузка...</div>;
    }

    if (!user) {
        return null;
    }

    return (
        <div className="dashboard-page">
            <div className="dashboard-container">
                <div className="dashboard-header">
                    <div className="user-info">
                        {user.avatar ? (
                            <img src={user.avatar} alt="Avatar" className="user-avatar" />
                        ) : (
                            <div className="user-avatar-placeholder">
                                {user.first_name?.charAt(0).toUpperCase()}
                            </div>
                        )}
                        <div className="user-details">
                            <h1>Добро пожаловать, {user.first_name}!</h1>
                            <p>{user.email}</p>
                        </div>
                    </div>
                    <button onClick={handleLogout} className="logout-btn">
                        Выйти
                    </button>
                </div>

                <div className="dashboard-content">
                    <div className="info-card">
                        <h2>Информация о профиле</h2>
                        <div className="info-grid">
                            <div className="info-item">
                                <span className="info-label">Имя:</span>
                                <span className="info-value">{user.first_name} {user.last_name}</span>
                            </div>
                            <div className="info-item">
                                <span className="info-label">Email:</span>
                                <span className="info-value">{user.email}</span>
                            </div>
                            <div className="info-item">
                                <span className="info-label">Телефон:</span>
                                <span className="info-value">{user.phone || 'Не указан'}</span>
                            </div>
                            <div className="info-item">
                                <span className="info-label">Роль:</span>
                                <span className="info-value">{user.role}</span>
                            </div>
                            <div className="info-item">
                                <span className="info-label">Провайдер:</span>
                                <span className="info-value">
                                    {user.provider ? (
                                        <span className="provider-badge">{user.provider}</span>
                                    ) : (
                                        'Email/пароль'
                                    )}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div className="info-card">
                        <h2>Ваши заказы</h2>
                        <p className="empty-state">У вас пока нет заказов</p>
                    </div>
                </div>
            </div>
        </div>
    );
}