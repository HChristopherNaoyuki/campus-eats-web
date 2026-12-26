/*
FILE NAME: main.js
DATE MODIFIED: 2026-12-26

PURPOSE: Primary client-side application
functionality for Campus Eats. Handles cart
operations, form interactions, dynamic UI
behaviour, and coordination with backend
endpoints. Relies on error.js for
notifications.

CHANGES: Cart page now renders controls and
defers clearing until the server accepts the
order (CE-08). The checkout submit listener
was moved out of inline script (CE-02).
ISSUES: Checkout DOM contract unconfirmed.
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
         * submission. Only id and quantity are sent;
         * the server loads price and vendor (CE-03).
         *
         * @returns {Object[]}
         */
        toJSON: function ()
        {
            return this.items.map(function (item)
            {
                return {
                    id: item.id,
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
       Cart Page Rendering (CE-08)
       ============================================================= */

    /**
     * Render the cart page into the container
     * identified by the data attribute
     * data-cart-container. Every value is set
     * with textContent, not innerHTML.
     */
    function renderCartPage()
    {
        const container = document.querySelector(
            "[data-cart-container]"
        );
        if (!container)
        {
            return;
        }

        while (container.firstChild)
        {
            container.removeChild(container.firstChild);
        }

        if (cart.items.length === 0)
        {
            const empty = document.createElement("p");
            empty.className = "empty-state";
            empty.textContent = "Your cart is empty.";
            container.appendChild(empty);
            return;
        }

        const table = document.createElement("table");
        table.className = "cart-table";

        const head = document.createElement("thead");
        const headRow = document.createElement("tr");
        ["Item", "Price", "Quantity", "Subtotal",
            ""].forEach(function (label)
        {
            const th = document.createElement("th");
            th.textContent = label;
            headRow.appendChild(th);
        });
        head.appendChild(headRow);
        table.appendChild(head);

        const body = document.createElement("tbody");
        cart.items.forEach(function (item)
        {
            const tr = document.createElement("tr");

            const nameCell = document.createElement("td");
            nameCell.textContent = item.name;
            tr.appendChild(nameCell);

            const priceCell = document.createElement("td");
            priceCell.textContent =
                item.price.toFixed(2);
            tr.appendChild(priceCell);

            const qtyCell = document.createElement("td");
            const qtyInput = document.createElement("input");
            qtyInput.type = "number";
            qtyInput.min = "1";
            qtyInput.max = String(item.maxQty);
            qtyInput.value = String(item.quantity);
            qtyInput.setAttribute("data-cart-qty", "1");
            qtyInput.setAttribute("data-item-id",
                String(item.id));
            qtyInput.addEventListener("change", function ()
            {
                cart.updateQuantity(item.id, this.value);
                renderCartPage();
            });
            qtyCell.appendChild(qtyInput);
            tr.appendChild(qtyCell);

            const subCell = document.createElement("td");
            subCell.textContent =
                item.lineTotal().toFixed(2);
            tr.appendChild(subCell);

            const actionCell = document.createElement("td");
            const removeBtn = document.createElement("button");
            removeBtn.type = "button";
            removeBtn.className = "btn btn-outline btn-sm";
            removeBtn.textContent = "Remove";
            removeBtn.setAttribute("data-cart-remove", "1");
            removeBtn.setAttribute("data-item-id",
                String(item.id));
            removeBtn.addEventListener("click", function ()
            {
                cart.removeItem(item.id);
                renderCartPage();
            });
            actionCell.appendChild(removeBtn);
            tr.appendChild(actionCell);

            body.appendChild(tr);
        });
        table.appendChild(body);
        container.appendChild(table);

        const footer = document.createElement("p");
        footer.className = "cart-subtotal";
        footer.textContent = "Subtotal: "
            + cart.subtotal().toFixed(2);
        container.appendChild(footer);

        const clearBtn = document.createElement("button");
        clearBtn.type = "button";
        clearBtn.className = "btn btn-outline";
        clearBtn.textContent = "Clear cart";
        clearBtn.addEventListener("click", function ()
        {
            cart.clear();
            renderCartPage();
        });
        container.appendChild(clearBtn);
    }

    /* =============================================================
       Checkout Submission (CE-02)
       ============================================================= */

    /**
     * Bind the checkout form. The inline script
     * that previously handled this was blocked by
     * the Content-Security-Policy. This listener
     * lives in an external file, which the policy
     * allows.
     */
    function bindCheckoutForm()
    {
        const form = document.querySelector(
            "form[data-checkout-form]"
        );
        if (!form)
        {
            return;
        }
        form.addEventListener("submit", function (event)
        {
            event.preventDefault();
            const hidden = form.querySelector(
                'input[name="cart_json"]'
            );
            if (hidden)
            {
                hidden.value =
                    JSON.stringify(cart.toJSON());
            }
            form.submit();
        });
    }

    /**
     * Clear the cart after a successful order.
     * The server sets a marker in sessionStorage
     * or a query parameter; this reads it once.
     */
    function handleOrderSuccessMarker()
    {
        const params = new URLSearchParams(
            window.location.search
        );
        if (params.get("order_placed") === "1")
        {
            cart.clear();
        }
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
     * Auto-refresh order tracking pages, but only
     * while the order is still active. Completed
     * and cancelled orders do not reload (CE-19).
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
        const status = tracking.getAttribute(
            "data-order-status"
        );
        if (status === "completed"
            || status === "cancelled")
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
        handleOrderSuccessMarker();
        cart.updateBadge();
        renderCartPage();
        bindAddToCart();
        bindSidebarToggle();
        bindCheckoutForm();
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