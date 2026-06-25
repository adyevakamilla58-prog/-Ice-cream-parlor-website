import { useEffect, useState } from 'react';
import { useCart } from '../context/CartContext';

export default function MenuPage() {
    const [products, setProducts] = useState([]);
    const [filteredProducts, setFilteredProducts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [activeFormat, setActiveFormat] = useState('all');
    const [selectedProduct, setSelectedProduct] = useState(null);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const { addToCart } = useCart();

    const API_URL = 'http://localhost:8000';

    useEffect(() => {
        fetchProducts();
    }, []);

    useEffect(() => {
        filterProducts(activeFormat);
    }, [activeFormat, products]);

    const fetchProducts = async () => {
        try {
            const response = await fetch(`${API_URL}/api/menu`);
            const data = await response.json();

            if (response.ok) {
                setProducts(data.products);
            } else {
                console.error('Ошибка загрузки меню:', data);
            }
        } catch (error) {
            console.error('Ошибка соединения:', error);
        } finally {
            setLoading(false);
        }
    };

    const filterProducts = (format) => {
        if (format === 'all') {
            setFilteredProducts(products);
        } else {
            setFilteredProducts(products.filter(p => p.format === format));
        }
    };

    const openProductModal = (product) => {
        setSelectedProduct(product);
        setIsModalOpen(true);
        document.body.style.overflow = 'hidden';
    };

    const closeProductModal = () => {
        setIsModalOpen(false);
        document.body.style.overflow = '';
        setTimeout(() => setSelectedProduct(null), 300);
    };

    const handleAddToCart = async (product) => {
        const success = await addToCart(product.id, 1);
        // if (success) {
        //     alert(`${product.name} добавлено в корзину!`);
        // }
    };

    const formats = [
        { key: 'all', label: 'Все' },
        { key: 'scoops', label: 'Шарики мороженого' },
        { key: 'dessert', label: 'Десерты' },
        { key: 'drink', label: 'Напитки' },
    ];

    if (loading) {
        return (
            <div className="menu-section section_padding">
                <h1 className="menu-title">НАШЕ МЕНЮ</h1>
                <div className="loading">Загрузка меню...</div>
            </div>
        );
    }

    return (
        <div className="menu-section section_padding">
            <h1 className="menu-title">НАШЕ МЕНЮ</h1>

            <div className="menu-tabs">
                {formats.map(format => (
                    <button
                        key={format.key}
                        className={`menu-tab ${activeFormat === format.key ? 'active' : ''}`}
                        onClick={() => setActiveFormat(format.key)}
                    >
                        {format.label}
                    </button>
                ))}
            </div>

            <div className="menu-grid" id="menuGrid">
                {filteredProducts.length === 0 ? (
                    <p className="no-products">
                        В этой категории пока нет товаров.
                    </p>
                ) : (
                    filteredProducts.map(product => (
                        <div
                            key={product.id}
                            className="menu-card"
                            onClick={() => openProductModal(product)}
                        >
                            <div className="menu-card-img">
                                <img
                                    src={product.image || '/img/grid-img.png'}
                                    alt={product.name}
                                />
                                {product.is_new && (
                                    <span className="badge-new">NEW</span>
                                )}
                                {product.is_promo && (
                                    <span className="badge-promo">SALE</span>
                                )}
                            </div>
                            <div className="menu-card-body">
                                <h3 className="menu-card-title">{product.name}</h3>
                                <span className="menu-card-price">
                                    {new Intl.NumberFormat('ru-RU').format(product.price)} ₽
                                </span>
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
                        </div>
                    ))
                )}
            </div>

            {isModalOpen && selectedProduct && (
                <div
                    className="modal-overlay active"
                    onClick={closeProductModal}
                >
                    <div
                        className="modal-container product-modal"
                        onClick={e => e.stopPropagation()}
                    >
                        <button
                            className="modal-close"
                            onClick={closeProductModal}
                        >
                            &times;
                        </button>
                        <div className="product-modal-body">
                            <div className="product-modal-img">
                                <img
                                    src={selectedProduct.image || '/img/grid-img.png'}
                                    alt={selectedProduct.name}
                                />
                            </div>
                            <div className="product-modal-info">
                                <h2>{selectedProduct.name}</h2>
                                {selectedProduct.category && (
                                    <span className="product-category">
                                        {selectedProduct.category.name}
                                    </span>
                                )}
                                <p className="product-modal-desc">
                                    {selectedProduct.description || 'Описание отсутствует'}
                                </p>

                                {selectedProduct.weight && (
                                    <div className="product-detail">
                                        <span className="label">Вес:</span>
                                        <span className="value">{selectedProduct.weight} г</span>
                                    </div>
                                )}

                                {selectedProduct.flavor && (
                                    <div className="product-detail">
                                        <span className="label">Вкус:</span>
                                        <span className="value">{selectedProduct.flavor}</span>
                                    </div>
                                )}

                                <span className="product-modal-price">
                                    {new Intl.NumberFormat('ru-RU').format(selectedProduct.price)} ₽
                                </span>

                                <button
                                    className="auth-btn product-add-btn"
                                    onClick={() => handleAddToCart(selectedProduct)}
                                >
                                    В корзину
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}