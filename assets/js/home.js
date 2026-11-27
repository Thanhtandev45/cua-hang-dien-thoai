import { api } from './api.js';
import { escapeHTML, icon, loading, postCard, productCard, renderError } from './ui.js';

export async function initHomePage(root) {
 root.innerHTML=`<div class="container home-intro"><section class="hero" aria-labelledby="hero-title"><div class="hero-copy"><span class="eyebrow hero-eyebrow">Khám phá thế giới công nghệ</span><h1 id="hero-title">Công nghệ mới.<br><span>Trải nghiệm mới.</span></h1><p>Một chiếc điện thoại phù hợp.<br>Vạn điều hay đang chờ bạn khám phá.</p><div class="hero-actions"><a href="products.html" class="button button-primary">Khám phá ngay ${icon('arrow-right',17)}</a><a href="products.html?on_sale=1" class="button-link">Xem ưu đãi ${icon('chevron-right',15)}</a></div><div class="hero-note">${icon('shield',15)} Lựa chọn thông minh, an tâm đồng hành</div></div><div class="hero-art"><img src="assets/images/hero-phones.svg" alt="Minh họa bộ đôi điện thoại với thiết kế kim loại và màn hình tràn viền" width="1000" height="800" fetchpriority="high"><div class="hero-label"><strong>Thiết kế tinh tế</strong>Trải nghiệm khác biệt mỗi ngày</div></div></section><div class="promo-grid"><a class="promo-card" href="products.html?brand=apple"><div><span class="eyebrow">Khám phá iPhone</span><h2>Chạm đến<br>điều khác biệt.</h2><span class="promo-arrow">Xem bộ sưu tập ${icon('arrow-right',14)}</span></div><img src="assets/images/apple-titanium.svg" alt="" width="120" height="140"></a><a class="promo-card" href="products.html?brand=samsung"><div><span class="eyebrow">Thế giới Galaxy</span><h2>Mở ra những<br>khả năng mới.</h2><span class="promo-arrow">Khám phá Samsung ${icon('arrow-right',14)}</span></div><img src="assets/images/samsung-gray.svg" alt="" width="120" height="140"></a><a class="promo-card" href="products.html?max_price=10000000"><div><span class="eyebrow">Lựa chọn vừa túi tiền</span><h2>Đúng nhu cầu.<br>Vừa ngân sách.</h2><span class="promo-arrow">Điện thoại dưới 10 triệu ${icon('arrow-right',14)}</span></div><img src="assets/images/oppo-green.svg" alt="" width="120" height="140"></a></div></div>
 <section class="container brands-section" aria-label="Thương hiệu"><p class="brands-heading">Thương hiệu bạn yêu thích</p><div class="brand-grid" id="home-brands"></div></section>
 <section class="section section-soft"><div class="container"><div class="section-heading"><div><h2>Điện thoại nổi bật</h2><p>Những lựa chọn đáng khám phá dành cho bạn.</p></div><a class="button-link" href="products.html">Xem tất cả ${icon('arrow-right',16)}</a></div><div class="section-tabs" role="tablist" aria-label="Thương hiệu sản phẩm nổi bật" id="home-tabs"></div><div id="home-products" role="tabpanel" aria-label="Sản phẩm nổi bật">${loading(4)}</div></div></section>
 <section class="section container"><div class="section-heading"><div><span class="eyebrow">Thêm lựa chọn, thêm trải nghiệm</span><h2>Vừa mới lên kệ</h2></div><a class="button-link" href="products.html?is_new=1">Khám phá thêm ${icon('arrow-right',16)}</a></div><div id="home-new">${loading(4)}</div><div class="collection-banner"><div><span class="eyebrow">Công nghệ theo cách của bạn</span><h2>Mỗi ngày, một góc nhìn mới.</h2><p>Từ những bức ảnh đời thường đến những ý tưởng lớn. Tìm người bạn đồng hành cho mọi khoảnh khắc.</p><a class="button button-light button-small" href="products.html">Chọn điện thoại của bạn ${icon('arrow-right',16)}</a></div><img src="assets/images/samsung-violet.svg" width="400" height="280" alt="Minh họa điện thoại màu tím" loading="lazy"></div></section>
 <section class="section section-soft"><div class="container"><div class="section-heading"><div><h2>Ưu đãi đáng chú ý</h2><p>Thêm trải nghiệm, tiết kiệm hơn.</p></div><a class="button-link" href="products.html?on_sale=1">Tất cả ưu đãi ${icon('arrow-right',16)}</a></div><div id="home-sale">${loading(4)}</div></div></section>
 <section class="section container"><div class="section-heading"><div><h2>Góc công nghệ</h2><p>Câu chuyện, mẹo hay và cảm hứng mỗi ngày.</p></div><a class="button-link" href="news.html">Tất cả bài viết ${icon('arrow-right',16)}</a></div><div id="home-posts">${loading(3)}</div></section>`;

 const regions = [
    [
        root.querySelector('#home-new'),
        () => api.getProducts({
            is_new: 1,
            per_page: 4
        }),
        result => `
            <div class="product-grid">
                ${result.items.map(productCard).join('')}
            </div>
        `
    ],

    [
        root.querySelector('#home-sale'),
        async () => {
            const filters = {
                on_sale: 1,
                in_stock: 1,
                sort: 'price_asc',
                per_page: 4
            };

            const sale = await api.getProducts(filters);

            const saleCards = (sale.items || [])
                .map(product => productCard(product, filters))
                .filter(Boolean);

            if (saleCards.length) {
                return {
                    sale: true,
                    cards: saleCards.slice(0, 4)
                };
            }

            const suggested = await api.getProducts({
                in_stock: 1,
                sort: 'price_asc',
                per_page: 4
            });

            let cards = (suggested.items || [])
                .map(product => productCard(product, {
                    in_stock: 1
                }))
                .filter(Boolean);

            if (!cards.length) {
                const all = await api.getProducts({
                    per_page: 4
                });

                cards = (all.items || [])
                    .map(product => productCard(product))
                    .filter(Boolean);
            }

            return {
                sale: false,
                cards: cards.slice(0, 4)
            };
        },

        result => {
            const section = root
                .querySelector('#home-sale')
                .closest('section');

            const heading = section.querySelector(
                '.section-heading'
            );

            heading.querySelector('h2').textContent =
                result.sale
                    ? 'Ưu đãi đáng chú ý'
                    : 'Gợi ý đáng chú ý';

            heading.querySelector('p').textContent =
                result.sale
                    ? 'Thêm trải nghiệm, tiết kiệm hơn.'
                    : 'Khám phá những lựa chọn phù hợp với nhu cầu của bạn.';

            const link = heading.querySelector('a');

            link.href = result.sale
                ? 'products.html?on_sale=1'
                : 'products.html';

            link.innerHTML =
                (result.sale
                    ? 'Tất cả ưu đãi'
                    : 'Xem tất cả điện thoại')
                + ' ' + icon('arrow-right', 16);

            return result.cards.length
                ? `<div class="product-grid">
                    ${result.cards.join('')}
                   </div>`
                : `<div class="notice">
                    Chưa có sản phẩm để hiển thị.
                    <a href="products.html">
                        Khám phá cửa hàng
                    </a>
                   </div>`;
        }
    ],

    [
        root.querySelector('#home-posts'),
        () => api.getPosts({ per_page: 3 }),
        result => result.items?.length
            ? `<div class="news-grid">
                ${result.items.map(postCard).join('')}
               </div>`
            : `<div class="notice">
                Chưa có bài viết mới.
                <a href="news.html">
                    Khám phá Góc công nghệ
                </a>
               </div>`
    ]
];