const CART_STORAGE_KEY = 'cartList';

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatPrice(value) {
    const num = Number(value);
    const safe = Number.isFinite(num) ? num : 0;
    const rounded = Math.round(safe * 100) / 100;
    const formatted = rounded.toLocaleString('en-US', {
        minimumFractionDigits: Number.isInteger(rounded) ? 0 : 2,
        maximumFractionDigits: 2,
    });
    return `${formatted} MMK`;
    return `$${safe.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function loadCartFromStorage() {
    try {
        const raw = window.localStorage.getItem(CART_STORAGE_KEY);
        if (!raw) return [];
        const parsed = JSON.parse(raw);
        if (!Array.isArray(parsed)) return [];

        return parsed
            .filter((item) => item && typeof item === 'object')
            .map((item) => {
                const id = Number(item.id);
                const price = Number(item.price);
                const quantity = Math.floor(Number(item.quantity));
                if (!Number.isInteger(id) || id <= 0) return null;
                if (!Number.isFinite(price) || price < 0) return null;
                if (!Number.isInteger(quantity) || quantity <= 0) return null;

                return {
                    id,
                    name: typeof item.name === 'string' && item.name.trim() ? item.name.trim() : `Item #${id}`,
                    price,
                    category: typeof item.category === 'string' ? item.category : '',
                    image_url: typeof item.image_url === 'string' ? item.image_url : '',
                    quantity,
                };
            })
            .filter(Boolean);
    } catch {
        return [];
    }
}

function saveCartToStorage(cart) {
    try {
        window.localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart));
    } catch {
        // Ignore storage quota or privacy mode errors
    }
}

