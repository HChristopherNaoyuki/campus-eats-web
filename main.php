<?php
/*
FILE NAME: main.php
DATE MODIFIED: 2026-12-24

PURPOSE: Main application execution and
orchestration entry point for Campus Eats.
Coordinates presentation with business logic,
routes requests, and invokes functions defined
in logic.php. Keeps execution flow organised.
ISSUES: None
*/

require_once __DIR__ . "/logic.php";

setSecurityHeaders();
startSecureSession();

$page = isset($_GET["page"])
    ? preg_replace("/[^a-z0-9_]/", "", $_GET["page"])
    : "home";

$action = isset($_POST["action"])
    ? preg_replace("/[^a-z0-9_]/", "", $_POST["action"])
    : "";

/* =================================================================
   POST Actions
   ================================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST")
{
    $token = isset($_POST["csrf_token"])
        ? $_POST["csrf_token"]
        : "";

    if (!validateCsrfToken($token))
    {
        $_SESSION["flash_error"] =
            "Security validation failed. "
            . "Please refresh and try again.";
        header("Location: " . ROOT_URL
            . "/main.php?page=" . $page);
        exit();
    }

    if ($action === "login")
    {
        $id = isset($_POST["identifier"])
            ? trim($_POST["identifier"])
            : "";
        $pw = isset($_POST["password"])
            ? $_POST["password"]
            : "";
        $user = attemptLogin($id, $pw);
        if ($user)
        {
            $role = $user["account_type"];
            if ($role === "admin")
            {
                header("Location: " . ROOT_URL
                    . "/main.php?page=admin_dash");
            }
            elseif ($role === "vendor")
            {
                header("Location: " . ROOT_URL
                    . "/main.php?page=vendor_dash");
            }
            else
            {
                header("Location: " . ROOT_URL
                    . "/main.php?page=student_dash");
            }
            exit();
        }
        $_SESSION["flash_error"] =
            "Invalid credentials or account not active.";
        header("Location: " . ROOT_URL
            . "/main.php?page=login");
        exit();
    }

    if ($action === "register")
    {
        $result = registerUser($_POST);
        if ($result["success"])
        {
            $_SESSION["flash_success"] =
                $result["message"];
            header("Location: " . ROOT_URL
                . "/main.php?page=login");
        }
        else
        {
            $_SESSION["flash_error"] =
                $result["message"];
            header("Location: " . ROOT_URL
                . "/main.php?page=register");
        }
        exit();
    }

    if ($action === "logout")
    {
        destroySession();
        header("Location: " . ROOT_URL . "/index.php");
        exit();
    }

    if ($action === "place_order")
    {
        requireStudentOrStandard();
        $cartJson = isset($_POST["cart_json"])
            ? $_POST["cart_json"]
            : "[]";
        $cartItems = json_decode($cartJson, true);
        if (!is_array($cartItems))
        {
            $cartItems = array();
        }
        $meta = array(
            "pickup_time" => isset($_POST["pickup_time"])
                ? trim($_POST["pickup_time"])
                : "",
            "special_requests" =>
                isset($_POST["special_requests"])
                ? trim($_POST["special_requests"])
                : "",
            "payment_method" =>
                isset($_POST["payment_method"])
                ? trim($_POST["payment_method"])
                : "cash"
        );
        $result = placeOrder(
            getCurrentUserId(),
            $cartItems,
            $meta
        );
        if ($result["success"])
        {
            $_SESSION["flash_success"] =
                $result["message"]
                . " Order #" . $result["order_number"];
            header("Location: " . ROOT_URL
                . "/main.php?page=order_track"
                . "&order_id=" . $result["order_id"]);
        }
        else
        {
            $_SESSION["flash_error"] =
                $result["message"];
            header("Location: " . ROOT_URL
                . "/main.php?page=cart");
        }
        exit();
    }

    if ($action === "submit_feedback")
    {
        requireLogin();
        $result = submitFeedback(
            getCurrentUserId(),
            isset($_POST["entry_type"])
                ? $_POST["entry_type"]
                : "compliment",
            isset($_POST["subject"])
                ? $_POST["subject"]
                : "",
            isset($_POST["message"])
                ? $_POST["message"]
                : ""
        );
        if ($result["success"])
        {
            $_SESSION["flash_success"] =
                $result["message"];
        }
        else
        {
            $_SESSION["flash_error"] =
                $result["message"];
        }
        header("Location: " . ROOT_URL
            . "/main.php?page=feedback");
        exit();
    }

    if ($action === "update_order_status")
    {
        requireLogin();
        $role = getCurrentUserRole();
        if ($role !== "vendor" && $role !== "admin")
        {
            header("Location: " . ROOT_URL
                . "/index.php");
            exit();
        }
        $oid = isset($_POST["order_id"])
            ? (int)$_POST["order_id"]
            : 0;
        $st = isset($_POST["new_status"])
            ? $_POST["new_status"]
            : "";
        if (updateOrderStatus(
            $oid, $st, getCurrentUserId()
        ))
        {
            $_SESSION["flash_success"] =
                "Order status updated.";
        }
        else
        {
            $_SESSION["flash_error"] =
                "Could not update status.";
        }
        $dest = $role === "admin"
            ? "admin_orders"
            : "vendor_orders";
        header("Location: " . ROOT_URL
            . "/main.php?page=" . $dest);
        exit();
    }
}

/* =================================================================
   GET Routing and View Selection
   ================================================================= */

