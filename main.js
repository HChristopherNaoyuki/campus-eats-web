/*
FILE NAME: main.js
DATE MODIFIED: 2026-12-24

PURPOSE: Primary client-side application
functionality for Campus Eats. Handles cart
operations, form interactions, dynamic UI
behaviour, and coordination with backend
endpoints. Relies on error.js for
notifications.
ISSUES: None
*/

(function (window, document)
{
    "use strict";

    /* =============================================================
       Cart Model
       ============================================================= */

    /**
     * Represents a single cart item.
     *
     * @param {string|number} id
     * @param {string} name
     * @param {number} price
     * @param {string|number} vendorId
     * @param {string} vendorName
     * @param {number} quantity
     * @param {number} maxQty
     */
    function CartItem(id, name, price, vendorId,
        vendorName, quantity, maxQty)
    {
        this.id = id;
        this.name = name;
        this.price = parseFloat(price) || 0;
        this.vendorId = vendorId;
        this.vendorName = vendorName || "";
        this.quantity = parseInt(quantity, 10) || 1;
        this.maxQty = parseInt(maxQty, 10) || 99;
    }

    CartItem.prototype.lineTotal = function ()
    {
        return this.price * this.quantity;
    };

    /**
     * Cart storage key.
     */
    const CART_KEY = "campus_eats_cart";

    /**
     * Load cart from localStorage.
     *
     * @returns {CartItem[]}
     */
    function loadCart()
    {
        try
        {
            const raw = localStorage.getItem(CART_KEY);
            if (!raw)
            {
                return [];
            }
            const data = JSON.parse(raw);
            if (!Array.isArray(data))
            {
                return [];
            }
            return data.map(function (item)
            {
                return new CartItem(
                    item.id,
                    item.name,
                    item.price,
                    item.vendorId,
                    item.vendorName,
                    item.quantity,
                    item.maxQty
                );
            });
        }
        catch (e)
        {
            if (window.CampusEatsError)
            {
                window.CampusEatsError.reportError(e, false);
            }
            return [];
        }
    }

    /**
     * Persist cart to localStorage.
     *
     * @param {CartItem[]} items
     */
    function saveCart(items)
    {
        try
        {
            localStorage.setItem(CART_KEY,
                JSON.stringify(items));
        }
        catch (e)
        {
            if (window.CampusEatsError)
            {
                window.CampusEatsError.reportError(e, true);
            }
        }
    }

    /**
     * Cart manager object.
     */
    const cart =
    {
        items: loadCart(),

        /**
         * Add or increase quantity of an item.
         *
         * @param {CartItem} newItem
         */
        addItem: function (newItem)
        {
            if (!(newItem instanceof CartItem))
            {
                return;
            }

            // Enforce single-vendor cart for simplicity.
            if (this.items.length > 0
                && this.items[0].vendorId !== newItem.vendorId)
            {
                if (window.CampusEatsError)
                {
                    window.CampusEatsError.showWarning(
                        "Clear cart before ordering "
                        + "from a different vendor."
                    );
                }
                return;
            }

            let found = false;
            for (let i = 0; i < this.items.length; i++)
            {
                if (this.items[i].id === newItem.id)
                {
                    this.items[i].quantity = Math.min(
                        this.items[i].quantity
                            + newItem.quantity,
                        this.items[i].maxQty
                    );
                    found = true;
                    break;
                }
            }

            if (!found)
            {
                this.items.push(newItem);
            }

            saveCart(this.items);
            this.updateBadge();
        },

        /**
         * Update quantity of an existing item.
         *
         * @param {string|number} id
         * @param {number} qty
         */
        updateQuantity: function (id, qty)
        {
            const q = parseInt(qty, 10);
            for (let i = 0; i < this.items.length; i++)
            {
                if (this.items[i].id == id)
                {
                    if (q <= 0)
                    {
                        this.items.splice(i, 1);
                    }
                    else
                    {
                        this.items[i].quantity = Math.min(
                            q, this.items[i].maxQty
                        );
                    }
                    break;
                }
            }
            saveCart(this.items);
            this.updateBadge();
        },

        /**
         * Remove an item by id.
         *
         * @param {string|number} id
         */
        removeItem: function (id)
        {
            this.items = this.items.filter(function (item)
            {
                return item.id != id;
            });
            saveCart(this.items);
            this.updateBadge();
        },

        /**
         * Clear the entire cart.
         */
        clear: function ()
        {
            this.items = [];
            saveCart(this.items);
            this.updateBadge();
        },

        /**
         * Compute subtotal.
         *
         * @returns {number}
         */
        subtotal: function ()
        {
            let sum = 0;
            for (let i = 0; i < this.items.length; i++)
            {
                sum += this.items[i].lineTotal();
            }
            return Math.round(sum * 100) / 100;
        },

        /**
         * Update any cart badge elements.
         */
        updateBadge: function ()
        {
            const badges = document.querySelectorAll(
                ".cart-badge, #cartCount"
            );
            const count = this.items.reduce(
                function (acc, item)
                {
                    return acc + item.quantity;
                }, 0
            );
            badges.forEach(function (el)
            {
                el.textContent = String(count);
                el.style.display = count > 0
                    ? "inline-block"
                    : "none";
            });
        },

        /**
         * Return a plain object snapshot for
         * submission.
         *
         * @returns {Object[]}
         */
        toJSON: function ()
        {
            return this.items.map(function (item)
            {
                return {
                    id: item.id,
                    name: item.name,
                    price: item.price,
                    vendorId: item.vendorId,
                    vendorName: item.vendorName,
                    quantity: item.quantity
                };
            });
        }
    };

    /* =============================================================
       DOM Helpers
       ============================================================= */

    /**
     * Escape HTML to prevent XSS when inserting
     * text content via innerHTML is unavoidable.
     *
     * @param {string} str
     * @returns {string}
     */
    function escapeHtml(str)
    {
        if (str === null || str === undefined)
        {
            return "";
        }
        const div = document.createElement("div");
        div.textContent = String(str);
        return div.innerHTML;
    }

    /**
     * Simple CSRF token retrieval from meta tag.
     *
     * @returns {string}
     */
    function getCsrfToken()
    {
        const meta = document.querySelector(
            'meta[name="csrf-token"]'
        );
        return meta ? meta.getAttribute("content") : "";
    }

    /* =============================================================
       Event Bindings
       ============================================================= */

    /**
     * Bind add-to-cart buttons.
     */
    function bindAddToCart()
    {
        document.querySelectorAll(".add-to-cart-btn")
            .forEach(function (btn)
            {
                btn.addEventListener("click",
                    function ()
                    {
                        const id = this.getAttribute(
                            "data-item-id"
                        );
                        const name = this.getAttribute(
                            "data-item-name"
                        );
                        const price = this.getAttribute(
                            "data-item-price"
                        );
                        const vendorId = this.getAttribute(
                            "data-vendor-id"
                        );
                        const vendorName =
                            this.getAttribute(
                                "data-vendor-name"
                            );
                        const item = new CartItem(
                            id, name, price,
                            vendorId, vendorName, 1, 99
                        );
                        cart.addItem(item);
                        if (window.CampusEatsError)
                        {
                            window.CampusEatsError
                                .showSuccess(
                                    name + " added to cart"
                                );
                        }
                    });
            });
    }

    /**
     * Bind sidebar toggle for mobile.
     */
    function bindSidebarToggle()
    {
        const toggle = document.getElementById(
            "menuToggleBtn"
        );
        const sidebar = document.querySelector(".sidebar");
        if (!toggle || !sidebar)
        {
            return;
        }
        toggle.addEventListener("click", function ()
        {
            sidebar.classList.toggle("open");
        });
    }

    /**
     * Bind cart quantity controls on cart page.
     */
    function bindCartControls()
    {
        document.querySelectorAll("[data-cart-qty]")
            .forEach(function (input)
            {
                input.addEventListener("change",
                    function ()
                    {
                        const id = this.getAttribute(
                            "data-item-id"
                        );
                        cart.updateQuantity(
                            id, this.value
                        );
                        location.reload();
                    });
            });

        document.querySelectorAll("[data-cart-remove]")
            .forEach(function (btn)
            {
                btn.addEventListener("click",
                    function ()
                    {
                        const id = this.getAttribute(
                            "data-item-id"
                        );
                        cart.removeItem(id);
                        location.reload();
                    });
            });
    }

    /**
     * Auto-refresh order tracking pages.
     */
    function bindOrderTrackingRefresh()
    {
        const tracking = document.querySelector(
            ".tracking-container"
        );
        if (!tracking)
        {
            return;
        }
        setTimeout(function ()
        {
            location.reload();
        }, 30000);
    }

    /**
     * Initialise on DOM ready.
     */
    function init()
    {
        cart.updateBadge();
        bindAddToCart();
        bindSidebarToggle();
        bindCartControls();
        bindOrderTrackingRefresh();
    }

    if (document.readyState === "loading")
    {
        document.addEventListener(
            "DOMContentLoaded", init
        );
    }
    else
    {
        init();
    }

    // Expose public API
    window.CartItem = CartItem;
    window.campusEatsCart = cart;
    window.campusEatsEscape = escapeHtml;
    window.campusEatsCsrf = getCsrfToken;

})(window, document);
