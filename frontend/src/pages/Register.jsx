import { Link, useNavigate } from 'react-router-dom';
import { useState } from 'react';

export default function RegisterPage() {
    const [formData, setFormData] = useState({
        first_name: '',
        last_name: '',
        email: '',
        password: '',
        password_confirmation: ''
    });
    const [errors, setErrors] = useState({});
    const [loading, setLoading] = useState(false);
    const navigate = useNavigate();

    const API_URL = 'http://localhost:8000';

    const handleChange = (e) => {
        const { name, value } = e.target;
        setFormData(prev => ({
            ...prev,
            [name]: value
        }));
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoading(true);
        setErrors({});

        try {
            const response = await fetch(`${API_URL}/api/register`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'include',
                body: JSON.stringify(formData),
            });

            const data = await response.json();

            if (!response.ok) {
                if (data.errors) {
                    setErrors(data.errors);
                } else {
                    setErrors({ general: data.message || 'Ошибка регистрации' });
                }
                return;
            }

            // Успех — перенаправляем на dashboard
            navigate('/dashboard');

        } catch (error) {
            console.error('Ошибка:', error);
            setErrors({ general: 'Ошибка соединения с сервером' });
        } finally {
            setLoading(false);
        }
    };

    const handleGoogleRegister = (e) => {
        e.preventDefault();
        window.location.href = `${API_URL}/auth/google/redirect`;
    };

    return (
        <div className="auth-page">
            <div className="auth-container">
                <div className="auth-card">
                    <div className="auth-header">
                        <h1>Создать аккаунт</h1>
                        <p>Присоединяйтесь к сладкому миру</p>
                    </div>

                    {errors.general && (
                        <div className="error-message" style={{ color: 'red', marginBottom: '15px' }}>
                            {errors.general}
                        </div>
                    )}

                    <a 
                        href="#"
                        onClick={handleGoogleRegister}
                        className="google-btn"
                    >
                        <svg className="google-icon" viewBox="0 0 24 24" width="20" height="20">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                        </svg>
                        Зарегистрироваться через Google
                    </a>

                    <div className="auth-divider">
                        <span>или</span>
                    </div>

                    <form onSubmit={handleSubmit} className="auth-form">
                        <div className="form-group">
                            <label htmlFor="first_name">Имя</label>
                            <input 
                                type="text" 
                                id="first_name" 
                                name="first_name" 
                                value={formData.first_name}
                                onChange={handleChange}
                                required 
                                autoFocus 
                            />
                            {errors.first_name && <span className="error">{errors.first_name[0]}</span>}
                        </div>

                        <div className="form-group">
                            <label htmlFor="last_name">Фамилия</label>
                            <input 
                                type="text" 
                                id="last_name" 
                                name="last_name" 
                                value={formData.last_name}
                                onChange={handleChange}
                                required 
                            />
                            {errors.last_name && <span className="error">{errors.last_name[0]}</span>}
                        </div>

                        <div className="form-group">
                            <label htmlFor="email">Email</label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value={formData.email}
                                onChange={handleChange}
                                required 
                            />
                            {errors.email && <span className="error">{errors.email[0]}</span>}
                        </div>

                        <div className="form-group">
                            <label htmlFor="password">Пароль</label>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                value={formData.password}
                                onChange={handleChange}
                                required 
                            />
                            {errors.password && <span className="error">{errors.password[0]}</span>}
                        </div>

                        <div className="form-group">
                            <label htmlFor="password_confirmation">Подтверждение пароля</label>
                            <input 
                                type="password" 
                                id="password_confirmation" 
                                name="password_confirmation" 
                                value={formData.password_confirmation}
                                onChange={handleChange}
                                required 
                            />
                        </div>

                        <button type="submit" className="auth-btn" disabled={loading}>
                            {loading ? 'Регистрация...' : 'Зарегистрироваться'}
                        </button>

                        <div className="auth-footer">
                            <p>Уже есть аккаунт? <Link to="/login">Войдите</Link></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    );
}