$flashError = isset($_SESSION["flash_error"])
    ? $_SESSION["flash_error"]
    : "";
$flashSuccess = isset($_SESSION["flash_success"])
    ? $_SESSION["flash_success"]
    : "";
unset($_SESSION["flash_error"],
      $_SESSION["flash_success"]);

$csrfToken = getCsrfToken();
$viewData = array(
    "csrf" => $csrfToken,
    "flash_error" => $flashError,
    "flash_success" => $flashSuccess,
    "user" => getCurrentUser(),
    "page" => $page
);

switch ($page)
{
    case "login":
        if (isLoggedIn())
        {
            header("Location: " . ROOT_URL
                . "/index.php");
            exit();
        }
        $viewData["title"] = "Sign In";
        break;

    case "register":
        if (isLoggedIn())
        {
            header("Location: " . ROOT_URL
                . "/index.php");
            exit();
        }
        $viewData["title"] = "Create Account";
        $count = dbFetchOne(
            "SELECT COUNT(*) AS cnt FROM users"
        );
        $viewData["is_first"] = $count
            && (int)$count["cnt"] === 0;
        break;

    case "student_dash":
        requireStudentOrStandard();
        $viewData["title"] = "Student Dashboard";
        $viewData["vendors"] = getApprovedVendors();
        break;

    case "menu":
        requireStudentOrStandard();
        $vid = isset($_GET["vendor_id"])
            ? (int)$_GET["vendor_id"]
            : 0;
        $viewData["title"] = "Menu";
        $viewData["vendor_id"] = $vid;
        $viewData["menu"] = getVendorMenu($vid);
        $vendors = getApprovedVendors();
        $viewData["vendor"] = null;
        foreach ($vendors as $v)
        {
            if ((int)$v["vendor_id"] === $vid)
            {
                $viewData["vendor"] = $v;
                break;
            }
        }
        break;

    case "cart":
        requireStudentOrStandard();
        $viewData["title"] = "Cart";
        break;

    case "checkout":
        requireStudentOrStandard();
        $viewData["title"] = "Checkout";
        break;

    case "orders":
        requireStudentOrStandard();
        $filter = isset($_GET["filter"])
            ? $_GET["filter"]
            : "all";
        $viewData["title"] = "My Orders";
        $viewData["filter"] = $filter;
        $viewData["orders"] = getUserOrders(
            getCurrentUserId(), $filter
        );
        break;

    case "order_track":
        requireStudentOrStandard();
        $oid = isset($_GET["order_id"])
            ? (int)$_GET["order_id"]
            : 0;
        $order = getUserOrder(
            $oid, getCurrentUserId()
        );
        if (!$order)
        {
            header("Location: " . ROOT_URL
                . "/main.php?page=orders");
            exit();
        }
        $viewData["title"] = "Track Order";
        $viewData["order"] = $order;
        $viewData["items"] = getOrderItems($oid);
        break;

    case "feedback":
        requireLogin();
        $viewData["title"] = "Submit Feedback";
        break;

    case "vendor_dash":
        requireVendor();
        $viewData["title"] = "Vendor Dashboard";
        break;

    case "vendor_orders":
        requireVendor();
        $viewData["title"] = "Vendor Orders";
        $vendor = dbFetchOne(
            "SELECT vendor_id FROM vendors
             WHERE vendor_user_id = :uid LIMIT 1",
            array("uid" => getCurrentUserId())
        );
        $viewData["orders"] = array();
        if ($vendor)
        {
            $viewData["orders"] = dbFetchAll(
                "SELECT o.order_id, o.order_number,
                        o.order_status, o.total_amount,
                        o.order_placed_at, u.full_name
                 FROM orders o
                 JOIN users u ON o.user_id = u.user_id
                 WHERE o.vendor_id = :vid
                 ORDER BY o.order_placed_at DESC
                 LIMIT 50",
                array("vid" => $vendor["vendor_id"])
            );
        }
        break;

    case "admin_dash":
        requireAdmin();
        $viewData["title"] = "Admin Dashboard";
        $viewData["stats"] = array(
            "users" => dbFetchOne(
                "SELECT COUNT(*) AS c FROM users"
            ),
            "orders" => dbFetchOne(
                "SELECT COUNT(*) AS c FROM orders"
            ),
            "vendors" => dbFetchOne(
                "SELECT COUNT(*) AS c FROM vendors
                 WHERE is_approved = 1"
            )
        );
        break;

    case "admin_orders":
        requireAdmin();
        $viewData["title"] = "All Orders";
        $viewData["orders"] = dbFetchAll(
            "SELECT o.order_id, o.order_number,
                    o.order_status, o.total_amount,
                    o.order_placed_at, u.full_name,
                    v.vendor_name
             FROM orders o
             JOIN users u ON o.user_id = u.user_id
             JOIN vendors v ON o.vendor_id = v.vendor_id
             ORDER BY o.order_placed_at DESC
             LIMIT 100"
        );
        break;

    default:
        header("Location: " . ROOT_URL . "/index.php");
        exit();
}

