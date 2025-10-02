const initProductPreviewGalleries = (() => {
    const inited = new WeakSet();

    function bindBulletHover(swiper) {
        const pag = swiper.pagination && swiper.pagination.el;
        if (!pag) return;

        pag.querySelectorAll('.swiper-pagination-bullet').forEach((b, i) => {
            if (b.dataset.hoverBound === '1') return;
            b.dataset.hoverBound = '1';

            b.addEventListener('mouseenter', () => {
                swiper.slideToLoop(i);
            });
        });
    }


    function createSwiper(el) {
        if (!window.Swiper) {
            console.warn('[Swiper] Не найден глобальный Swiper. Подключите js/css Swiper до этого скрипта.');
            return;
        }
        const slidesCount = el.querySelectorAll('.swiper-wrapper .swiper-slide').length;
        const paginationEl = el.querySelector('.swiper-pagination');

        const swiper = new Swiper(el, {
            loop: slidesCount > 1,
            slidesPerView: 1,
            spaceBetween: 8,
            watchOverflow: true,
            effect: 'fade',
            pagination: { el: paginationEl, clickable: true, dynamicBullets: false },
            on: {
                init(s) {
                    requestAnimationFrame(() => bindBulletHover(s));
                },
                paginationUpdate(s) {
                    bindBulletHover(s);
                }
            }
        });


        el._swiper = swiper;
    }

    return (root = document) => {
        root.querySelectorAll('.product-preview').forEach((el) => {
            if (inited.has(el)) return;
            createSwiper(el);
            inited.add(el);
        });
    };
})();

(function () {
    const q  = (sel, ctx=document) => ctx.querySelector(sel);
    const qa = (sel, ctx=document) => Array.from(ctx.querySelectorAll(sel));

    function openList(cat) {
        const list = q('.catalog__filter__category__list', cat);
        if (!list) return;
        list.style.display = 'block';
        list.style.overflow = 'hidden';
        list.style.transition = 'max-height .3s ease';
        list.style.maxHeight = '0px';
        requestAnimationFrame(() => {
            list.style.maxHeight = list.scrollHeight + 'px';
        });
        cat.classList.add('active');
    }

    function closeList(cat) {
        const list = q('.catalog__filter__category__list', cat);
        if (!list) return;
        const onEnd = () => {
            list.style.display = 'none';
            list.removeEventListener('transitionend', onEnd);
        };
        list.addEventListener('transitionend', onEnd);
        list.style.maxHeight = '0px';
        cat.classList.remove('active');
    }

    function getSelectedFilters(root) {
        const selected = {};
        qa('.catalog__filter__category__item.active', root).forEach(btn => {
            const code = btn.getAttribute('data-code');
            const val  = btn.getAttribute('data-value');
            if (!code || !val) return;
            (selected[code] ||= []).push(val);
        });
        return selected;
    }

    function updateClearState(root) {
        const clearBtn = q('.catalog__filter__clear', root);
        if (!clearBtn) return;
        const hasSelected = !!q('.catalog__filter__category__item.active', root);
        clearBtn.classList.toggle('disable', !hasSelected);
    }

    function buildQuery(params) {
        const usp = new URLSearchParams();
        usp.set('ajax', 'Y');
        Object.keys(params).forEach(code => {
            params[code].forEach(v => usp.append(`filter[${code}][]`, v));
        });
        return usp.toString();
    }

    async function applyFilter(root) {
        const productContainer = q('.catalog__product', root);
        if (!productContainer) {
            console.warn('[catalog] .catalog__product not found inside this .catalog');
            return;
        }

        const filters = getSelectedFilters(root);
        updateClearState(root);

        const url = '/catalog/ajax.php?' + buildQuery(filters);

        productContainer.classList.add('is-loading');
        try {
            const res  = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }});
            const html = await res.text();
            productContainer.innerHTML = html;

            initProductPreviewGalleries(productContainer);

            applyBasketState(productContainer);

        } catch (e) {
            console.error('Filter load error', e);
        } finally {
            productContainer.classList.remove('is-loading');
        }
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.catalog__filter__category__item');
        if (btn) {
            const catalogRoot = btn.closest('.catalog');
            if (!catalogRoot) return;
            btn.classList.toggle('active');
            applyFilter(catalogRoot);
            return;
        }

        const clear = e.target.closest('.catalog__filter__clear');
        if (clear) {
            const catalogRoot = clear.closest('.catalog');
            if (!catalogRoot) return;
            qa('.catalog__filter__category__item.active', catalogRoot).forEach(b => b.classList.remove('active'));
            applyFilter(catalogRoot);
            return;
        }

        const title = e.target.closest('.catalog__filter__category__title');
        if (title) {
            const cat = title.closest('.catalog__filter__category');
            if (!cat) return;
            if (cat.classList.contains('active')) {
                closeList(cat);
            } else {
                openList(cat);
            }
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        qa('.catalog__filter__category').forEach(cat => {
            const list = q('.catalog__filter__category__list', cat);
            if (!list) return;
            list.style.overflow = 'hidden';
            list.style.transition = 'max-height .3s ease';

            if (cat.classList.contains('active')) {
                list.style.display = 'block';
                list.style.maxHeight = list.scrollHeight + 'px';
            } else {
                list.style.display = 'none';
                list.style.maxHeight = '0px';
            }
        });

        initProductPreviewGalleries(document);

        qa('.catalog').forEach(updateClearState);
    });

    if (window.BX && BX.addCustomEvent) {
        BX.addCustomEvent('onAjaxSuccess', () => {
            initProductPreviewGalleries(document);
            applyBasketState(document);
        });
    }

})();

