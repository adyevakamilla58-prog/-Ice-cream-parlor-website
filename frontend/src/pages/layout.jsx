import { Link, useNavigate } from 'react-router-dom';
import { useEffect, useState } from 'react';
import { useCart } from '../context/CartContext';

export default function Layout({ children }) {
    const navigate = useNavigate();
    const [user, setUser] = useState(null);
    const { count } = useCart();

    const API_URL = 'http://localhost:8000';

    useEffect(() => {
        fetch(`${API_URL}/api/user`, {
            method: 'GET',
            credentials: 'include',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            }
        })
        .then(res => res.ok ? res.json() : null)
        .then(data => {
            if (data) {
                setUser(data);
            }
        })
        .catch(() => setUser(null));
    }, []);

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
            setUser(null);
            navigate('/');
        } catch (err) {
            console.error('Ошибка выхода:', err);
        }
    };

    return (
        <>
            <div className="container">
                <header>
                    <div className="header_main">
                        <Link to="/" className="header_logo">
                            <img src="/img/logo.png" alt="Logo" />
                            <div className="header_logo_title">SWEET BEAR</div>
                        </Link>

                        <div className="header_nav">
                            <nav className="nav">
                                <Link to="/menu">Меню</Link>
                                <Link to="/about">О Нас</Link>
                                <Link to="/cart" className="cart-link">
                                    Корзина
                                    {count > 0 && (
                                        <span className="cart-count">{count}</span>
                                    )}
                                </Link>
                            </nav>
                        </div>

                        <div className="header_user">
                            {user ? (
                                <>
                                    {(user.role === 'chef' || user.role === 'admin') && (
                                        <button onClick={() => navigate('/kitchen')}>
                                            Панель кондитера
                                        </button>
                                    )}

                                    {user.role !== 'chef' && user.role !== 'admin' && (
                                        <button onClick={() => navigate('/dashboard')}>
                                            Личный кабинет
                                        </button>
                                    )}

                                    <button onClick={handleLogout}>Выйти</button>
                                </>
                            ) : (
                                <>
                                    <button onClick={() => navigate('/login')}>Вход</button>
                                    <button onClick={() => navigate('/register')}>Регистрация</button>
                                </>
                            )}
                        </div>
                    </div>
                </header>
            </div>

            <main>
                {children}
            </main>

            <footer className="site-footer">
                <div className="footer-columns">
                    <div className="footer-column">
                        <Link to="/" className="footer-logo-link">
                            <img src="/img/logo.png" alt="Logo" className="footer-logo-img" />
                            <div className="footer-logo-text">SWEET BEAR</div>
                        </Link>
                    </div>
                    <div className="footer-column footer-phone-col">
                        <strong>Телефон:</strong>
                        <a href="tel:+79991234567">+7 (999) 123-45-67</a>
                    </div>
                    <div className="footer-column footer-email-col">
                        <strong>Email:</strong>
                        <a href="mailto:sweet.bear.rus.18@gmail.com">sweet.bear.rus.18@gmail.com</a>
                    </div>
                </div>
                <div className="footer-copyright">
                    <p>© 2026 Sweet Bear. Все права защищены.</p>
                </div>
            </footer>
        </>
    );
}