import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Global Cart Store
Alpine.store('cart', {
    drawerOpen: false,
    quickViewOpen: false,
    quickViewProduct: null,
    buyNowModalOpen: false,
    buyNowProduct: null,
    phoneModalOpen: false,
    phoneInput: '',
    phoneError: '',
    phoneSubmitting: false,
    pendingCartAction: null,
    customerPhone: '',
    items: [],
    count: 0,
    subtotal: 0,
    freeShippingThreshold: 2500,

    init() {
        try {
            const stored = (localStorage.getItem('moutoshi_customer_phone') || '').trim();
            if (stored) {
                this.customerPhone = stored;
            }
        } catch (e) {}

        if (window.__MOUTOSHI_INIT__) {
            const initData = window.__MOUTOSHI_INIT__;
            this.items = initData.items || [];
            this.count = initData.count || 0;
            this.subtotal = initData.subtotal || 0;
            this.freeShippingThreshold = initData.freeShippingThreshold || 2500;

            if (initData.customer_phone) {
                this.setSavedPhone(initData.customer_phone);
            } else if (this.customerPhone && /^01[3-9]\d{8}$/.test(this.customerPhone)) {
                this.syncPhoneToServer(this.customerPhone).catch(() => {});
            }
        } else {
            this.fetchCart();
        }
    },

    normalizeBdPhone(raw) {
        const digits = String(raw || '').replace(/\D+/g, '');
        if (digits.startsWith('8801') && digits.length === 13) {
            return digits.slice(2);
        }
        return digits;
    },

    setSavedPhone(phone) {
        const clean = this.normalizeBdPhone(phone);
        if (!clean) return;
        this.customerPhone = clean;
        try {
            localStorage.setItem('moutoshi_customer_phone', clean);
        } catch (e) {}
        window.dispatchEvent(new CustomEvent('moutoshi:phone-saved', { detail: { phone: clean } }));
    },

    toggleDrawer() {
        this.drawerOpen = !this.drawerOpen;
    },

    openDrawer() {
        this.drawerOpen = true;
    },

    closeDrawer() {
        this.drawerOpen = false;
    },

    closePhoneModal() {
        this.phoneModalOpen = false;
        this.phoneError = '';
        this.pendingCartAction = null;
    },

    async fetchCart() {
        try {
            const res = await fetch('/cart/data');
            const data = await res.json();
            this.items = data.items || [];
            this.count = data.count || 0;
            this.subtotal = data.subtotal || 0;
            this.freeShippingThreshold = data.freeShippingThreshold || 2500;

            if (data.customer_phone) {
                this.setSavedPhone(data.customer_phone);
            } else if (this.customerPhone && /^01[3-9]\d{8}$/.test(this.customerPhone)) {
                this.syncPhoneToServer(this.customerPhone).catch(() => {});
            }
        } catch (err) {
            console.error('Failed to fetch cart:', err);
        }
    },

    async syncPhoneToServer(phone) {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/cart/phone', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ customer_phone: phone }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            const firstErr = data?.errors?.customer_phone?.[0] || data?.message || 'Please enter a valid 11-digit mobile number (01XXXXXXXXX).';
            throw new Error(firstErr);
        }
        return data.customer_phone || phone;
    },

    async submitPhoneAndContinue() {
        const clean = this.normalizeBdPhone(this.phoneInput);
        if (!/^01[3-9]\d{8}$/.test(clean)) {
            this.phoneError = 'সঠিক ১১ সংখ্যার মোবাইল নাম্বার দিন (যেমন: 017XXXXXXXX)';
            return;
        }

        this.phoneSubmitting = true;
        this.phoneError = '';

        try {
            const saved = await this.syncPhoneToServer(clean);
            this.setSavedPhone(saved);
            const pending = this.pendingCartAction;
            this.phoneModalOpen = false;
            this.pendingCartAction = null;
            this.phoneSubmitting = false;

            if (pending) {
                await this.performAddToCart(
                    pending.productId,
                    pending.quantity,
                    pending.variant,
                    {
                        redirectToCheckout: pending.redirectToCheckout,
                        customization: pending.customization || null,
                    }
                );
            }
        } catch (err) {
            this.phoneSubmitting = false;
            this.phoneError = err.message || 'Could not save mobile number. Please try again.';
        }
    },

    async addToCart(productId, quantity = 1, variant = '', options = {}) {
        if (!this.customerPhone) {
            this.pendingCartAction = {
                productId,
                quantity,
                variant,
                redirectToCheckout: Boolean(options.redirectToCheckout),
                customization: options.customization || null,
            };
            this.phoneInput = '';
            this.phoneError = '';
            this.phoneModalOpen = true;
            return;
        }

        await this.performAddToCart(productId, quantity, variant, options);
    },

    async performAddToCart(productId, quantity = 1, variant = '', options = {}) {
        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const custom = options.customization || {};
            const payload = {
                product_id: productId,
                quantity: quantity,
                variant: variant,
                customer_phone: this.customerPhone || null,
            };
            if (custom.custom_text) payload.custom_text = custom.custom_text;
            if (custom.custom_size) payload.custom_size = custom.custom_size;
            if (custom.custom_color) payload.custom_color = custom.custom_color;
            if (custom.custom_placement) payload.custom_placement = custom.custom_placement;
            if (custom.custom_font) payload.custom_font = custom.custom_font;
            if (custom.custom_text_color) payload.custom_text_color = custom.custom_text_color;

            const res = await fetch('/cart/add', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.success) {
                this.items = data.items;
                this.count = data.count;
                this.subtotal = data.subtotal;
                if (typeof window.fbq === 'function' && data.added_product) {
                    window.fbq('track', 'AddToCart', {
                        content_ids: [String(data.added_product.id)],
                        content_name: data.added_product.name,
                        content_type: 'product',
                        value: Number(data.added_product.value || 0),
                        currency: 'BDT',
                    }, data.meta_event_id ? { eventID: data.meta_event_id } : undefined);
                }
                if (options.redirectToCheckout) {
                    window.location.href = '/checkout';
                } else {
                    this.openDrawer();
                }
            }
        } catch (err) {
            console.error('Error adding to cart:', err);
            if (options.redirectToCheckout) {
                window.location.href = '/checkout';
            }
        }
    },

    async updateQuantity(cartKey, quantity) {
        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('/cart/update', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    cart_key: cartKey,
                    quantity: quantity
                })
            });
            const data = await res.json();
            if (data.success) {
                this.items = data.items;
                this.count = data.count;
                this.subtotal = data.subtotal;
            }
        } catch (err) {
            console.error('Error updating cart:', err);
        }
    },

    async removeItem(cartKey) {
        await this.updateQuantity(cartKey, 0);
    },

    openBuyNow(product, selectedVariant = '', customization = null) {
        this.buyNowProduct = {
            ...product,
            selectedVariant: selectedVariant || (product.variants?.[0]?.name || ''),
            customization: customization || null,
            initialQty: Number(product.quantity || 1),
        };
        this.buyNowModalOpen = true;
        window.dispatchEvent(new CustomEvent('moutoshi:buynow-opened', { detail: { qty: this.buyNowProduct.initialQty } }));

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch('/analytics/track', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token || '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    event_type: 'checkout_start',
                    product_id: product.id || null,
                }),
            }).catch(() => {});
        } catch (e) {}
    },

    closeBuyNow() {
        this.buyNowModalOpen = false;
        this.buyNowProduct = null;
    }
});

Alpine.start();