function initMenuApp() {
    const root = document.getElementById('menu-app');
    if (!root) return;

    const dataScript = document.getElementById('menu-app-data');
    let menus = [];
    if (dataScript) {
        try {
            const parsed = JSON.parse(dataScript.textContent || '[]');
            if (Array.isArray(parsed)) {
                menus = parsed;
            }
        } catch {
            menus = [];
        }
    }

    const menuMap = new Map(menus.map((item) => [Number(item.id), item]));
    const tableName = (root.dataset.tableName || '').trim();
    const tableToken = (root.dataset.tableToken || '').trim();
    const placeholderImage = root.dataset.placeholderImage || '';

    const TABLE_STORAGE_KEY = 'activeTableToken';
    if (tableToken) {
        try {
            window.localStorage.setItem(TABLE_STORAGE_KEY, tableToken);
        } catch {
            // Ignore storage errors
        }
    }

    const cartPanelEl = document.getElementById('cart-drawer-panel');
    const storeIsOpen = (cartPanelEl?.dataset.storeOpen ?? '1') === '1';
    const configuredDeliveryFee = Math.max(0, Number(cartPanelEl?.dataset.deliveryFee || 0));
    const configuredMinDeliveryOrder = Math.max(0, Number(cartPanelEl?.dataset.minDeliveryOrder || 0));
    const configuredTaxEnabled = (cartPanelEl?.dataset.taxEnabled ?? '0') === '1';
    const configuredTaxRate = Math.max(0, Number(cartPanelEl?.dataset.taxRate || 0));

    const orderTypeEl = root.querySelector('[data-cart-order-type]');
    const paymentMethodEl = root.querySelector('[data-cart-payment-method]');
    const paymentReferenceInputEl = root.querySelector('[data-cart-payment-reference]');
    if (paymentReferenceInputEl) {
        paymentReferenceInputEl.addEventListener('input', () => {
            const sanitized = (paymentReferenceInputEl.value || '').replace(/\D+/g, '').slice(0, 6);
            if (paymentReferenceInputEl.value !== sanitized) {
                paymentReferenceInputEl.value = sanitized;
            }
        });
    }
    const mmqrSectionEl = root.querySelector('[data-cart-mmqr-section]');
    const customerFieldsEl = root.querySelector('[data-cart-customer-fields]');
    const addressWrapperEl = root.querySelector('[data-cart-address-wrapper]');
    const deliveryAreaEl = root.querySelector('[data-cart-delivery-area-id]');
    const deliveryEnabled = (cartPanelEl?.dataset.deliveryEnabled ?? '1') !== '0';
    const hasDeliveryAreas = (cartPanelEl?.dataset.hasDeliveryAreas ?? '0') === '1';
    const minDeliveryHintEl = root.querySelector('[data-cart-min-delivery-hint]');

    const ACTIVE_OPT_CLASS = 'flex w-full items-center justify-between rounded-xl bg-orange-500 px-3 py-2 text-left text-xs font-medium text-white transition';
    const INACTIVE_OPT_CLASS = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium text-stone-700 transition hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300';

    const cartContainers = Array.from(root.querySelectorAll('[data-cart-container]'));
    let cartStep = 1;

    function getActiveOrderType() {
        return tableToken ? 'dine_in' : (orderTypeEl?.value || 'delivery');
    }

    function getActivePaymentMethod() {
        return tableToken ? (paymentMethodEl?.value || 'mmqr') : 'mmqr';
    }

    function setCartStep(step) {
        cartStep = step === 2 && getActivePaymentMethod() === 'mmqr' ? 2 : 1;
        const needsPayment = getActivePaymentMethod() === 'mmqr';

        cartContainers.forEach((container) => {
            const step1El = container.querySelector('[data-cart-step="1"]');
            const step2El = container.querySelector('[data-cart-step="2"]');
            const step1Actions = container.querySelector('[data-cart-step1-actions]');
            const step2Actions = container.querySelector('[data-cart-step2-actions]');
            const badgeEl = container.querySelector('[data-cart-step-badge]');
            const nextBtn = container.querySelector('[data-cart-next]');
            const summaryTitleEl = container.querySelector('[data-cart-step2-summary-title]');
            const summaryMetaEl = container.querySelector('[data-cart-step2-summary-meta]');

            step1El?.classList.toggle('hidden', cartStep !== 1);
            step2El?.classList.toggle('hidden', cartStep !== 2);
            step1Actions?.classList.toggle('hidden', cartStep !== 1);
            step1Actions?.classList.toggle('flex', cartStep === 1);
            step2Actions?.classList.toggle('hidden', cartStep !== 2);
            step2Actions?.classList.toggle('flex', cartStep === 2);

            if (badgeEl) {
                badgeEl.textContent = !needsPayment
                    ? 'Order'
                    : (cartStep === 2 ? 'Step 2 of 2 · Payment' : 'Step 1 of 2 · Order');
            }
            if (nextBtn) {
                nextBtn.textContent = !storeIsOpen
                    ? 'Currently Closed'
                    : (needsPayment ? 'Continue to Payment →' : 'Submit Order');
            }
            if (cartStep === 2) {
                const typeLabel = getActiveOrderType() === 'delivery'
                    ? 'Home Delivery'
                    : (getActiveOrderType() === 'pickup' ? 'Counter Pickup' : 'Dine-In');
                const qty = container.querySelector('[data-cart-total-qty]')?.textContent || '0';
                const total = container.querySelector('[data-cart-total-price]')?.textContent || '0 MMK';
                if (summaryTitleEl) summaryTitleEl.textContent = `${typeLabel} · ${qty} ${Number(qty) === 1 ? 'item' : 'items'}`;
                if (summaryMetaEl) summaryMetaEl.textContent = `Amount to pay via MMQR: ${total}`;
            }
        });
    }

    function syncCheckoutFieldsVisibility() {
        const type = getActiveOrderType();
        if (!tableToken && orderTypeEl) {
            if (customerFieldsEl) customerFieldsEl.classList.toggle('hidden', type === 'dine_in');
            if (addressWrapperEl) addressWrapperEl.classList.toggle('hidden', type !== 'delivery');
            if (minDeliveryHintEl) minDeliveryHintEl.classList.toggle('hidden', type !== 'delivery');
        }
        if (mmqrSectionEl) {
            mmqrSectionEl.classList.toggle('hidden', getActivePaymentMethod() !== 'mmqr');
        }
        setCartStep(cartStep);
    }

    function applySavedSessionCode() {
        if (!tableToken) return;
        const containerEl = root.querySelector('[data-cart-container]');
        const hasActiveSession = containerEl?.dataset?.hasActiveSession === '1';
        const sessionCodeInput = root.querySelector('[data-cart-session-code]');
        const sessionWrapper = root.querySelector('[data-cart-session-wrapper]');
        const sessionHintEl = root.querySelector('[data-cart-session-hint]');

        if (!hasActiveSession) {
            try { window.localStorage.removeItem(`sessionJoinCode:${tableToken}`); } catch {}
            if (sessionCodeInput) {
                sessionCodeInput.value = '';
                sessionCodeInput.disabled = false;
                sessionCodeInput.readOnly = false;
            }
            return;
        }

        try {
            const url = new URL(window.location.href);
            const urlCode = (url.searchParams.get('session_code') || '').trim();
            if (/^\d{4,8}$/.test(urlCode)) {
                window.localStorage.setItem(`sessionJoinCode:${tableToken}`, urlCode);
                url.searchParams.delete('session_code');
                window.history.replaceState({}, '', url.toString());
            }
        } catch {}

        let savedCode = '';
        try {
            savedCode = (window.localStorage.getItem(`sessionJoinCode:${tableToken}`) || '').trim();
        } catch {}

        if (savedCode && sessionCodeInput) {
            sessionCodeInput.value = savedCode;
            sessionCodeInput.disabled = true;
            sessionCodeInput.readOnly = true;
            sessionCodeInput.classList.add('cursor-not-allowed', 'opacity-75');
            sessionWrapper?.classList.remove('hidden');
            if (sessionHintEl) {
                sessionHintEl.textContent = 'Saved for your active table session — no need to re-enter.';
            }
        }
    }

    applySavedSessionCode();

    if (orderTypeEl) {
        orderTypeEl.addEventListener('change', () => {
            syncCheckoutFieldsVisibility();
            renderCart();
        });
    }
    if (paymentMethodEl) {
        paymentMethodEl.addEventListener('change', syncCheckoutFieldsVisibility);
    }
    syncCheckoutFieldsVisibility();

    let cart = loadCartFromStorage().map((item) => {
        const liveMenu = menuMap.get(item.id);
        if (!liveMenu) return item;
        return {
            ...item,
            name: liveMenu.name || item.name,
            price: Number(liveMenu.price),
            category: liveMenu.category || item.category,
            image_url: liveMenu.image_url || item.image_url,
        };
    });
    saveCartToStorage(cart);
    let appliedCoupon = null;
    let activeCategory = 'all';
    let searchQuery = '';

    // Elements
    const menuCards = Array.from(root.querySelectorAll('[data-menu-card]'));
    const filterEmptyEl = document.getElementById('menu-filter-empty');
    const categoryButtons = Array.from(root.querySelectorAll('[data-category-filter]'));
    const searchInput = document.getElementById('menu-search-input');
    const searchClearBtn = document.getElementById('menu-search-clear');
    const sortSelect = document.getElementById('menu-sort-select');
    const menuCardsGrid = document.getElementById('menu-cards-grid');

    const categoryDropdown = document.getElementById('category-dropdown');
    const categoryDropdownTrigger = document.getElementById('category-dropdown-trigger');
    const categoryDropdownLabel = document.getElementById('category-dropdown-label');
    const categoryDropdownPanel = document.getElementById('category-dropdown-panel');
    const categoryDropdownSearch = document.getElementById('category-dropdown-search');
    const categoryDropdownEmpty = document.getElementById('category-dropdown-empty');
    const categoryDropdownOptions = Array.from(root.querySelectorAll('[data-category-option]'));

    const sortDropdown = document.getElementById('sort-dropdown');
    const sortDropdownTrigger = document.getElementById('sort-dropdown-trigger');
    const sortDropdownLabel = document.getElementById('sort-dropdown-label');
    const sortDropdownPanel = document.getElementById('sort-dropdown-panel');
    const sortDropdownOptions = Array.from(root.querySelectorAll('[data-sort-option]'));

    const mobileCategoryTrigger = document.getElementById('mobile-category-trigger');
    const mobileCategorySidebar = document.getElementById('mobile-category-sidebar');

    const cartDrawerTrigger = document.getElementById('cart-drawer-trigger');
    const headerCartBadge = document.getElementById('header-cart-badge');
    const headerOrderPill = document.getElementById('header-order-status-pill');
    const headerOrderDot = document.getElementById('header-order-status-dot');
    const headerOrderText = document.getElementById('header-order-status-text');
    const cartDrawer = document.getElementById('cart-drawer');
    const cartDrawerBackdrop = document.getElementById('cart-drawer-backdrop');
    const cartDrawerPanel = document.getElementById('cart-drawer-panel');

    // Toast notification for order submission status
    let toastTimer = null;
    const toastEl = document.createElement('div');
    toastEl.setAttribute('role', 'status');
    toastEl.setAttribute('aria-live', 'polite');
    toastEl.className =
        'fixed bottom-5 left-1/2 z-[60] hidden -translate-x-1/2 rounded-xl bg-stone-900 px-4 py-3 text-sm font-medium text-white shadow-xl';
    document.body.appendChild(toastEl);

    function showToast(message) {
        toastEl.textContent = message;
        toastEl.classList.remove('hidden');
        if (toastTimer) window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => {
            toastEl.classList.add('hidden');
        }, 4000);
    }

    // Mobile Category Sidebar
    function openCategorySidebar() {
        if (!mobileCategorySidebar) return;
        mobileCategorySidebar.classList.remove('hidden');
        mobileCategorySidebar.setAttribute('aria-hidden', 'false');
        if (mobileCategoryTrigger) {
            mobileCategoryTrigger.setAttribute('aria-expanded', 'true');
        }
    }

    function closeCategorySidebar() {
        if (!mobileCategorySidebar) return;
        mobileCategorySidebar.classList.add('hidden');
        mobileCategorySidebar.setAttribute('aria-hidden', 'true');
        if (mobileCategoryTrigger) {
            mobileCategoryTrigger.setAttribute('aria-expanded', 'false');
        }
    }

    // Category & Search Filtering
    function applyFilters() {
        let visibleCount = 0;
        const q = searchQuery.toLowerCase().trim();

        menuCards.forEach((card) => {
            const cardCat = (card.dataset.category || '').toLowerCase().trim();
            const matchesCategory = activeCategory === 'all' || cardCat === activeCategory;

            let matchesSearch = true;
            if (q !== '') {
                const menu = menuMap.get(Number(card.dataset.menuId));
                const haystack = menu
                    ? `${menu.name} ${menu.description} ${menu.category}`.toLowerCase()
                    : card.textContent.toLowerCase();
                matchesSearch = haystack.includes(q);
            }

            const visible = matchesCategory && matchesSearch;
            card.classList.toggle('hidden', !visible);
            if (visible) visibleCount += 1;
        });

        if (filterEmptyEl) {
            filterEmptyEl.classList.toggle('hidden', visibleCount > 0 || menuCards.length === 0);
        }
        if (searchClearBtn) {
            searchClearBtn.classList.toggle('hidden', q === '');
        }
    }

    function openCategoryDropdown() {
        if (!categoryDropdownPanel) return;
        closeSortDropdown();
        categoryDropdownPanel.classList.remove('hidden');
        if (categoryDropdownTrigger) {
            categoryDropdownTrigger.setAttribute('aria-expanded', 'true');
        }
        if (categoryDropdownSearch) {
            categoryDropdownSearch.value = '';
            filterCategoryDropdownOptions('');
            categoryDropdownSearch.focus();
        }
    }

    function closeCategoryDropdown() {
        if (!categoryDropdownPanel || categoryDropdownPanel.classList.contains('hidden')) return;
        categoryDropdownPanel.classList.add('hidden');
        if (categoryDropdownTrigger) {
            categoryDropdownTrigger.setAttribute('aria-expanded', 'false');
        }
    }

    function openSortDropdown() {
        if (!sortDropdownPanel) return;
        closeCategoryDropdown();
        sortDropdownPanel.classList.remove('hidden');
        if (sortDropdownTrigger) {
            sortDropdownTrigger.setAttribute('aria-expanded', 'true');
        }
    }

    function closeSortDropdown() {
        if (!sortDropdownPanel || sortDropdownPanel.classList.contains('hidden')) return;
        sortDropdownPanel.classList.add('hidden');
        if (sortDropdownTrigger) {
            sortDropdownTrigger.setAttribute('aria-expanded', 'false');
        }
    }

    function applySortSelection(sortValue, sortLabel) {
        const nextSort = sortValue || 'newest';
        if (sortSelect) {
            sortSelect.value = nextSort;
        }
        if (sortDropdownLabel && sortLabel) {
            sortDropdownLabel.textContent = sortLabel;
        }
        sortDropdownOptions.forEach((btn) => {
            const isSelected = (btn.dataset.sortOption || '') === nextSort;
            btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            btn.className = isSelected
                ? 'flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 bg-orange-500 text-white'
                : 'flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 text-stone-600 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300';
        });
        if (sortSelect) {
            sortSelect.dispatchEvent(new Event('change'));
        }
    }

    function filterCategoryDropdownOptions(query) {
        const q = (query || '').toLowerCase().trim();
        let visible = 0;
        categoryDropdownOptions.forEach((li) => {
            const name = (li.dataset.categoryName || '').toLowerCase();
            const matches = q === '' || name.includes(q);
            li.classList.toggle('hidden', !matches);
            if (matches) visible += 1;
        });
        if (categoryDropdownEmpty) {
            categoryDropdownEmpty.classList.toggle('hidden', visible > 0);
        }
    }

    function applyCategoryFilter(categoryKey) {
        activeCategory = (categoryKey || 'all').toLowerCase().trim();
        let selectedLabel = 'All Categories';

        categoryButtons.forEach((btn) => {
            const btnKey = (btn.dataset.categoryFilter || '').toLowerCase().trim();
            const isSelected = btnKey === activeCategory;
            if (isSelected && btn.dataset.categoryLabel) {
                selectedLabel = btn.dataset.categoryLabel;
            }
            if (btn.closest('#category-dropdown-panel')) {
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                btn.className = isSelected
                    ? 'flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 bg-orange-500 text-white'
                    : 'flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 text-stone-600 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300';
            } else if (btn.closest('#mobile-category-sidebar')) {
                btn.className = isSelected
                    ? 'flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 bg-orange-500 text-white'
                    : 'flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 text-stone-600 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-stone-800 dark:hover:text-orange-400';
            }
        });

        if (categoryDropdownLabel) {
            categoryDropdownLabel.textContent = selectedLabel;
        }

        applyFilters();
    }

    // Cart Slide-Over Drawer (from right)
    let cartCloseTimer = null;

    function openCartDrawer() {
        if (!cartDrawer) return;
        if (cartCloseTimer) {
            window.clearTimeout(cartCloseTimer);
            cartCloseTimer = null;
        }
        cartDrawer.classList.remove('hidden');
        cartDrawer.setAttribute('aria-hidden', 'false');
        if (cartDrawerTrigger) {
            cartDrawerTrigger.setAttribute('aria-expanded', 'true');
        }
        window.requestAnimationFrame(() => {
            if (cartDrawerBackdrop) {
                cartDrawerBackdrop.classList.remove('opacity-0');
                cartDrawerBackdrop.classList.add('opacity-100');
            }
            if (cartDrawerPanel) {
                cartDrawerPanel.classList.remove('translate-x-full');
                cartDrawerPanel.classList.add('translate-x-0');
            }
        });
    }

    function closeCartDrawer() {
        if (!cartDrawer || cartDrawer.classList.contains('hidden')) return;
        if (cartDrawerBackdrop) {
            cartDrawerBackdrop.classList.remove('opacity-100');
            cartDrawerBackdrop.classList.add('opacity-0');
        }
        if (cartDrawerPanel) {
            cartDrawerPanel.classList.remove('translate-x-0');
            cartDrawerPanel.classList.add('translate-x-full');
        }
        cartDrawer.setAttribute('aria-hidden', 'true');
        if (cartDrawerTrigger) {
            cartDrawerTrigger.setAttribute('aria-expanded', 'false');
        }
        if (cartCloseTimer) window.clearTimeout(cartCloseTimer);
        cartCloseTimer = window.setTimeout(() => {
            cartDrawer.classList.add('hidden');
        }, 280);
    }

    // Cart Rendering & State
    function renderCart() {
        saveCartToStorage(cart);

        const totalQty = cart.reduce((sum, item) => sum + item.quantity, 0);
        const totalPrice = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
        const hasItems = cart.length > 0;

        if (headerCartBadge) {
            headerCartBadge.textContent = String(totalQty);
        }

        const itemsHtml = hasItems
            ? `<ul class="space-y-2.5">
                ${cart
                .map((item) => {
                    const safeId = Number(item.id);
                    const safeName = escapeHtml(item.name);
                    const safeCategory = item.category ? escapeHtml(item.category) : '';
                    const safeImg = escapeHtml(item.image_url || placeholderImage);
                    const safePlaceholder = escapeHtml(placeholderImage);
                    const lineTotal = escapeHtml(formatPrice(item.price * item.quantity));
                    const unitPrice = escapeHtml(formatPrice(item.price));

                    return `
                            <li class="group flex items-center gap-3 rounded-2xl border border-stone-200/80 bg-white/90 p-3 shadow-sm transition hover:border-orange-300/80 dark:border-stone-800 dark:bg-stone-800/75 dark:hover:border-orange-500/35">
                                <img
                                    src="${safeImg}"
                                    alt="${safeName}"
                                    onerror="this.onerror=null;this.src='${safePlaceholder}';"
                                    class="h-16 w-16 shrink-0 rounded-xl border border-stone-100 bg-stone-100 object-cover dark:border-stone-700 dark:bg-stone-700"
                                />
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-stone-900 dark:text-white">${safeName}</p>
                                            <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                                ${safeCategory ? `<span class="inline-flex items-center rounded-md bg-orange-50 px-1.5 py-0.5 text-[10px] font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">${safeCategory}</span>` : ''}
                                                <span class="text-xs text-stone-500 dark:text-stone-400">${unitPrice} each</span>
                                            </div>
                                        </div>
                                        <span class="shrink-0 text-sm font-bold text-orange-600 dark:text-orange-400">${lineTotal}</span>
                                    </div>

                                    <div class="mt-2.5 flex items-center justify-between gap-2">
                                        <div class="inline-flex items-center rounded-xl border border-stone-200 bg-stone-50 p-0.5 dark:border-stone-700 dark:bg-stone-900/80">
                                            <button
                                                type="button"
                                                class="flex h-7 w-7 items-center justify-center rounded-lg text-sm font-semibold text-stone-700 transition hover:bg-white hover:text-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400"
                                                data-cart-dec="${safeId}"
                                                aria-label="Decrease quantity of ${safeName}"
                                            >-</button>
                                            <span class="min-w-[2rem] text-center text-xs font-bold text-stone-900 dark:text-white">${item.quantity}</span>
                                            <button
                                                type="button"
                                                class="flex h-7 w-7 items-center justify-center rounded-lg text-sm font-semibold text-stone-700 transition hover:bg-white hover:text-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400"
                                                data-cart-inc="${safeId}"
                                                aria-label="Increase quantity of ${safeName}"
                                            >+</button>
                                        </div>

                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-stone-400 transition hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-500/40 dark:text-stone-400 dark:hover:bg-red-500/15 dark:hover:text-red-400"
                                            data-cart-remove="${safeId}"
                                            aria-label="Remove ${safeName} from cart"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m-7 0v12a1 1 0 001 1h4a1 1 0 001-1V7" />
                                            </svg>
                                            Remove
                                        </button>
                                    </div>
                                </div>
                            </li>
                        `;
                })
                .join('')}
            </ul>`
            : `<div class="rounded-2xl border border-dashed border-stone-200 bg-stone-50/70 px-4 py-8 text-center dark:border-stone-800 dark:bg-stone-800/40">
                <p class="text-sm font-medium text-stone-600 dark:text-stone-300">Your cart is empty</p>
                <p class="mt-1 text-xs text-stone-400 dark:text-stone-500">Add dishes from the menu to start your order.</p>
            </div>`;

        const isDelivery = getActiveOrderType() === 'delivery' && hasItems;
        const deliveryFee = isDelivery ? configuredDeliveryFee : 0;

        let couponDiscount = 0;

        if (appliedCoupon) {
            const currentSubtotal = Number(totalPrice.toFixed(2));

            if (currentSubtotal !== appliedCoupon.items_subtotal) {
                appliedCoupon = null;

                setCouponFeedback(
                    'Cart changed. Please apply your coupon again.',
                    'error'
                );
            } else {
                couponDiscount = Math.min(
                    appliedCoupon.discount_amount,
                    totalPrice
                );
            }
        }

        const discountedFood = Math.max(0, totalPrice - couponDiscount);
        const taxableAmount = discountedFood + deliveryFee;
        const effectiveTaxRate = configuredTaxEnabled && configuredTaxRate > 0 ? configuredTaxRate : 0;
        const taxAmount = effectiveTaxRate > 0
            ? Math.round(((taxableAmount * effectiveTaxRate) / 100 + Number.EPSILON) * 100) / 100
            : 0;
        const finalTotal = taxableAmount + taxAmount;

        cartContainers.forEach((container) => {
            const itemsEl = container.querySelector('[data-cart-items]');
            const qtyEl = container.querySelector('[data-cart-total-qty]');
            const priceEl = container.querySelector('[data-cart-total-price]');
            const deliveryFeeRowEl = container.querySelector('[data-cart-delivery-fee-row]');
            const deliveryFeeEl = container.querySelector('[data-cart-delivery-fee]');
            const qrAmountEl = container.querySelector('[data-cart-qr-amount]');
            const discountRowEl = container.querySelector('[data-cart-discount-row]');
            const discountAmountEl = container.querySelector('[data-cart-discount-amount]');
            const taxRowEl = container.querySelector('[data-cart-tax-row]');
            const taxLabelEl = container.querySelector('[data-cart-tax-label]');
            const taxAmountEl = container.querySelector('[data-cart-tax-amount]');
            const checkoutFieldsEl = container.querySelector('[data-checkout-fields]');
            const badgeEl = container.querySelector('[data-cart-count-badge]');
            const clearBtn = container.querySelector('[data-cart-clear]');
            const nextBtn = container.querySelector('[data-cart-next]');
            const submitBtn = container.querySelector('[data-cart-submit]');

            if (itemsEl) itemsEl.innerHTML = itemsHtml;
            if (qtyEl) qtyEl.textContent = String(totalQty);
            if (deliveryFeeRowEl) {
                deliveryFeeRowEl.classList.toggle('hidden', !(isDelivery && deliveryFee > 0));
                deliveryFeeRowEl.classList.toggle('flex', isDelivery && deliveryFee > 0);
            }
            if (deliveryFeeEl) deliveryFeeEl.textContent = formatPrice(deliveryFee);
            if (discountRowEl) {
                discountRowEl.classList.toggle('hidden', couponDiscount <= 0);
                discountRowEl.classList.toggle('flex', couponDiscount > 0);
            }

            if (discountAmountEl) {
                discountAmountEl.textContent = `-${formatPrice(couponDiscount)}`;
            }
            if (taxRowEl) {
                const showTax = hasItems && effectiveTaxRate > 0;
                taxRowEl.classList.toggle('hidden', !showTax);
                taxRowEl.classList.toggle('flex', showTax);
            }
            if (taxLabelEl) {
                taxLabelEl.textContent = `Tax (${effectiveTaxRate}%)`;
            }
            if (taxAmountEl) {
                taxAmountEl.textContent = formatPrice(taxAmount);
            }
            if (priceEl) priceEl.textContent = formatPrice(finalTotal);
            if (qrAmountEl) qrAmountEl.textContent = formatPrice(finalTotal);
            if (checkoutFieldsEl) checkoutFieldsEl.classList.toggle('hidden', !hasItems);
            if (badgeEl) badgeEl.textContent = `${totalQty} ${totalQty === 1 ? 'item' : 'items'}`;
            if (clearBtn) clearBtn.disabled = !hasItems;
            if (nextBtn) nextBtn.disabled = !hasItems || !storeIsOpen;
            if (submitBtn) submitBtn.disabled = !hasItems || !storeIsOpen;
            if (!hasItems) setCartStep(1);
        });

        root.querySelectorAll('[data-cart-action-wrap]').forEach((wrap) => {
            const id = Number(wrap.dataset.menuId);
            const item = cart.find((entry) => entry.id === id);
            const qty = item ? item.quantity : 0;
            const menu = menuMap.get(id);
            const stockQty = menu && menu.stock_quantity !== null && menu.stock_quantity !== undefined
                ? Number(menu.stock_quantity)
                : null;

            const addBtn = wrap.querySelector('[data-action="add-to-cart"]');
            const qtyCtrl = wrap.querySelector('[data-card-qty-control]');
            const qtyVal = wrap.querySelector('[data-card-qty-value]');
            const incBtn = wrap.querySelector('[data-cart-inc]');

            if (qty > 0) {
                addBtn?.classList.add('hidden');
                qtyCtrl?.classList.remove('hidden');
                qtyCtrl?.classList.add('flex');
                if (qtyVal) qtyVal.textContent = String(qty);
                if (incBtn) incBtn.disabled = stockQty !== null && qty >= stockQty;
            } else {
                addBtn?.classList.remove('hidden');
                qtyCtrl?.classList.add('hidden');
                qtyCtrl?.classList.remove('flex');
            }
        });
    }

    function addToCart(menuId) {
        const menu = menuMap.get(Number(menuId));
        if (!menu || !menu.is_available) return;

        const stockQty = menu.stock_quantity !== null && menu.stock_quantity !== undefined
            ? Number(menu.stock_quantity)
            : null;
        if (stockQty !== null && stockQty <= 0) {
            showToast(`${menu.name} is currently out of stock.`);
            return;
        }

        const existing = cart.find((item) => item.id === Number(menu.id));
        const nextQty = (existing ? existing.quantity : 0) + 1;
        if (stockQty !== null && nextQty > stockQty) {
            showToast(`Only ${stockQty} ${menu.name} available in stock.`);
            return;
        }

        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                id: Number(menu.id),
                name: menu.name,
                price: Number(menu.price),
                category: menu.category || '',
                image_url: menu.image_url || placeholderImage,
                quantity: 1,
            });
        }

        renderCart();
        showToast(`Added ${menu.name} to cart.`);
    }

    function updateCartQuantity(menuId, delta) {
        const id = Number(menuId);
        const index = cart.findIndex((item) => item.id === id);
        if (index === -1) return;

        const menu = menuMap.get(id);
        const stockQty = menu && menu.stock_quantity !== null && menu.stock_quantity !== undefined
            ? Number(menu.stock_quantity)
            : null;
        if (delta > 0 && stockQty !== null && cart[index].quantity + delta > stockQty) {
            showToast(`Only ${stockQty} ${cart[index].name} available in stock.`);
            return;
        }

        cart[index].quantity += delta;
        if (cart[index].quantity <= 0) {
            cart.splice(index, 1);
        }
        renderCart();
    }

    function removeFromCart(menuId) {
        const id = Number(menuId);
        cart = cart.filter((item) => item.id !== id);
        renderCart();
    }

    function clearCart() {
        cart = [];
        renderCart();
    }

    const ORDER_STORAGE_KEY = 'activeOrderTracker';
    let trackedOrder = null;
    let orderPollTimer = null;

    const ORDER_STATUS_META = {
        pending: {
            label: 'Pending Payment Review',
            message: 'Waiting for admin to verify your MMQR payment and confirm the order...',
            badgeClass: 'bg-amber-100 text-amber-800',
            dotClass: 'bg-amber-500',
        },
        in_progress: {
            label: 'Accepted · Preparing',
            message: 'Your order was accepted and is being prepared in the kitchen.',
            badgeClass: 'bg-blue-100 text-blue-800',
            dotClass: 'bg-blue-500',
        },
        out_for_delivery: {
            label: 'Out for Delivery',
            message: 'Your order is on the way to your delivery address!',
            badgeClass: 'bg-purple-100 text-purple-800',
            dotClass: 'bg-purple-500',
        },
        completed: {
            label: 'Completed',
            message: 'Your order is ready / delivered. Enjoy your meal!',
            badgeClass: 'bg-emerald-100 text-emerald-800',
            dotClass: 'bg-emerald-500',
        },
        cancelled: {
            label: 'Rejected / Cancelled',
            message: 'Sorry, this order was rejected or cancelled.',
            badgeClass: 'bg-red-100 text-red-800',
            dotClass: 'bg-red-500',
        },
    };

    function loadTrackedOrder() {
        try {
            const raw = window.localStorage.getItem(ORDER_STORAGE_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            if (!parsed || typeof parsed.order_number !== 'string') return null;
            return parsed;
        } catch {
            return null;
        }
    }

    function saveRecentOrder(order) {
        if (!order?.order_number || tableToken) return;
        const RECENT_KEY = 'restomenu_recent_orders';
        try {
            const existing = JSON.parse(window.localStorage.getItem(RECENT_KEY) || '[]');
            const list = Array.isArray(existing) ? existing.filter((o) => o && o.order_number !== order.order_number) : [];
            list.unshift({
                order_number: order.order_number,
                order_type: order.order_type || '',
                customer_phone: order.customer_phone || '',
                placed_at: new Date().toLocaleString(),
            });
            window.localStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, 5)));
        } catch {
            // Ignore storage errors
        }
    }

    function saveTrackedOrder(order) {
        trackedOrder = order;
        try {
            if (order) {
                window.localStorage.setItem(ORDER_STORAGE_KEY, JSON.stringify(order));
                saveRecentOrder(order);
            } else {
                window.localStorage.removeItem(ORDER_STORAGE_KEY);
            }
        } catch {
            // Ignore storage errors
        }
    }

    function renderOrderTracker() {
        const meta = trackedOrder ? (ORDER_STATUS_META[trackedOrder.status] || ORDER_STATUS_META.pending) : null;

        if (headerOrderPill) {
            headerOrderPill.classList.toggle('hidden', !trackedOrder);
            headerOrderPill.classList.toggle('inline-flex', Boolean(trackedOrder));
            if (trackedOrder && meta) {
                if (headerOrderDot) headerOrderDot.className = `h-2 w-2 rounded-full ${meta.dotClass}`;
                if (headerOrderText) headerOrderText.textContent = `${trackedOrder.order_number} · ${meta.label}`;
            }
        }

        cartContainers.forEach((container) => {
            const box = container.querySelector('[data-order-tracker]');
            if (!box) return;
            box.classList.toggle('hidden', !trackedOrder);
            if (!trackedOrder || !meta) return;

            const numEl = box.querySelector('[data-order-number]');
            const badgeEl = box.querySelector('[data-order-status-badge]');
            const msgEl = box.querySelector('[data-order-status-message]');

            if (numEl) {
                numEl.textContent = trackedOrder.table_name
                    ? `${trackedOrder.order_number} · Table ${trackedOrder.table_name}`
                    : trackedOrder.order_number;
            }
            if (badgeEl) {
                badgeEl.textContent = meta.label;
                badgeEl.className = `inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ${meta.badgeClass}`;
            }
            if (msgEl) {
                if (trackedOrder.payment_status === 'rejected_refunded') {
                    msgEl.textContent = trackedOrder.rejection_reason
                        ? `Payment rejected & refunded: ${trackedOrder.rejection_reason}`
                        : 'Payment could not be verified. Your payment has been marked for refund.';
                } else {
                    msgEl.textContent = meta.message;
                }
            }
        });
    }

    function stopOrderPolling() {
        if (orderPollTimer) {
            window.clearInterval(orderPollTimer);
            orderPollTimer = null;
        }
    }

    async function fetchTrackedOrderStatus(notifyOnChange = true) {
        if (!trackedOrder?.order_number) return;
        try {
            const res = await fetch(`/orders/${encodeURIComponent(trackedOrder.order_number)}/status`, {
                headers: { 'Accept': 'application/json' },
            });
            if (res.status === 404) {
                stopOrderPolling();
                saveTrackedOrder(null);
                renderOrderTracker();
                return;
            }
            if (!res.ok) return;
            const data = await res.json();
            const previousStatus = trackedOrder.status;
            saveTrackedOrder({
                order_number: data.order_number,
                order_type: data.order_type || trackedOrder.order_type || '',
                customer_phone: trackedOrder.customer_phone || '',
                status: data.status,
                payment_status: data.payment_status || 'pending',
                rejection_reason: data.rejection_reason || '',
                table_name: data.table_name || trackedOrder.table_name || '',
            });
            renderOrderTracker();

            if (notifyOnChange && previousStatus !== data.status) {
                const meta = ORDER_STATUS_META[data.status] || ORDER_STATUS_META.pending;
                showToast(`Order ${data.order_number}: ${meta.label}`);
            }

            if (data.status === 'completed' || data.status === 'cancelled') {
                stopOrderPolling();
            }
        } catch {
            // Ignore transient network errors while polling
        }
    }

    let subscribedOrderChannel = null;

    function subscribeTrackedOrderEcho() {
        if (!window.Echo || !trackedOrder?.order_number) return;
        const channelName = `order.${trackedOrder.order_number}`;
        if (subscribedOrderChannel === channelName) return;
        if (subscribedOrderChannel) {
            try { window.Echo.leave(subscribedOrderChannel); } catch {}
        }
        subscribedOrderChannel = channelName;
        window.Echo.channel(channelName).listen('.order.updated', () => {
            fetchTrackedOrderStatus(true);
        });
    }

    function startOrderPolling() {
        stopOrderPolling();
        if (!trackedOrder || trackedOrder.status === 'completed' || trackedOrder.status === 'cancelled') {
            return;
        }
        subscribeTrackedOrderEcho();
        orderPollTimer = window.setInterval(() => {
            fetchTrackedOrderStatus(true);
        }, 5000);
    }

    function setCartFeedback(message, type = 'error') {
        cartContainers.forEach((container) => {
            const el = container.querySelector('[data-cart-feedback]');
            if (!el) return;
            if (!message) {
                el.classList.add('hidden');
                el.textContent = '';
                return;
            }
            el.textContent = message;
            el.className =
                type === 'success'
                    ? 'mx-5 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800'
                    : 'mx-5 mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700';
        });
    }
    function setCouponFeedback(message, type = 'error') {
        cartContainers.forEach((container) => {
            const el = container.querySelector('[data-cart-coupon-feedback]');

            if (!el) return;

            el.textContent = message;
            el.classList.toggle('hidden', !message);
            el.classList.toggle('text-emerald-600', type === 'success');
            el.classList.toggle('dark:text-emerald-400', type === 'success');
            el.classList.toggle('text-red-600', type !== 'success');
            el.classList.toggle('dark:text-red-400', type !== 'success');
        });
    }

    async function applyCoupon() {
        const couponInput = root.querySelector('[data-cart-coupon-code]');
        const couponCode = couponInput?.value?.trim().toUpperCase() || '';

        const customerPhone =
            root.querySelector('[data-cart-customer-phone]')?.value?.trim() ||
            root.querySelector('[data-cart-coupon-phone]')?.value?.trim() ||
            '';

        const itemsSubtotal = cart.reduce(
            (sum, item) => sum + Number(item.price) * item.quantity,
            0
        );

        if (!couponCode) {
            setCouponFeedback('Please enter a coupon code.', 'error');
            return;
        }

        if (!customerPhone) {
            setCouponFeedback('Please enter your registered phone number.', 'error');
            return;
        }

        if (cart.length === 0) {
            setCouponFeedback('Please add items to your cart first.', 'error');
            return;
        }

        const buttons = Array.from(
            root.querySelectorAll('[data-cart-coupon-apply]')
        );

        buttons.forEach((button) => {
            button.disabled = true;
            button.textContent = 'Checking...';
        });

        try {
            const response = await fetch('/coupons/validate', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN':
                        document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    coupon_code: couponCode,
                    customer_phone: customerPhone,
                    items_subtotal: itemsSubtotal,
                    table_token: tableToken || null,
                    session_join_code: sessionJoinCodeEl?.value?.trim() || null,
                }),
            });

            const result = await response.json().catch(() => ({}));

            if (!response.ok) {
                const errorMessage = result.errors
                    ? Object.values(result.errors).flat()[0]
                    : result.message;

                throw new Error(errorMessage || 'Invalid coupon.');
            }

            appliedCoupon = {
                coupon_code: result.coupon_code,
                discount_amount: Number(result.discount_amount),
                items_subtotal: Number(itemsSubtotal.toFixed(2)),
            };

            setCouponFeedback(
                `${result.message} You save ${formatPrice(appliedCoupon.discount_amount)}.`,
                'success'
            );

            renderCart();

        } catch (error) {
            appliedCoupon = null;

            setCouponFeedback(
                error.message || 'Could not validate coupon.',
                'error'
            );

            renderCart();

        } finally {
            buttons.forEach((button) => {
                button.disabled = false;
                button.textContent = 'Apply';
            });
        }
    }
    async function loadAvailableCoupons() {
        const customerPhone =
            root.querySelector('[data-cart-customer-phone]')?.value?.trim() ||
            root.querySelector('[data-cart-coupon-phone]')?.value?.trim() ||
            '';

        const wrapper = root.querySelector('[data-cart-available-coupons]');
        const list = root.querySelector('[data-cart-available-coupons-list]');

        if (!wrapper || !list) return;

        if (!customerPhone) {
            wrapper.classList.add('hidden');
            list.replaceChildren();
            return;
        }

        wrapper.classList.remove('hidden');
        list.textContent = 'Loading your coupons...';

        try {
            const response = await fetch('/coupons/available', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN':
                        document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    customer_phone: customerPhone,
                }),
            });

            const result = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(result.message || 'Could not load coupons.');
            }

            list.replaceChildren();

            if (!Array.isArray(result.coupons) || result.coupons.length === 0) {
                list.textContent = 'No available coupons for this phone number.';
                return;
            }

            result.coupons.forEach((coupon) => {
                const button = document.createElement('button');

                button.type = 'button';
                button.dataset.selectCoupon = '';
                button.dataset.couponCode = coupon.coupon_code;
                button.className =
                    'flex flex-col w-full gap-1 p-3 text-left transition bg-white border border-orange-200 rounded-xl hover:border-orange-400 hover:bg-orange-50 dark:border-stone-700 dark:bg-stone-800 dark:hover:bg-stone-700';

                const code = document.createElement('span');
                code.className = 'text-sm font-bold text-orange-600 dark:text-orange-400';
                code.textContent = coupon.coupon_code;

                const type = coupon.discount_type === 'percentage'
                    ? `${Number(coupon.discount_value)}% OFF`
                    : `${formatPrice(Number(coupon.discount_value))} OFF`;

                const details = document.createElement('span');
                details.className = 'text-xs text-stone-600 dark:text-stone-300';
                details.textContent =
                    `${coupon.promotion_name} · ${type}`;

                const minimum = document.createElement('span');
                minimum.className = 'text-[11px] text-stone-500 dark:text-stone-400';

                minimum.textContent = Number(coupon.minimum_order_amount) > 0
                    ? `Minimum order: ${formatPrice(Number(coupon.minimum_order_amount))}`
                    : 'No minimum order';

                button.append(code, details, minimum);
                list.append(button);
            });

        } catch (error) {
            list.textContent = error.message || 'Could not load coupons.';
        }
    }


    function validateOrderStep1() {
        if (cart.length === 0 || !storeIsOpen) return false;

        const orderType = getActiveOrderType();
        const customerName = root.querySelector('[data-cart-customer-name]')?.value?.trim() || '';
        const customerPhone =
            root.querySelector('[data-cart-customer-phone]')?.value?.trim() ||
            root.querySelector('[data-cart-coupon-phone]')?.value?.trim() ||
            '';
        const streetAddress = root.querySelector('[data-cart-delivery-address]')?.value?.trim() || '';
        const deliveryAreaId = deliveryAreaEl?.value?.trim() || '';
        const sessionCodeInput = root.querySelector('[data-cart-session-code]');
        const sessionWrapper = root.querySelector('[data-cart-session-wrapper]');
        const hasActiveSession = root.querySelector('[data-cart-container]')?.dataset?.hasActiveSession === '1';
        const savedSessionCode = tableToken ? (window.localStorage.getItem(`sessionJoinCode:${tableToken}`) || '') : '';
        const sessionJoinCode = (sessionCodeInput?.value?.trim() || savedSessionCode || '').trim();
        const itemsTotal = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
        const enteredCouponCode =
            root.querySelector('[data-cart-coupon-code]')?.value?.trim() || '';

        if (orderType === 'dine_in' && hasActiveSession && !sessionJoinCode) {
            sessionWrapper?.classList.remove('hidden');
            setCartFeedback('This table has an active dining session. Enter the 4-digit session code to join.', 'error');
            return false;
        }

        if ((orderType === 'delivery' || orderType === 'pickup') && (!customerName || !customerPhone)) {
            setCartFeedback('Please enter your name and phone number.', 'error');
            return false;
        }
        if (enteredCouponCode && !appliedCoupon) {
            setCartFeedback(
                'Please apply your coupon before submitting the order.',
                'error'
            );
            return false;
        }
        if (orderType === 'delivery' && (!deliveryEnabled || !hasDeliveryAreas)) {
            setCartFeedback(
                !deliveryEnabled
                    ? 'Home delivery is currently disabled. Please choose Counter Pickup.'
                    : 'Home delivery is currently unavailable because no delivery areas are active.',
                'error'
            );
            return false;
        }
        if (orderType === 'delivery' && !deliveryAreaId) {
            setCartFeedback('Please select your delivery area.', 'error');
            return false;
        }
        if (orderType === 'delivery' && !streetAddress) {
            setCartFeedback('Please enter your street, building, or delivery directions.', 'error');
            return false;
        }
        if (orderType === 'delivery' && configuredMinDeliveryOrder > 0 && itemsTotal < configuredMinDeliveryOrder) {
            setCartFeedback(`Minimum order for delivery is ${formatPrice(configuredMinDeliveryOrder)}.`, 'error');
            return false;
        }

        return true;
    }

    async function submitOrder() {
        if (!validateOrderStep1()) return;

        const orderType = getActiveOrderType();
        const paymentMethod = getActivePaymentMethod();
        const selectedTableToken = tableToken || '';
        const customerName = root.querySelector('[data-cart-customer-name]')?.value?.trim() || '';
        const customerPhone = root.querySelector('[data-cart-customer-phone]')?.value?.trim() || '';
        const streetAddress = root.querySelector('[data-cart-delivery-address]')?.value?.trim() || '';
        const deliveryAreaId = deliveryAreaEl?.value?.trim() || '';
        const deliveryAddress = streetAddress;
        const notes = root.querySelector('[data-cart-notes]')?.value?.trim() || '';
        const paymentReference = root.querySelector('[data-cart-payment-reference]')?.value?.trim() || '';
        const paymentProofInput = root.querySelector('[data-cart-payment-proof]');
        const paymentProofFile = paymentProofInput?.files?.[0] || null;
        const sessionCodeInput = root.querySelector('[data-cart-session-code]');
        const sessionWrapper = root.querySelector('[data-cart-session-wrapper]');
        const savedSessionCode = tableToken ? (window.localStorage.getItem(`sessionJoinCode:${tableToken}`) || '') : '';
        const sessionJoinCode = (sessionCodeInput?.value?.trim() || savedSessionCode || '').trim();
        if (paymentMethod === 'mmqr' && (!paymentReference || !/^\d{6}$/.test(paymentReference))) {
            setCartFeedback('Please enter the last 6 digits of your transaction ID (numbers only).', 'error');
            return;
        }
        if (paymentMethod === 'mmqr' && !paymentProofFile) {
            setCartFeedback('Please upload your MMQR payment screenshot / slip.', 'error');
            return;
        }

        const submitBtns = Array.from(root.querySelectorAll('[data-cart-submit], [data-cart-next]'));
        submitBtns.forEach((btn) => {
            btn.disabled = true;
            btn.textContent = 'Submitting...';
        });
        setCartFeedback('');

        try {
            const formData = new FormData();
            formData.append('order_type', orderType);
            formData.append('payment_method', paymentMethod);
            if (appliedCoupon?.coupon_code) {
                formData.append('coupon_code', appliedCoupon.coupon_code);
            }
            if (selectedTableToken) formData.append('table_token', selectedTableToken);
            if (customerName) formData.append('customer_name', customerName);
            if (customerPhone) formData.append('customer_phone', customerPhone);
            if (deliveryAddress) formData.append('delivery_address', deliveryAddress);
            if (notes) formData.append('notes', notes);
            if (paymentMethod === 'mmqr') {
                if (paymentReference) formData.append('payment_reference', paymentReference);
                if (paymentProofFile) formData.append('payment_proof', paymentProofFile);
            }

            cart.forEach((item, index) => {
                formData.append(`items[${index}][menu_id]`, String(item.id));
                formData.append(`items[${index}][quantity]`, String(item.quantity));
            });

            const response = await fetch('/orders', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: formData,
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                const firstError = result.errors ? Object.values(result.errors).flat()[0] : null;
                throw new Error(firstError || result.message || 'Could not place the order. Please try again.');
            }

            const selectedLabel =
                tableName
                    ? ` for Table ${tableName}`
                    : (orderType === 'delivery' ? ' for delivery' : ' for pickup');
            cart = [];
            appliedCoupon = null;

            const couponInput = root.querySelector('[data-cart-coupon-code]');
            if (couponInput) couponInput.value = '';

            const couponPhone = root.querySelector('[data-cart-coupon-phone]');
            if (couponPhone) couponPhone.value = '';

            setCouponFeedback('');
            if (paymentProofInput) paymentProofInput.value = '';
            const refEl = root.querySelector('[data-cart-payment-reference]');
            if (refEl) refEl.value = '';
            const notesEl = root.querySelector('[data-cart-notes]');
            if (notesEl) notesEl.value = '';

            if (result.session_join_code && selectedTableToken) {
                try {
                    window.localStorage.setItem(`sessionJoinCode:${selectedTableToken}`, String(result.session_join_code));
                } catch {}
                const containerEl = root.querySelector('[data-cart-container]');
                if (containerEl) containerEl.dataset.hasActiveSession = '1';
                applySavedSessionCode();
            }

            renderCart();
            saveTrackedOrder({
                order_number: result.order_number,
                order_type: orderType || '',
                customer_phone: customerPhone || '',
                status: result.status || 'pending',
                payment_status: result.payment_status || 'pending',
                rejection_reason: result.rejection_reason || '',
                table_name: tableName || '',
            });
            renderOrderTracker();
            startOrderPolling();

            const successMsg = paymentMethod === 'cash'
                ? `Order ${result.order_number} placed${selectedLabel}. Please pay at the counter.`
                : `Order ${result.order_number} placed${selectedLabel}. Waiting for payment verification.`;
            setCartFeedback(successMsg, 'success');
            showToast(successMsg);
        } catch (error) {
            const errMsg = error.message || 'Could not place the order. Please try again.';
            if (errMsg.toLowerCase().includes('session code')) {
                if (selectedTableToken) {
                    try { window.localStorage.removeItem(`sessionJoinCode:${selectedTableToken}`); } catch {}
                }
                if (sessionCodeInput) {
                    sessionCodeInput.disabled = false;
                    sessionCodeInput.readOnly = false;
                    sessionCodeInput.classList.remove('cursor-not-allowed', 'opacity-75');
                }
                sessionWrapper?.classList.remove('hidden');
            }
            setCartFeedback(errMsg, 'error');
            showToast(errMsg);
        } finally {
            root.querySelectorAll('[data-cart-submit]').forEach((btn) => {
                btn.disabled = cart.length === 0 || !storeIsOpen;
                btn.textContent = storeIsOpen ? 'Submit Order' : 'Currently Closed';
            });
            root.querySelectorAll('[data-cart-next]').forEach((btn) => {
                btn.disabled = cart.length === 0 || !storeIsOpen;
            });
            setCartStep(cartStep);
        }
    }
    root.addEventListener('change', (event) => {
        const target = event.target;

        if (!(target instanceof HTMLInputElement)) return;

        if (
            target.matches(
                '[data-cart-customer-phone], [data-cart-coupon-phone]'
            )
        ) {
            loadAvailableCoupons();
        }
    });

    // Event Delegation
    root.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        const selectCouponBtn = target.closest('[data-select-coupon]');

        if (selectCouponBtn) {
            const couponInput = root.querySelector('[data-cart-coupon-code]');

            if (couponInput) {
                couponInput.value = selectCouponBtn.dataset.couponCode || '';
                couponInput.focus();

                appliedCoupon = null;

                setCouponFeedback(
                    'Coupon selected. Press Apply to validate it.',
                    'success'
                );
            }

            return;
        }
        const couponApplyBtn = target.closest('[data-cart-coupon-apply]');

        if (couponApplyBtn) {
            applyCoupon();
            return;
        }

        if (target.closest('#menu-search-clear')) {
            searchQuery = '';
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            applyFilters();
            return;
        }

        if (target.closest('#category-dropdown-trigger')) {
            if (categoryDropdownPanel && categoryDropdownPanel.classList.contains('hidden')) {
                openCategoryDropdown();
            } else {
                closeCategoryDropdown();
            }
            return;
        }

        if (target.closest('#sort-dropdown-trigger')) {
            if (sortDropdownPanel && sortDropdownPanel.classList.contains('hidden')) {
                openSortDropdown();
            } else {
                closeSortDropdown();
            }
            return;
        }

        const sortOptionBtn = target.closest('[data-sort-option]');
        if (sortOptionBtn) {
            applySortSelection(
                sortOptionBtn.dataset.sortOption || 'newest',
                sortOptionBtn.dataset.sortLabel || sortOptionBtn.textContent.trim()
            );
            closeSortDropdown();
            return;
        }

        const categoryBtn = target.closest('[data-category-filter]');
        if (categoryBtn) {
            if (categoryBtn.hasAttribute('data-reset-filters')) {
                searchQuery = '';
                if (searchInput) searchInput.value = '';
            }
            applyCategoryFilter(categoryBtn.dataset.categoryFilter || 'all');
            closeCategoryDropdown();
            closeCategorySidebar();
            return;
        }

        if (target.closest('#mobile-category-trigger')) {
            openCategorySidebar();
            return;
        }

        if (target.closest('[data-category-close]') || target.closest('[data-category-backdrop]')) {
            closeCategorySidebar();
            return;
        }

        const addBtn = target.closest('[data-action="add-to-cart"]');
        if (addBtn) {
            addToCart(addBtn.dataset.menuId);
            return;
        }

        if (target.closest('#cart-drawer-trigger') || target.closest('#header-order-status-pill')) {
            openCartDrawer();
            return;
        }

        if (target.closest('[data-order-refresh]')) {
            fetchTrackedOrderStatus(true);
            return;
        }

        if (target.closest('[data-order-dismiss]')) {
            stopOrderPolling();
            saveTrackedOrder(null);
            renderOrderTracker();
            return;
        }

        if (target.closest('[data-cart-close]') || target.closest('[data-cart-backdrop]')) {
            closeCartDrawer();
            return;
        }

        const incBtn = target.closest('[data-cart-inc]');
        if (incBtn) {
            updateCartQuantity(incBtn.dataset.cartInc, 1);
            return;
        }

        const decBtn = target.closest('[data-cart-dec]');
        if (decBtn) {
            updateCartQuantity(decBtn.dataset.cartDec, -1);
            return;
        }

        const removeBtn = target.closest('[data-cart-remove]');
        if (removeBtn) {
            removeFromCart(removeBtn.dataset.cartRemove);
            return;
        }

        if (target.closest('[data-cart-clear]')) {
            clearCart();
            setCartStep(1);
            showToast('Cart cleared.');
            return;
        }

        if (target.closest('[data-cart-next]')) {
            if (getActivePaymentMethod() === 'cash') {
                submitOrder();
            } else if (validateOrderStep1()) {
                setCartFeedback('');
                setCartStep(2);
            }
            return;
        }

        if (target.closest('[data-cart-prev]')) {
            setCartFeedback('');
            setCartStep(1);
            return;
        }

        if (target.closest('[data-cart-submit]')) {
            submitOrder();
        }
    });

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            searchQuery = searchInput.value || '';
            applyFilters();
        });
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            const sortValue = sortSelect.value || 'newest';

            if (sortSelect.dataset.serverSort === 'true') {
                const url = new URL(window.location.href);
                url.searchParams.set('sort', sortValue);
                url.searchParams.delete('page');
                window.location.assign(url.toString());
                return;
            }

            if (!menuCardsGrid) return;
            const sorted = [...menuCards].sort((a, b) => {
                const priceA = Number(a.dataset.price || 0);
                const priceB = Number(b.dataset.price || 0);
                const createdA = Number(a.dataset.createdAt || 0);
                const createdB = Number(b.dataset.createdAt || 0);
                const idA = Number(a.dataset.menuId || 0);
                const idB = Number(b.dataset.menuId || 0);
                const nameA = (a.dataset.name || '').toLowerCase();
                const nameB = (b.dataset.name || '').toLowerCase();

                switch (sortValue) {
                    case 'oldest':
                        return createdA - createdB || idA - idB;
                    case 'price_asc':
                        return priceA - priceB || createdB - createdA;
                    case 'price_desc':
                        return priceB - priceA || createdB - createdA;
                    case 'name_asc':
                        return nameA.localeCompare(nameB);
                    case 'newest':
                    default:
                        return createdB - createdA || idB - idA;
                }
            });

            sorted.forEach((card) => menuCardsGrid.appendChild(card));
        });
    }

    if (categoryDropdownSearch) {
        categoryDropdownSearch.addEventListener('input', () => {
            filterCategoryDropdownOptions(categoryDropdownSearch.value || '');
        });
    }

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Node)) return;
        if (categoryDropdown && !categoryDropdown.contains(event.target)) {
            closeCategoryDropdown();
        }
        if (sortDropdown && !sortDropdown.contains(event.target)) {
            closeSortDropdown();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        closeCartDrawer();
        closeCategoryDropdown();
        closeSortDropdown();
        closeCategorySidebar();
    });

    // Initial render
    const initialSelectedCategoryBtn = root.querySelector('#category-dropdown-panel [data-category-filter][aria-selected="true"]');
    applyCategoryFilter(initialSelectedCategoryBtn?.dataset.categoryFilter || 'all');
    renderCart();
    trackedOrder = loadTrackedOrder();
    renderOrderTracker();
    if (trackedOrder) {
        fetchTrackedOrderStatus(false);
        startOrderPolling();
    }
}

function initClientThemeAndBackToTop() {
    const themeToggleBtn = document.getElementById('client-theme-toggle');
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const isDark = document.documentElement.classList.toggle('dark');
            try {
                window.localStorage.setItem('clientTheme', isDark ? 'dark' : 'light');
            } catch {
                // Ignore storage errors
            }
        });
    }

    const backToTopBtn = document.getElementById('back-to-top-btn');
    if (backToTopBtn) {
        const updateVisibility = () => {
            const show = window.scrollY > 260;
            backToTopBtn.classList.toggle('opacity-0', !show);
            backToTopBtn.classList.toggle('pointer-events-none', !show);
            backToTopBtn.classList.toggle('translate-y-4', !show);
            backToTopBtn.classList.toggle('opacity-100', show);
            backToTopBtn.classList.toggle('translate-y-0', show);
        };

        window.addEventListener('scroll', updateVisibility, { passive: true });
        updateVisibility();

        backToTopBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
}

function bootstrapClientUi() {
    initClientThemeAndBackToTop();
    initMenuApp();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootstrapClientUi);
} else {
    bootstrapClientUi();
}
