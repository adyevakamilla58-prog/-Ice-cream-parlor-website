import { useNavigate } from 'react-router-dom';
import { useState, useRef, useEffect } from 'react';
import { useCart } from '../context/CartContext';

export default function HomePage() {
    const navigate = useNavigate();
    const trackRef = useRef(null);
    const { addToCart } = useCart();

    // Состояние для новинок
    const [newProducts, setNewProducts] = useState([]);
    const [loading, setLoading] = useState(true);

    // Состояние для кнопок карусели
    const [canScrollLeft, setCanScrollLeft] = useState(false);
    const [canScrollRight, setCanScrollRight] = useState(true);

    const API_URL = 'http://localhost:8000';

    // Загружаем новинки с API
    useEffect(() => {
        fetchNewProducts();
    }, []);

    const fetchNewProducts = async () => {
        try {
            const response = await fetch(`${API_URL}/api/new-products`);
            const data = await response.json();

            if (response.ok) {
                setNewProducts(data.products);
            } else {
                console.error('Ошибка загрузки новинок:', data);
            }
        } catch (error) {
            console.error('Ошибка соединения:', error);
        } finally {
            setLoading(false);
        }
    };

    // Логика карусели
    const getScrollStep = () => {
        if (!trackRef.current) return 364;
        const card = trackRef.current.querySelector('.new_cont_track_card');
        if (!card) return 364;
        const style = window.getComputedStyle(trackRef.current);
        const gap = parseFloat(style.gap) || 24;
        return card.offsetWidth + gap;
    };

    const scroll = (direction) => {
        if (!trackRef.current) return;
        trackRef.current.scrollBy({
            left: direction * getScrollStep(),
            behavior: 'smooth'
        });
    };

    const updateButtons = () => {
        if (!trackRef.current) return;
        const maxScroll = trackRef.current.scrollWidth - trackRef.current.clientWidth;
        setCanScrollLeft(trackRef.current.scrollLeft > 1);
        setCanScrollRight(trackRef.current.scrollLeft < maxScroll - 1);
    };

    // Обновляем кнопки при изменении новинок
    useEffect(() => {
        const track = trackRef.current;
        if (!track || newProducts.length === 0) return;

        track.addEventListener('scroll', updateButtons);
        window.addEventListener('resize', updateButtons);
        updateButtons();

        return () => {
            track.removeEventListener('scroll', updateButtons);
            window.removeEventListener('resize', updateButtons);
        };
    }, [newProducts]);

    // Добавление в корзину
    const handleAddToCart = async (product) => {
        const success = await addToCart(product.id, 1);
        // if (success) {
        //     alert(`${product.name} добавлено в корзину!`);
        // }
    };

    return (
        <>
            {/* HERO BLOCK */}
            <div className="first_cont">
                <div className="left">
                    <p className="first_cont_title">НОВИНКА</p>
                    <p className="first_cont_disc">
                        Limited <br />
                        Edition
                    </p>
                </div>
                <div className="right">
                    <button onClick={() => navigate('/menu')}>В меню</button>
                </div>
            </div>

            {/* НОВИНКИ */}
            <div className="new_cont">
                <p className="new_cont_title">НОВИНКИ</p>
                <div className="new_cont_carousel">
                    <button
                        className="nav-btn prev"
                        onClick={() => scroll(-1)}
                        style={{
                            opacity: canScrollLeft ? 1 : 0.4,
                            pointerEvents: canScrollLeft ? 'auto' : 'none'
                        }}
                    >
                        ❮
                    </button>

                    <div className="new_cont_track" ref={trackRef}>
                        {loading ? (
                            <p className="loading">Загрузка новинок...</p>
                        ) : newProducts.length > 0 ? (
                            newProducts.map(product => (
                                <div
                                    key={product.id}
                                    className="new_cont_track_card"
                                >
                                    <img
                                        src={product.image || '/img/grid-img.png'}
                                        alt={product.name}
                                    />
                                    <div className="new_cont_track_card_text">
                                        <p className="new_cont_track_card_text_title">
                                            {product.name}
                                        </p>
                                        <p className="new_cont_track_card_text_price">
                                            {new Intl.NumberFormat('ru-RU').format(product.price)} ₽
                                        </p>
                                    </div>
                                    <button
                                        className="menu-add-btn"
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            handleAddToCart(product);
                                        }}
                                    >
                                        В корзину
                                    </button>
                                </div>
                            ))
                        ) : (
                            <p className="no-products">Новинок пока нет</p>
                        )}
                    </div>

                    <button
                        className="nav-btn next"
                        onClick={() => scroll(1)}
                        style={{
                            opacity: canScrollRight ? 1 : 0.4,
                            pointerEvents: canScrollRight ? 'auto' : 'none'
                        }}
                    >
                        ❯
                    </button>
                </div>
            </div>

            {/* О НАС */}
            <div className="onscont">
                <p className="onscont_title">О НАС</p>
                <div className="onscont_gallery">
                    <div className="onscont_gallery_card">
                        <img src="/img/onas.png" alt="О нас" />
                        <div className="onscont_gallery_card_text">
                            <h1>
                                Наше мороженое
                                <br />
                                изготовлено только
                                <br />
                                из натуральных
                                <br />
                                фруктов, ягод
                                <br />
                                и сливок
                            </h1>
                            <button onClick={() => navigate('/menu')}>Меню</button>
                        </div>
                    </div>
                    <div className="onscont_gallery_card">
                        <div className="onscont_gallery_card_text">
                            <h1>
                                10 лет радуем Вас
                                <br />
                                нашим мороженым
                            </h1>
                            <button onClick={() => navigate('/about')}>Подробнее</button>
                        </div>
                        <img src="/img/onas2.png" alt="О нас" />
                    </div>
                    <div className="onscont_gallery_card">
                        <img src="/img/onas3.png" alt="О нас" />
                        <div className="onscont_gallery_card_text">
                            <h1>
                                Наши кафе
                                <br />
                                по всему Ижевску
                            </h1>
                            <button onClick={() => navigate('/about')}>Подробнее</button>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}