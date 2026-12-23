/*
FILE NAME: error.js
DATE MODIFIED: 2026-12-24

PURPOSE: Centralised client-side error handling
and toast notification system for Campus Eats.
Provides reusable success, error, warning, and
info notifications. Keeps notification logic
separate from main application JavaScript.
ISSUES: None
*/

(function (window)
{
    "use strict";

    /**
     * Toast container element. Created once on
     * first use and reused for all notifications.
     */
    let toastContainer = null;

    /**
     * Ensure the toast container exists in the
     * document body.
     *
     * @returns {HTMLElement} The container.
     */
    function ensureContainer()
    {
        if (toastContainer !== null)
        {
            return toastContainer;
        }

        toastContainer = document.createElement("div");
        toastContainer.id = "ce-toast-container";
        toastContainer.setAttribute("role", "status");
        toastContainer.setAttribute("aria-live", "polite");
        toastContainer.className = "ce-toast-container";
        document.body.appendChild(toastContainer);
        return toastContainer;
    }

    /**
     * Remove a toast element after its animation.
     *
     * @param {HTMLElement} toast The toast node.
     */
    function removeToast(toast)
    {
        if (!toast || !toast.parentNode)
        {
            return;
        }

        toast.classList.add("ce-toast-hide");
        setTimeout(function ()
        {
            if (toast.parentNode)
            {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }

    /**
     * Display a toast notification.
     *
     * @param {string} message The message text.
     * @param {string} type One of success, error,
     *        warning, info.
     * @param {number} duration Milliseconds to show.
     */
    function showToast(message, type, duration)
    {
        if (typeof message !== "string" || message === "")
        {
            return;
        }

        const validTypes = ["success", "error",
            "warning", "info"];
        const toastType = validTypes.indexOf(type) >= 0
            ? type
            : "info";
        const showMs = typeof duration === "number"
            && duration > 0
            ? duration
            : 4000;

        const container = ensureContainer();
        const toast = document.createElement("div");
        toast.className = "ce-toast ce-toast-" + toastType;
        toast.setAttribute("role", "alert");

        const iconMap =
        {
            success: "fa-check-circle",
            error: "fa-exclamation-circle",
            warning: "fa-exclamation-triangle",
            info: "fa-info-circle"
        };

        const icon = document.createElement("i");
        icon.className = "fas " + iconMap[toastType];
        icon.setAttribute("aria-hidden", "true");

        const text = document.createElement("span");
        text.className = "ce-toast-message";
        text.textContent = message;

        const closeBtn = document.createElement("button");
        closeBtn.type = "button";
        closeBtn.className = "ce-toast-close";
        closeBtn.setAttribute("aria-label", "Close");
        closeBtn.innerHTML = "&times;";
        closeBtn.addEventListener("click", function ()
        {
            removeToast(toast);
        });

        toast.appendChild(icon);
        toast.appendChild(text);
        toast.appendChild(closeBtn);
        container.appendChild(toast);

        // Force reflow then show.
        void toast.offsetWidth;
        toast.classList.add("ce-toast-show");

        setTimeout(function ()
        {
            removeToast(toast);
        }, showMs);
    }

    /**
     * Convenience wrappers.
     */
    function showSuccess(message, duration)
    {
        showToast(message, "success", duration);
    }

    function showError(message, duration)
    {
        showToast(message, "error", duration);
    }

    function showWarning(message, duration)
    {
        showToast(message, "warning", duration);
    }

    function showInfo(message, duration)
    {
        showToast(message, "info", duration);
    }

    /**
     * Report a client-side error to the console
     * and optionally surface a toast.
     *
     * @param {Error|string} err The error.
     * @param {boolean} showUser Whether to toast.
     */
    function reportError(err, showUser)
    {
        const msg = err instanceof Error
            ? err.message
            : String(err);

        if (typeof console !== "undefined"
            && console.error)
        {
            console.error("[Campus Eats]", msg, err);
        }

        if (showUser)
        {
            showError(msg);
        }
    }

    /**
     * Global unhandled error listener.
     */
    window.addEventListener("error", function (event)
    {
        reportError(event.error || event.message, false);
    });

    window.addEventListener("unhandledrejection",
        function (event)
        {
            reportError(event.reason, false);
        });

    // Public API
    window.CampusEatsError =
    {
        showToast: showToast,
        showSuccess: showSuccess,
        showError: showError,
        showWarning: showWarning,
        showInfo: showInfo,
        reportError: reportError
    };

})(window);