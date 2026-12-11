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
    return `${Math.round(safe).toLocaleString('en-US')} MMK`;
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

    const orderTypeEl = root.querySelector('[data-cart-order-type]');
    const paymentMethodEl = root.querySelector('[data-cart-payment-method]');
    const paymentReferenceInputEl = root.querySelector('[data-cart-payment-reference]');
    if (paymentReferenceInputEl) {
        paymentReferenceInputEl.addEventListener('input', () => {
            const sanitized = (paymentReferenceInputEl.value || '').replace(/\D+/g, '');
            if (paymentReferenceInputEl.value !== sanitized) {
                paymentReferenceInputEl.value = sanitized;
            }
        });
    }
    const mmqrSectionEl = root.querySelector('[data-cart-mmqr-section]');
    const customerFieldsEl = root.querySelector('[data-cart-customer-fields]');
    const addressWrapperEl = root.querySelector('[data-cart-address-wrapper]');
    const deliveryAreaEl = root.querySelector('[data-cart-delivery-area-id]');
    const deliveryEnabled = root.dataset.deliveryEnabled !== '0';
    const hasDeliveryAreas = root.dataset.hasDeliveryAreas === '1';
    const minDeliveryHintEl = root.querySelector('[data-cart-min-delivery-hint]');

    const ACTIVE_OPT_CLASS = 'flex w-full items-center justify-between rounded-xl bg-orange-500 px-3 py-2 text-left text-xs font-medium text-white transition';
    const INACTIVE_OPT_CLASS = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium text-stone-700 transition hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300';

    function getActiveOrderType() {
        return tableToken ? 'dine_in' : (orderTypeEl?.value || 'delivery');
    }

    function getActivePaymentMethod() {
        return tableToken ? (paymentMethodEl?.value || 'mmqr') : 'mmqr';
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
    }

    if (orderTypeEl) {
        orderTypeEl.addEventListener('change', () => {
            syncCheckoutFieldsVisibility();
            renderCart();
        });
    }
    if (paymentMethodEl) {
        paymentMethodEl.addEventListener('change', syncCheckoutFieldsVisibility);
    }

    const cartOrangeDropdowns = Array.from(root.querySelectorAll('[data-cart-orange-select]'));
    const closeCartOrangeDropdowns = (except = null) => {
        cartOrangeDropdowns.forEach((dd) => {
            if (dd === except) return;
            dd.querySelector('[data-orange-select-menu]')?.classList.add('hidden');
            dd.querySelector('[data-orange-select-trigger]')?.setAttribute('aria-expanded', 'false');
            dd.querySelector('[data-orange-select-chevron]')?.classList.remove('rotate-180');
        });
    };
    cartOrangeDropdowns.forEach((dd) => {
        const trigger = dd.querySelector('[data-orange-select-trigger]');
        const menu = dd.querySelector('[data-orange-select-menu]');
        const input = dd.querySelector('[data-orange-select-input]');
        const labelEl = dd.querySelector('[data-orange-select-label]');
        const chevron = dd.querySelector('[data-orange-select-chevron]');

        trigger?.addEventListener('click', (e) => {
            e.stopPropagation();
            if (trigger.disabled) return;
            const isOpen = !menu?.classList.contains('hidden');
            closeCartOrangeDropdowns(dd);
            menu?.classList.toggle('hidden', isOpen);
            trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            chevron?.classList.toggle('rotate-180', !isOpen);
        });

        menu?.addEventListener('click', (e) => {
            const optBtn = e.target.closest('[data-orange-select-option]');
            if (!optBtn) return;

            const nextVal = optBtn.dataset.orangeSelectOption ?? '';
            const nextText = optBtn.dataset.orangeSelectText || optBtn.textContent?.trim() || '';
            const nextName = optBtn.dataset.name || nextText;
            if (input) {
                input.value = nextVal;
                input.dataset.selectedName = nextName;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (labelEl) labelEl.textContent = nextText;

            const options = Array.from(menu.querySelectorAll('[data-orange-select-option]'));
            options.forEach((btn, bIdx) => {
                btn.className = `${bIdx > 0 ? 'mt-0.5 ' : ''}${btn === optBtn ? ACTIVE_OPT_CLASS : INACTIVE_OPT_CLASS}`;
            });
            closeCartOrangeDropdowns();
        });
    });

    document.addEventListener('click', () => closeCartOrangeDropdowns());
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeCartOrangeDropdowns();
    });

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
    let activeCategory = 'all';
    let searchQuery = '';

    // Elements
    const menuCards = Array.from(root.querySelectorAll('[data-menu-card]'));
    const filterEmptyEl = document.getElementById('menu-filter-empty');
    const categoryButtons = Array.from(root.querySelectorAll('[data-category-filter]'));
    const searchInput = document.getElementById('menu-search-input');
    const searchClearBtn = document.getElementById('menu-search-clear');
    const sortSelect = document.getElementById('menu-sort-select');
    const sortDropdown = document.getElementById('sort-dropdown');
    const sortDropdownTrigger = document.getElementById('sort-dropdown-trigger');
    const sortDropdownLabel = document.getElementById('sort-dropdown-label');
    const sortDropdownPanel = document.getElementById('sort-dropdown-panel');
    const menuCardsGrid = document.getElementById('menu-cards-grid');

    const categoryDropdown = document.getElementById('category-dropdown');
    const categoryDropdownTrigger = document.getElementById('category-dropdown-trigger');
    const categoryDropdownLabel = document.getElementById('category-dropdown-label');
    const categoryDropdownPanel = document.getElementById('category-dropdown-panel');
    const categoryDropdownSearch = document.getElementById('category-dropdown-search');
    const categoryDropdownEmpty = document.getElementById('category-dropdown-empty');
    const categoryDropdownOptions = Array.from(root.querySelectorAll('[data-category-option]'));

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
    const cartContainers = Array.from(root.querySelectorAll('[data-cart-container]'));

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
        if (sortSelect) {
            sortSelect.value = sortValue;
        }
        if (sortDropdownLabel && sortLabel) {
            sortDropdownLabel.textContent = sortLabel;
        }
        document.querySelectorAll('[data-sort-option]').forEach((btn) => {
            const isActive = (btn.dataset.sortOption || '') === sortValue;
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            btn.className = isActive
                ? 'flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 bg-orange-500 text-white'
                : 'flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-50 dark:hover:bg-orange-500/15 dark:hover:text-orange-300';
        });
        closeSortDropdown();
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
                    : 'flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-50 dark:hover:bg-orange-500/15 dark:hover:text-orange-300';
            } else if (btn.closest('#mobile-category-sidebar')) {
                btn.className = isSelected
                    ? 'flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 bg-orange-500 text-white'
                    : 'flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-50 dark:hover:bg-stone-800 dark:hover:text-orange-400';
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
    function syncCardQuantityControls() {
        const qtyById = new Map(cart.map((item) => [Number(item.id), Number(item.quantity)]));

        document.querySelectorAll('[data-cart-action-wrap]').forEach((wrap) => {
            const menuId = Number(wrap.dataset.menuId);
            const addBtn = wrap.querySelector('[data-action="add-to-cart"]');
            const qtyControl = wrap.querySelector('[data-card-qty-control]');
            const qtyValueEl = wrap.querySelector('[data-card-qty-value]');
            const incBtn = wrap.querySelector('[data-cart-inc]');

            if (!addBtn || !qtyControl || !qtyValueEl) return;

            const qty = qtyById.get(menuId) || 0;
            const menuInfo = menuMap.get(menuId);
            const stockQty = menuInfo && menuInfo.stock_quantity !== null && menuInfo.stock_quantity !== undefined
                ? Number(menuInfo.stock_quantity)
                : null;

            if (qty > 0) {
                addBtn.classList.add('hidden');
                qtyControl.classList.remove('hidden');
                qtyControl.classList.add('inline-flex');
                qtyValueEl.textContent = String(qty);
                if (incBtn) {
                    incBtn.disabled = stockQty !== null && qty >= stockQty;
                }
            } else {
                addBtn.classList.remove('hidden');
                qtyControl.classList.add('hidden');
                qtyControl.classList.remove('inline-flex');
            }
        });
    }

    const SPICE_OPTIONS = ['Default', 'Mild', 'Medium', 'Spicy', 'Extra Spicy'];
    const KITCHEN_TAGS = ['No Peanuts', 'No Shellfish', 'No Dairy', 'No Egg', 'No Gluten', 'No MSG', 'No Onion/Garlic', 'Less Oil', 'Less Salt', 'Sauce on Side'];

    function buildItemNotesString(item) {
        const parts = [];
        if (item.spice_level && item.spice_level !== 'Default') {
            parts.push(`Spice: ${item.spice_level}`);
        }
        if (Array.isArray(item.tags) && item.tags.length > 0) {
            parts.push(item.tags.join(', '));
        }
        if (item.custom_note && item.custom_note.trim() !== '') {
            parts.push(item.custom_note.trim());
        }
        return parts.join(' | ');
    }

    function renderCart() {
        saveCartToStorage(cart);
        syncCardQuantityControls();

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
                        const menuInfo = menuMap.get(safeId);
                        const stockQty = menuInfo && menuInfo.stock_quantity !== null && menuInfo.stock_quantity !== undefined
                            ? Number(menuInfo.stock_quantity)
                            : null;
                        const atMaxStock = stockQty !== null && item.quantity >= stockQty;
                        const safeName = escapeHtml(item.name);
                        const safeCategory = item.category ? escapeHtml(item.category) : '';
                        const safeImg = escapeHtml(item.image_url || placeholderImage);
                        const safePlaceholder = escapeHtml(placeholderImage);
                        const lineTotal = escapeHtml(formatPrice(item.price * item.quantity));
                        const unitPrice = escapeHtml(formatPrice(item.price));
                        const itemNotesSummary = buildItemNotesString(item);
                        const safeNotesSummary = itemNotesSummary ? escapeHtml(itemNotesSummary) : '';
                        const activeSpice = item.spice_level || 'Default';
                        const activeTags = Array.isArray(item.tags) ? item.tags : [];
                        const isNotesOpen = Boolean(item.notes_open);

                        return `
                            <li class="group rounded-2xl border border-stone-200/80 bg-white/90 p-3 shadow-sm transition hover:border-orange-300/80 dark:border-stone-800 dark:bg-stone-800/75 dark:hover:border-orange-500/35">
                                <div class="flex items-center gap-3">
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
                                                    ${atMaxStock ? `<span class="text-[10px] font-semibold text-amber-600 dark:text-amber-400">Max ${stockQty} in stock</span>` : ''}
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
                                                    ${atMaxStock ? 'disabled' : ''}
                                                    class="flex h-7 w-7 items-center justify-center rounded-lg text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-orange-500 ${atMaxStock ? 'cursor-not-allowed text-stone-300 dark:text-stone-600' : 'text-stone-700 hover:bg-white hover:text-orange-600 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400'}"
                                                    data-cart-inc="${safeId}"
                                                    aria-label="Increase quantity of ${safeName}"
                                                >+</button>
                                            </div>

                                            <div class="flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    data-cart-note-toggle="${safeId}"
                                                    class="rounded-lg px-2 py-1 text-[11px] font-semibold transition ${isNotesOpen || safeNotesSummary ? 'bg-orange-50 text-orange-700 dark:bg-orange-500/15 dark:text-orange-300' : 'text-stone-500 hover:bg-stone-100 hover:text-stone-800 dark:text-stone-400 dark:hover:bg-stone-700/60 dark:hover:text-stone-200'}"
                                                >
                                                    ${safeNotesSummary ? 'Edit Note' : '+ Note / Allergy'}
                                                </button>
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
                                    </div>
                                </div>

                                ${safeNotesSummary ? `<p class="mt-2 rounded-lg bg-amber-50/80 px-2.5 py-1 text-[11px] font-medium text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">${safeNotesSummary}</p>` : ''}

                                <div class="${isNotesOpen ? 'mt-2.5 space-y-2 border-t border-stone-200/70 pt-2.5 dark:border-stone-700/70' : 'hidden'}" data-cart-note-panel="${safeId}">
                                    <div>
                                        <p class="mb-1 text-[10px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Spice Level</p>
                                        <div class="flex flex-wrap gap-1">
                                            ${SPICE_OPTIONS.map((sp) => {
                                                const active = activeSpice === sp;
                                                return `<button type="button" data-cart-spice="${safeId}" data-spice-value="${escapeHtml(sp)}" class="rounded-lg px-2 py-0.5 text-[11px] font-semibold transition ${active ? 'bg-orange-500 text-white' : 'border border-stone-200 bg-white text-stone-600 hover:border-orange-300 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-300'}">${escapeHtml(sp)}</button>`;
                                            }).join('')}
                                        </div>
                                    </div>
                                    <div>
                                        <p class="mb-1 text-[10px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Allergies &amp; Kitchen Preferences</p>
                                        <div class="flex flex-wrap gap-1">
                                            ${KITCHEN_TAGS.map((tag) => {
                                                const active = activeTags.includes(tag);
                                                return `<button type="button" data-cart-tag="${safeId}" data-tag-value="${escapeHtml(tag)}" class="rounded-lg px-2 py-0.5 text-[11px] font-medium transition ${active ? 'bg-orange-500 text-white' : 'border border-stone-200 bg-white text-stone-600 hover:border-orange-300 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-300'}">${escapeHtml(tag)}</button>`;
                                            }).join('')}
                                        </div>
                                    </div>
                                    <div>
                                        <input
                                            type="text"
                                            maxlength="250"
                                            value="${escapeHtml(item.custom_note || '')}"
                                            data-cart-item-note="${safeId}"
                                            placeholder="Other allergy or cooking instruction for ${safeName}..."
                                            class="w-full rounded-lg border border-stone-200 bg-white px-2.5 py-1.5 text-xs text-stone-800 outline-none placeholder:text-stone-400 focus:border-orange-400 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100 dark:placeholder:text-stone-500"
                                        >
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
        const finalTotal = totalPrice + deliveryFee;

        cartContainers.forEach((container) => {
            const itemsEl = container.querySelector('[data-cart-items]');
            const qtyEl = container.querySelector('[data-cart-total-qty]');
            const priceEl = container.querySelector('[data-cart-total-price]');
            const deliveryFeeRowEl = container.querySelector('[data-cart-delivery-fee-row]');
            const deliveryFeeEl = container.querySelector('[data-cart-delivery-fee]');
            const qrAmountEl = container.querySelector('[data-cart-qr-amount]');
            const checkoutFieldsEl = container.querySelector('[data-checkout-fields]');
            const badgeEl = container.querySelector('[data-cart-count-badge]');
            const clearBtn = container.querySelector('[data-cart-clear]');
            const submitBtn = container.querySelector('[data-cart-submit]');

            if (itemsEl) itemsEl.innerHTML = itemsHtml;
            if (qtyEl) qtyEl.textContent = String(totalQty);
            if (deliveryFeeRowEl) {
                deliveryFeeRowEl.classList.toggle('hidden', !(isDelivery && deliveryFee > 0));
                deliveryFeeRowEl.classList.toggle('flex', isDelivery && deliveryFee > 0);
            }
            if (deliveryFeeEl) deliveryFeeEl.textContent = formatPrice(deliveryFee);
            if (priceEl) priceEl.textContent = formatPrice(finalTotal);
            if (qrAmountEl) qrAmountEl.textContent = formatPrice(finalTotal);
            if (checkoutFieldsEl) checkoutFieldsEl.classList.toggle('hidden', !hasItems);
            if (badgeEl) badgeEl.textContent = `${totalQty} ${totalQty === 1 ? 'item' : 'items'}`;
            if (clearBtn) clearBtn.disabled = !hasItems;
            if (submitBtn) submitBtn.disabled = !hasItems || !storeIsOpen;
        });
    }

    function addToCart(menuId) {
        const menu = menuMap.get(Number(menuId));
        if (!menu || !menu.is_available) return;

        const stockQty = menu.stock_quantity !== null && menu.stock_quantity !== undefined
            ? Number(menu.stock_quantity)
            : null;
        if (stockQty !== null && stockQty <= 0) {
            showToast(`${menu.name} is currently out of stock.`, true);
            return;
        }

        const existing = cart.find((item) => item.id === Number(menu.id));
        const nextQty = (existing ? existing.quantity : 0) + 1;
        if (stockQty !== null && nextQty > stockQty) {
            showToast(`Only ${stockQty} ${menu.name} available in stock.`, true);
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
            showToast(`Only ${stockQty} ${cart[index].name} available in stock.`, true);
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

    function saveTrackedOrder(order) {
        trackedOrder = order;
        try {
            if (order) {
                window.localStorage.setItem(ORDER_STORAGE_KEY, JSON.stringify(order));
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
                const tablePart = trackedOrder.table_name ? ` · Table ${trackedOrder.table_name}` : '';
                const codePart = trackedOrder.session_join_code ? ` · Session Code: ${trackedOrder.session_join_code}` : '';
                numEl.textContent = `${trackedOrder.order_number}${tablePart}${codePart}`;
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

    function startOrderPolling() {
        stopOrderPolling();
        if (!trackedOrder || trackedOrder.status === 'completed' || trackedOrder.status === 'cancelled') {
            return;
        }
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

    async function submitOrder() {
        if (cart.length === 0 || !storeIsOpen) return;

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
        const hasActiveSession = root.querySelector('[data-cart-container]')?.dataset?.hasActiveSession === '1';
        const savedSessionCode = tableToken ? (window.localStorage.getItem(`sessionJoinCode:${tableToken}`) || '') : '';
        const sessionJoinCode = (sessionCodeInput?.value?.trim() || savedSessionCode || '').trim();
        const itemsTotal = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);

        if (orderType === 'dine_in' && hasActiveSession && !sessionJoinCode) {
            sessionWrapper?.classList.remove('hidden');
            setCartFeedback('This table has an active dining session. Enter the 4-digit session code to join.', 'error');
            return;
        }

        if ((orderType === 'delivery' || orderType === 'pickup') && (!customerName || !customerPhone)) {
            setCartFeedback('Please enter your name and phone number.', 'error');
            return;
        }
        if (orderType === 'delivery' && (!deliveryEnabled || !hasDeliveryAreas)) {
            setCartFeedback(
                !deliveryEnabled
                    ? 'Home delivery is currently disabled. Please choose Counter Pickup.'
                    : 'Home delivery is currently unavailable because no delivery areas are active.',
                'error'
            );
            return;
        }
        if (orderType === 'delivery' && !deliveryAreaId) {
            setCartFeedback('Please select your delivery area.', 'error');
            return;
        }
        if (orderType === 'delivery' && !streetAddress) {
            setCartFeedback('Please enter your street, building, or delivery directions.', 'error');
            return;
        }
        if (orderType === 'delivery' && configuredMinDeliveryOrder > 0 && itemsTotal < configuredMinDeliveryOrder) {
            setCartFeedback(`Minimum order for delivery is ${formatPrice(configuredMinDeliveryOrder)}.`, 'error');
            return;
        }
        if (paymentMethod === 'mmqr' && !paymentProofFile && !paymentReference) {
            setCartFeedback('Please scan the MMQR code and upload your payment screenshot or enter the transaction ID.', 'error');
            return;
        }
        if (paymentMethod === 'mmqr' && paymentReference && !/^\d{6,120}$/.test(paymentReference)) {
            setCartFeedback('Transaction ID must be at least 6 digits using numbers only.', 'error');
            return;
        }

        const submitBtns = Array.from(root.querySelectorAll('[data-cart-submit]'));
        submitBtns.forEach((btn) => {
            btn.disabled = true;
            btn.textContent = 'Submitting...';
        });
        setCartFeedback('');

        try {
            const formData = new FormData();
            formData.append('order_type', orderType);
            formData.append('payment_method', paymentMethod);
            if (selectedTableToken) formData.append('table_token', selectedTableToken);
            if (sessionJoinCode) formData.append('session_join_code', sessionJoinCode);
            if (customerName) formData.append('customer_name', customerName);
            if (customerPhone) formData.append('customer_phone', customerPhone);
            if (orderType === 'delivery' && deliveryAreaId) formData.append('delivery_area_id', deliveryAreaId);
            if (deliveryAddress) formData.append('delivery_address', deliveryAddress);
            if (notes) formData.append('notes', notes);
            if (paymentMethod === 'mmqr') {
                if (paymentReference) formData.append('payment_reference', paymentReference);
                if (paymentProofFile) formData.append('payment_proof', paymentProofFile);
            }

            cart.forEach((item, index) => {
                formData.append(`items[${index}][menu_id]`, String(item.id));
                formData.append(`items[${index}][quantity]`, String(item.quantity));
                const itemNote = buildItemNotesString(item);
                if (itemNote) {
                    formData.append(`items[${index}][notes]`, itemNote);
                }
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
            if (paymentProofInput) paymentProofInput.value = '';
            const refEl = root.querySelector('[data-cart-payment-reference]');
            if (refEl) refEl.value = '';
            const notesEl = root.querySelector('[data-cart-notes]');
            if (notesEl) notesEl.value = '';

            if (result.session_join_code && selectedTableToken) {
                try {
                    window.localStorage.setItem(`sessionJoinCode:${selectedTableToken}`, String(result.session_join_code));
                } catch {}
                if (sessionCodeInput) sessionCodeInput.value = String(result.session_join_code);
            }

            renderCart();
            saveTrackedOrder({
                order_number: result.order_number,
                status: result.status || 'pending',
                payment_status: result.payment_status || 'pending',
                rejection_reason: result.rejection_reason || '',
                table_name: result.table_name || tableName || '',
                session_join_code: result.session_join_code || '',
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
                sessionWrapper?.classList.remove('hidden');
            }
            setCartFeedback(errMsg, 'error');
            showToast(errMsg);
        } finally {
            submitBtns.forEach((btn) => {
                btn.disabled = cart.length === 0 || !storeIsOpen;
                btn.textContent = storeIsOpen ? 'Submit Order' : 'Currently Closed';
            });
        }
    }

    // Event Delegation
    root.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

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
                closeSortDropdown();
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
                sortOptionBtn.dataset.sortLabel || 'Newest First'
            );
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

        const noteToggleBtn = target.closest('[data-cart-note-toggle]');
        if (noteToggleBtn) {
            const id = Number(noteToggleBtn.dataset.cartNoteToggle);
            const item = cart.find((row) => row.id === id);
            if (item) {
                item.notes_open = !item.notes_open;
                renderCart();
            }
            return;
        }

        const spiceBtn = target.closest('[data-cart-spice]');
        if (spiceBtn) {
            const id = Number(spiceBtn.dataset.cartSpice);
            const item = cart.find((row) => row.id === id);
            if (item) {
                item.spice_level = spiceBtn.dataset.spiceValue || 'Default';
                renderCart();
            }
            return;
        }

        const tagBtn = target.closest('[data-cart-tag]');
        if (tagBtn) {
            const id = Number(tagBtn.dataset.cartTag);
            const tagVal = tagBtn.dataset.tagValue || '';
            const item = cart.find((row) => row.id === id);
            if (item && tagVal) {
                const tags = Array.isArray(item.tags) ? [...item.tags] : [];
                const idx = tags.indexOf(tagVal);
                if (idx >= 0) {
                    tags.splice(idx, 1);
                } else {
                    tags.push(tagVal);
                }
                item.tags = tags;
                renderCart();
            }
            return;
        }

        const orderChipBtn = target.closest('[data-order-note-chip]');
        if (orderChipBtn) {
            const chip = orderChipBtn.dataset.orderNoteChip || '';
            const notesInput = root.querySelector('[data-cart-notes]');
            if (notesInput && chip) {
                const existing = (notesInput.value || '').trim();
                if (!existing.toLowerCase().includes(chip.toLowerCase())) {
                    notesInput.value = existing ? `${existing}, ${chip}` : chip;
                }
                notesInput.focus();
            }
            return;
        }
        if (target.closest('[data-cart-clear]')) {
            clearCart();
            showToast('Cart cleared.');
            return;
        }

        if (target.closest('[data-cart-submit]')) {
            submitOrder();
        }
    });

    document.addEventListener('input', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement)) return;
        const noteMenuId = target.dataset.cartItemNote;
        if (!noteMenuId) return;

        const item = cart.find((row) => row.id === Number(noteMenuId));
        if (item) {
            item.custom_note = target.value || '';
            saveCartToStorage(cart);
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
    applyCategoryFilter('all');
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