/* =================================================================
   Render View
   ================================================================= */

function renderHeader($title, $csrf)
{
    echo '<!DOCTYPE html>' . "\n";
    echo '<html lang="en">' . "\n";
    echo '<head>' . "\n";
    echo '  <meta charset="UTF-8">' . "\n";
    echo '  <meta name="viewport" content='
       . '"width=device-width, initial-scale=1.0">'
       . "\n";
    echo '  <meta name="csrf-token" content="'
       . escapeOutput($csrf) . '">' . "\n";
    echo '  <title>' . escapeOutput($title)
       . ' · Campus Eats</title>' . "\n";
    echo '  <link rel="stylesheet" href='
       . '"https://cdnjs.cloudflare.com/ajax/libs/'
       . 'font-awesome/6.4.0/css/all.min.css">'
       . "\n";
    echo '  <link rel="stylesheet" href="'
       . ASSETS_URL . '/main.css">' . "\n";
    echo '</head>' . "\n";
    echo '<body>' . "\n";
}

function renderFooter()
{
    echo '  <script src="' . ASSETS_URL
       . '/error.js"></script>' . "\n";
    echo '  <script src="' . ASSETS_URL
       . '/main.js"></script>' . "\n";
    echo '</body>' . "\n";
    echo '</html>' . "\n";
}

function renderFlash($viewData)
{
    if ($viewData["flash_error"] !== "")
    {
        echo '<div class="alert alert-error">'
           . '<i class="fas fa-exclamation-circle"></i>'
           . '<div class="alert-content">'
           . '<div class="alert-title">Error</div>'
           . '<div class="alert-message">'
           . escapeOutput($viewData["flash_error"])
           . '</div></div></div>' . "\n";
    }
    if ($viewData["flash_success"] !== "")
    {
        echo '<div class="alert alert-success">'
           . '<i class="fas fa-check-circle"></i>'
           . '<div class="alert-content">'
           . '<div class="alert-title">Success</div>'
           . '<div class="alert-message">'
           . escapeOutput($viewData["flash_success"])
           . '</div></div></div>' . "\n";
    }
}