const LS_KEY = 'basket_state';

function loadBasketState() {
    try {
        return JSON.parse(localStorage.getItem(LS_KEY)) || {};
    } catch { return {}; }
}

function saveBasketState(state) {
    localStorage.setItem(LS_KEY, JSON.stringify(state));
}

function applyBasketState(container = document) {
    const state = loadBasketState();
    container.querySelectorAll('.product-item__content__price__action[data-product-id]')
        .forEach(wrap => {
            const pid = parseInt(wrap.dataset.productId, 10);
            const qty = state[pid] || 0;
            const valEl = wrap.querySelector('.product-item__content__price__counter__value');
            const addBtn = wrap.querySelector('.product-item__content__price__add');
            const counter = wrap.querySelector('.product-item__content__price__counter');
            const addBlock = wrap.closest('.product-item')?.querySelector('.product-item__add');

            if (valEl) valEl.textContent = qty > 0 ? qty : 1;

            if (qty > 0) {
                wrap.classList.add('in-basket');
                addBtn?.classList.add('active');
                counter?.classList.add('active');
                addBlock?.classList.add('active');
            } else {
                wrap.classList.remove('in-basket');
                addBtn?.classList.remove('active');
                counter?.classList.remove('active');
                addBlock?.classList.remove('active');
            }
        });
}

function setQty(pid, qty) {
    const state = loadBasketState();
    if (qty > 0) state[pid] = qty;
    else delete state[pid];
    saveBasketState(state);
    applyBasketState();
}

document.addEventListener('click', (e) => {
    const plus = e.target.closest('.product-item__content__price__counter__plus');
    const minus = e.target.closest('.product-item__content__price__counter__minus');
    const addBtn = e.target.closest('.product-item__content__price__add');

    if (!plus && !minus && !addBtn) return;

    const wrap = e.target.closest('.product-item__content__price__action');
    if (!wrap) return;
    const pid = parseInt(wrap.dataset.productId, 10);
    if (!pid) return;

    const valEl = wrap.querySelector('.product-item__content__price__counter__value');
    let qty = parseInt(valEl.textContent, 10) || 1;

    if (plus) qty++;
    if (minus) qty = Math.max(0, qty - 1);
    if (addBtn) qty = Math.max(1, qty);

    setQty(pid, qty);
});

document.addEventListener('DOMContentLoaded', () => {
    applyBasketState(document);
});
