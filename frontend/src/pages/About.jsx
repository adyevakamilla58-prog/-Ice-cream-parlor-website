import { Link } from 'react-router-dom';

export default function AboutPage() {
    return (
        <div className="about-section section_padding">
            <h1 className="about-title">О НАС</h1>
            <div className="about-grid">
                <div className="about-card">
                    <div className="about-img">
                        <img src="/img/onas3.png" alt="Наша история" />
                    </div>
                    <div className="about-text">
                        <h2>Сладкая история</h2>
                        <p>Sweet Bear родился из простой идеи: дарить людям радость через настоящее, натуральное мороженое.</p>
                        <p>Сегодня Sweet Bear — это сеть уютных кафе, где каждое мороженое готовится вручную по авторским рецептам. Мы не используем консерванты, красители и заменители молочного жира. Только свежие сливки, натуральные ягоды, настоящий шоколад и много любви.</p>
                    </div>
                </div>

                <div className="about-card reverse">
                    <div className="about-img">
                        <img src="/img/onas2.png" alt="Наши ценности" />
                    </div>
                    <div className="about-text">
                        <h2>Почему выбирают нас?</h2>
                        <ul className="about-features">
                            <li><strong>100% натурально</strong> - Никакой химии. Только фермерские продукты и свежие фрукты.</li>
                            <li><strong>Ручная работа</strong> - Каждая партия готовится небольшими объемами, чтобы сохранить идеальный вкус и текстуру.</li>
                            <li><strong>Уютные пространства</strong> - Наши кафе созданы для встреч с друзьями, семейных прогулок и сладких пауз в городе.</li>
                            <li><strong>Родом из Ижевска</strong> - Мы гордимся нашим городом и развиваемся вместе с ним.</li>
                        </ul>
                    </div>
                </div>

                <div className="about-card">
                    <div className="about-img">
                        <img src="/img/onas4.png" alt="Наша команда" />
                    </div>
                    <div className="about-text">
                        <h2>Наша команда</h2>
                        <p>Наша команда - это люди, влюблённые в своё дело. Мы постоянно экспериментируем с вкусами, следим за трендами, но никогда не идём на компромисс с качеством.</p>
                        <Link to="/menu" className="auth-btn" style={{ marginTop: '15px', display: 'inline-block' }}>В меню</Link>
                    </div>
                </div>
            </div>
        </div>
    );
}