function renderSidebar($role)
{
    echo '<aside class="sidebar">' . "\n";
    echo '  <ul class="sidebar-nav">' . "\n";
    if ($role === "student" || $role === "standard")
    {
        echo '    <li><a href="' . ROOT_URL
           . '/main.php?page=student_dash">'
           . '<i class="fas fa-home"></i> Dashboard'
           . '</a></li>' . "\n";
        echo '    <li><a href="' . ROOT_URL
           . '/main.php?page=cart">'
           . '<i class="fas fa-shopping-cart"></i> Cart'
           . ' <span class="cart-badge" id="cartCount">'
           . '</span></a></li>' . "\n";
        echo '    <li><a href="' . ROOT_URL
           . '/main.php?page=orders">'
           . '<i class="fas fa-receipt"></i> My Orders'
           . '</a></li>' . "\n";
        echo '    <li><a href="' . ROOT_URL
           . '/main.php?page=feedback">'
           . '<i class="fas fa-comment"></i> Feedback'
           . '</a></li>' . "\n";
    }
    elseif ($role === "vendor")
    {
        echo '    <li><a href="' . ROOT_URL
           . '/main.php?page=vendor_dash">'
           . '<i class="fas fa-home"></i> Dashboard'
           . '</a></li>' . "\n";
        echo '    <li><a href="' . ROOT_URL
           . '/main.php?page=vendor_orders">'
           . '<i class="fas fa-clipboard-list"></i> Orders'
           . '</a></li>' . "\n";
    }
    elseif ($role === "admin")
    {
        echo '    <li><a href="' . ROOT_URL
           . '/main.php?page=admin_dash">'
           . '<i class="fas fa-home"></i> Dashboard'
           . '</a></li>' . "\n";
        echo '    <li><a href="' . ROOT_URL
           . '/main.php?page=admin_orders">'
           . '<i class="fas fa-list"></i> All Orders'
           . '</a></li>' . "\n";
    }
    echo '    <li><form method="post" action="'
       . ROOT_URL . '/main.php" style="display:inline;">'
       . '<input type="hidden" name="csrf_token" value="'
       . escapeOutput(getCsrfToken()) . '">'
       . '<input type="hidden" name="action" '
       . 'value="logout">'
       . '<button type="submit" class="btn btn-outline '
       . 'btn-sm" style="margin:0.5rem 1.25rem;">'
       . '<i class="fas fa-sign-out-alt"></i> Log out'
       . '</button></form></li>' . "\n";
    echo '  </ul>' . "\n";
    echo '</aside>' . "\n";
}

/* ---- Begin output ---- */

renderHeader(
    isset($viewData["title"])
        ? $viewData["title"]
        : "Campus Eats",
    $csrfToken
);

$role = getCurrentUserRole();
$authPages = array(
    "student_dash", "menu", "cart", "checkout",
    "orders", "order_track", "feedback",
    "vendor_dash", "vendor_orders",
    "admin_dash", "admin_orders"
);

if (in_array($page, $authPages, true))
{
    echo '<div class="app-layout">' . "\n";
    renderSidebar($role);
    echo '<main class="main-content">' . "\n";
    echo '<div class="container">' . "\n";
    renderFlash($viewData);
}

/* ---- Page-specific content ---- */

if ($page === "login")
{
    echo '<div class="container" style="max-width:420px;'
       . 'margin-top:3rem;">' . "\n";
    echo '<div class="card"><div class="card-body">'
       . "\n";
    echo '<h1>Sign In</h1>' . "\n";
    renderFlash($viewData);
    echo '<form method="post" action="'
       . ROOT_URL . '/main.php?page=login">' . "\n";
    echo '<input type="hidden" name="csrf_token" '
       . 'value="' . escapeOutput($csrfToken) . '">'
       . "\n";
    echo '<input type="hidden" name="action" '
       . 'value="login">' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label" for="identifier">'
       . 'Email, Username or User ID</label>'
       . '<input type="text" id="identifier" '
       . 'name="identifier" class="form-control" '
       . 'required autofocus></div>' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label" for="password">'
       . 'Password</label>'
       . '<input type="password" id="password" '
       . 'name="password" class="form-control" '
       . 'required></div>' . "\n";
    echo '<button type="submit" class="btn btn-primary '
       . 'btn-block btn-lg">Sign In</button>' . "\n";
    echo '</form>' . "\n";
    echo '<p style="margin-top:1rem;text-align:center;">'
       . '<a href="' . ROOT_URL
       . '/main.php?page=register">Create account</a>'
       . ' · <a href="' . ROOT_URL
       . '/index.php">Home</a></p>' . "\n";
    echo '</div></div></div>' . "\n";
}
elseif ($page === "register")
{
    echo '<div class="container" style="max-width:480px;'
       . 'margin-top:3rem;">' . "\n";
    echo '<div class="card"><div class="card-body">'
       . "\n";
    echo '<h1>Create Account</h1>' . "\n";
    renderFlash($viewData);
    echo '<form method="post" action="'
       . ROOT_URL . '/main.php?page=register">' . "\n";
    echo '<input type="hidden" name="csrf_token" '
       . 'value="' . escapeOutput($csrfToken) . '">'
       . "\n";
    echo '<input type="hidden" name="action" '
       . 'value="register">' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label">Full Name</label>'
       . '<input type="text" name="full_name" '
       . 'class="form-control" required></div>' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label">Username</label>'
       . '<input type="text" name="username" '
       . 'class="form-control" required></div>' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label">Email</label>'
       . '<input type="email" name="email" '
       . 'class="form-control" required></div>' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label">Password</label>'
       . '<input type="password" name="password" '
       . 'class="form-control" required minlength="8">'
       . '</div>' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label">Role</label>'
       . '<select name="account_type" '
       . 'class="form-control">' . "\n";
    echo '<option value="student">Student</option>'
       . "\n";
    echo '<option value="standard">Standard</option>'
       . "\n";
    echo '<option value="vendor">Vendor</option>'
       . "\n";
    if (!empty($viewData["is_first"]))
    {
        echo '<option value="admin">Admin '
           . '(first account)</option>' . "\n";
    }
    echo '</select></div>' . "\n";
    echo '<button type="submit" class="btn btn-primary '
       . 'btn-block btn-lg">Register</button>' . "\n";
    echo '</form>' . "\n";
    echo '<p style="margin-top:1rem;text-align:center;">'
       . '<a href="' . ROOT_URL
       . '/main.php?page=login">Already have an account?'
       . '</a></p>' . "\n";
    echo '</div></div></div>' . "\n";
}
elseif ($page === "student_dash")
{
    echo '<div class="page-header">'
       . '<h1>Campus Vendors</h1>'
       . '<p>Browse and order from approved stalls</p>'
       . '</div>' . "\n";
    $vendors = $viewData["vendors"];
    if (empty($vendors))
    {
        echo '<div class="empty-state">'
           . '<i class="fas fa-store-slash"></i>'
           . '<h3>No vendors available</h3></div>'
           . "\n";
    }
    else
    {
        echo '<div class="vendor-grid">' . "\n";
        foreach ($vendors as $v)
        {
            echo '<article class="featured-vendor">'
               . "\n";
            echo '<div class="featured-vendor-header">'
               . '<h3>' . escapeOutput($v["vendor_name"])
               . '</h3></div>' . "\n";
            echo '<div class="featured-vendor-body">'
               . "\n";
            if (!empty($v["address"]))
            {
                echo '<p><i class="fas fa-map-marker-alt">'
                   . '</i> '
                   . escapeOutput($v["address"])
                   . '</p>' . "\n";
            }
            echo '<a class="btn btn-primary btn-sm" '
               . 'href="' . ROOT_URL
               . '/main.php?page=menu&vendor_id='
               . (int)$v["vendor_id"] . '">'
               . 'View Menu</a>' . "\n";
            echo '</div></article>' . "\n";
        }
        echo '</div>' . "\n";
    }
}
elseif ($page === "menu")
{
    $vendor = $viewData["vendor"];
    $menu = $viewData["menu"];
    if ($vendor)
    {
        echo '<div class="page-header">'
           . '<h1>' . escapeOutput($vendor["vendor_name"])
           . '</h1>'
           . '<a class="btn btn-outline btn-sm" href="'
           . ROOT_URL . '/main.php?page=student_dash">'
           . 'Back to Vendors</a></div>' . "\n";
    }
    if (empty($menu))
    {
        echo '<div class="empty-state">'
           . '<i class="fas fa-utensils"></i>'
           . '<h3>No menu items</h3></div>' . "\n";
    }
    else
    {
        echo '<div class="menu-grid">' . "\n";
        foreach ($menu as $item)
        {
            echo '<div class="menu-item-card">' . "\n";
            echo '<div class="menu-item-image">'
               . '<i class="fas fa-utensils"></i></div>'
               . "\n";
            echo '<div class="menu-item-details">'
               . "\n";
            echo '<h4 class="menu-item-name">'
               . escapeOutput($item["item_name"])
               . '</h4>' . "\n";
            echo '<p>' . escapeOutput(
                $item["description"]
                    ? $item["description"]
                    : "No description"
            ) . '</p>' . "\n";
            echo '<span class="menu-item-price">R '
               . number_format(
                   (float)$item["price"], 2
               ) . '</span>' . "\n";
            echo '<button class="btn btn-primary btn-sm '
               . 'add-to-cart-btn" '
               . 'data-item-id="'
               . (int)$item["item_id"] . '" '
               . 'data-item-name="'
               . escapeOutput($item["item_name"]) . '" '
               . 'data-item-price="'
               . (float)$item["price"] . '" '
               . 'data-vendor-id="'
               . (int)$viewData["vendor_id"] . '" '
               . 'data-vendor-name="'
               . escapeOutput(
                   $vendor
                       ? $vendor["vendor_name"]
                       : ""
               ) . '">'
               . '<i class="fas fa-cart-plus"></i> '
               . 'Add to Cart</button>' . "\n";
            echo '</div></div>' . "\n";
        }
        echo '</div>' . "\n";
    }
}
elseif ($page === "cart")
{
    echo '<div class="page-header">'
       . '<h1>Your Cart</h1></div>' . "\n";
    echo '<div id="cart-view" class="card">'
       . '<div class="card-body">' . "\n";
    echo '<p>Cart contents are managed on the client. '
       . 'Proceed to checkout when ready.</p>' . "\n";
    echo '<a class="btn btn-primary" href="'
       . ROOT_URL . '/main.php?page=checkout">'
       . 'Checkout</a>' . "\n";
    echo '</div></div>' . "\n";
}
elseif ($page === "checkout")
{
    echo '<div class="page-header">'
       . '<h1>Checkout</h1></div>' . "\n";
    echo '<div class="card"><div class="card-body">'
       . "\n";
    echo '<form method="post" action="'
       . ROOT_URL . '/main.php?page=checkout" '
       . 'id="checkout-form">' . "\n";
    echo '<input type="hidden" name="csrf_token" '
       . 'value="' . escapeOutput($csrfToken) . '">'
       . "\n";
    echo '<input type="hidden" name="action" '
       . 'value="place_order">' . "\n";
    echo '<input type="hidden" name="cart_json" '
       . 'id="cart_json" value="[]">' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label">Pickup Time</label>'
       . '<input type="text" name="pickup_time" '
       . 'class="form-control" '
       . 'placeholder="e.g. 12:30"></div>' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label">Special Requests'
       . '</label>'
       . '<textarea name="special_requests" '
       . 'class="form-control" rows="3"></textarea>'
       . '</div>' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label">Payment Method'
       . '</label>'
       . '<select name="payment_method" '
       . 'class="form-control">'
       . '<option value="cash">Cash on pickup</option>'
       . '<option value="card">Card</option>'
       . '</select></div>' . "\n";
    echo '<button type="submit" class="btn btn-primary '
       . 'btn-lg">Place Order</button>' . "\n";
    echo '</form>' . "\n";
    echo '<script>'
       . 'document.getElementById("checkout-form")'
       . '.addEventListener("submit", function(){'
       . 'var el=document.getElementById("cart_json");'
       . 'if(window.campusEatsCart){'
       . 'el.value=JSON.stringify('
       . 'window.campusEatsCart.toJSON());'
       . 'window.campusEatsCart.clear();}});'
       . '</script>' . "\n";
    echo '</div></div>' . "\n";
}
elseif ($page === "orders")
{
    echo '<div class="page-header">'
       . '<h1>My Orders</h1></div>' . "\n";
    $orders = $viewData["orders"];
    if (empty($orders))
    {
        echo '<div class="empty-state">'
           . '<i class="fas fa-receipt"></i>'
           . '<h3>No orders found</h3></div>' . "\n";
    }
    else
    {
        foreach ($orders as $o)
        {
            echo '<div class="order-card">' . "\n";
            echo '<div class="order-card-header">'
               . '<span class="order-number">#'
               . escapeOutput($o["order_number"])
               . '</span>'
               . '<span class="badge status-'
               . escapeOutput($o["order_status"]) . '">'
               . escapeOutput(ucfirst($o["order_status"]))
               . '</span></div>' . "\n";
            echo '<div class="order-card-body">'
               . '<p>' . escapeOutput($o["vendor_name"])
               . '</p>'
               . '<p>Total: R '
               . number_format(
                   (float)$o["total_amount"], 2
               ) . '</p>'
               . '<a class="btn btn-primary btn-sm" '
               . 'href="' . ROOT_URL
               . '/main.php?page=order_track&order_id='
               . (int)$o["order_id"] . '">'
               . 'Track</a></div></div>' . "\n";
        }
    }
}
elseif ($page === "order_track")
{
    $order = $viewData["order"];
    $items = $viewData["items"];
    $status = $order["order_status"];
    $pct = 0;
    if ($status === "accepted") { $pct = 25; }
    elseif ($status === "preparing") { $pct = 50; }
    elseif ($status === "ready") { $pct = 75; }
    elseif ($status === "completed") { $pct = 100; }

    echo '<div class="tracking-container">' . "\n";
    echo '<div class="tracking-header">'
       . '<h1>Track Order</h1>'
       . '<p>#' . escapeOutput($order["order_number"])
       . '</p></div>' . "\n";
    echo '<div style="padding:1.5rem;">' . "\n";
    echo '<p><strong>Vendor:</strong> '
       . escapeOutput($order["vendor_name"]) . '</p>'
       . "\n";
    echo '<p><strong>Status:</strong> '
       . escapeOutput(ucfirst($status)) . '</p>'
       . "\n";
    echo '<div class="progress-bar-container">'
       . '<div class="progress-fill" style="width:'
       . $pct . '%;"></div></div>' . "\n";
    echo '<h3>Items</h3><ul>' . "\n";
    foreach ($items as $it)
    {
        echo '<li>' . (int)$it["quantity"] . 'x '
           . escapeOutput($it["item_name"])
           . ' – R '
           . number_format((float)$it["subtotal"], 2)
           . '</li>' . "\n";
    }
    echo '</ul>' . "\n";
    echo '<p><strong>Total:</strong> R '
       . number_format(
           (float)$order["total_amount"], 2
       ) . '</p>' . "\n";
    echo '<a class="btn btn-outline" href="'
       . ROOT_URL . '/main.php?page=orders">'
       . 'Back to Orders</a>' . "\n";
    echo '</div></div>' . "\n";
}
elseif ($page === "feedback")
{
    echo '<div class="page-header">'
       . '<h1>Submit Feedback</h1></div>' . "\n";
    echo '<div class="card"><div class="card-body">'
       . "\n";
    echo '<form method="post" action="'
       . ROOT_URL . '/main.php?page=feedback">'
       . "\n";
    echo '<input type="hidden" name="csrf_token" '
       . 'value="' . escapeOutput($csrfToken) . '">'
       . "\n";
    echo '<input type="hidden" name="action" '
       . 'value="submit_feedback">' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label">Type</label>'
       . '<select name="entry_type" class="form-control">'
       . '<option value="compliment">Compliment</option>'
       . '<option value="complaint">Complaint</option>'
       . '</select></div>' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label">Subject</label>'
       . '<input type="text" name="subject" '
       . 'class="form-control" required maxlength="200">'
       . '</div>' . "\n";
    echo '<div class="form-group">'
       . '<label class="form-label">Message</label>'
       . '<textarea name="message" class="form-control" '
       . 'required maxlength="2000" rows="5">'
       . '</textarea></div>' . "\n";
    echo '<button type="submit" class="btn btn-primary">'
       . 'Submit</button>' . "\n";
    echo '</form></div></div>' . "\n";
}
elseif ($page === "vendor_dash")
{
    echo '<div class="page-header">'
       . '<h1>Vendor Dashboard</h1>'
       . '<p>Manage orders and menu</p></div>' . "\n";
    echo '<a class="btn btn-primary" href="'
       . ROOT_URL . '/main.php?page=vendor_orders">'
       . 'View Orders</a>' . "\n";
}
elseif ($page === "vendor_orders")
{
    echo '<div class="page-header">'
       . '<h1>Incoming Orders</h1></div>' . "\n";
    $orders = $viewData["orders"];
    if (empty($orders))
    {
        echo '<div class="empty-state">'
           . '<h3>No orders yet</h3></div>' . "\n";
    }
    else
    {
        foreach ($orders as $o)
        {
            echo '<div class="order-card">' . "\n";
            echo '<div class="order-card-header">'
               . '<span>#'
               . escapeOutput($o["order_number"])
               . '</span>'
               . '<span class="badge status-'
               . escapeOutput($o["order_status"]) . '">'
               . escapeOutput(ucfirst($o["order_status"]))
               . '</span></div>' . "\n";
            echo '<div class="order-card-body">'
               . '<p>Customer: '
               . escapeOutput($o["full_name"])
               . '</p>'
               . '<p>Total: R '
               . number_format(
                   (float)$o["total_amount"], 2
               ) . '</p>' . "\n";
            echo '<form method="post" action="'
               . ROOT_URL
               . '/main.php?page=vendor_orders" '
               . 'style="display:inline;">' . "\n";
            echo '<input type="hidden" name="csrf_token" '
               . 'value="'
               . escapeOutput($csrfToken) . '">'
               . "\n";
            echo '<input type="hidden" name="action" '
               . 'value="update_order_status">' . "\n";
            echo '<input type="hidden" name="order_id" '
               . 'value="' . (int)$o["order_id"] . '">'
               . "\n";
            echo '<select name="new_status" '
               . 'class="form-control" '
               . 'style="width:auto;display:inline;">'
               . "\n";
            $statuses = array(
                "accepted", "preparing", "ready",
                "completed", "cancelled"
            );
            foreach ($statuses as $s)
            {
                echo '<option value="' . $s . '"'
                   . ($o["order_status"] === $s
                       ? ' selected' : '')
                   . '>' . ucfirst($s) . '</option>'
                   . "\n";
            }
            echo '</select> ' . "\n";
            echo '<button type="submit" '
               . 'class="btn btn-primary btn-sm">'
               . 'Update</button></form>' . "\n";
            echo '</div></div>' . "\n";
        }
    }
}
elseif ($page === "admin_dash")
{
    echo '<div class="page-header">'
       . '<h1>Admin Dashboard</h1></div>' . "\n";
    $stats = $viewData["stats"];
    echo '<div class="stats-grid">' . "\n";
    echo '<div class="stat-item">'
       . '<div class="stat-number">'
       . (int)($stats["users"]["c"] ?? 0)
       . '</div><div class="stat-label">Users</div>'
       . '</div>' . "\n";
    echo '<div class="stat-item">'
       . '<div class="stat-number">'
       . (int)($stats["orders"]["c"] ?? 0)
       . '</div><div class="stat-label">Orders</div>'
       . '</div>' . "\n";
    echo '<div class="stat-item">'
       . '<div class="stat-number">'
       . (int)($stats["vendors"]["c"] ?? 0)
       . '</div><div class="stat-label">Vendors</div>'
       . '</div>' . "\n";
    echo '</div>' . "\n";
    echo '<p style="margin-top:2rem;">'
       . '<a class="btn btn-primary" href="'
       . ROOT_URL . '/main.php?page=admin_orders">'
       . 'View All Orders</a></p>' . "\n";
}
elseif ($page === "admin_orders")
{
    echo '<div class="page-header">'
       . '<h1>All Orders</h1></div>' . "\n";
    $orders = $viewData["orders"];
    if (empty($orders))
    {
        echo '<div class="empty-state">'
           . '<h3>No orders</h3></div>' . "\n";
    }
    else
    {
        foreach ($orders as $o)
        {
            echo '<div class="order-card">' . "\n";
            echo '<div class="order-card-header">'
               . '<span>#'
               . escapeOutput($o["order_number"])
               . '</span>'
               . '<span class="badge status-'
               . escapeOutput($o["order_status"]) . '">'
               . escapeOutput(ucfirst($o["order_status"]))
               . '</span></div>' . "\n";
            echo '<div class="order-card-body">'
               . '<p>' . escapeOutput($o["full_name"])
               . ' @ ' . escapeOutput($o["vendor_name"])
               . '</p>'
               . '<p>R '
               . number_format(
                   (float)$o["total_amount"], 2
               ) . '</p></div></div>' . "\n";
        }
    }
}

/* ---- Close layout ---- */

if (in_array($page, $authPages, true))
{
    echo '</div></main></div>' . "\n";
    echo '<button class="sidebar-toggle" '
       . 'id="menuToggleBtn" aria-label="Toggle Menu">'
       . '<i class="fas fa-bars"></i></button>' . "\n";
}

renderFooter();
