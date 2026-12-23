<?php
/*
FILE NAME: logic.php
DATE MODIFIED: 2026-12-24

PURPOSE: Overall PHP application logic for
Campus Eats. Contains business rules,
validation, database access helpers,
authentication, order processing, and
reusable functions. Keeps logic separate
from presentation.
ISSUES: None
*/

if (!defined("CAMPUS_EATS_LOADED"))
{
    define("CAMPUS_EATS_LOADED", true);
}

/* =================================================================
   Configuration Constants
   ================================================================= */

if (!defined("DB_HOST"))
{
    define("DB_HOST", "localhost");
    define("DB_NAME", "campus_eats");
    define("DB_USER", "root");
    define("DB_PASS", "");
    define("DB_CHARSET", "utf8mb4");
    define("ROOT_URL", "/campus-eats-refactored");
    define("BASE_URL", ROOT_URL);
    define("ASSETS_URL", ROOT_URL);
    define("SESSION_NAME", "CAMPUS_EATS_SESS");
    define("BCRYPT_COST", 12);
    define("LOGIN_MAX_ATTEMPTS", 5);
    define("LOGIN_LOCKOUT_MINUTES", 15);
    define("ORDER_STATUS_PENDING", "pending");
    define("ORDER_STATUS_ACCEPTED", "accepted");
    define("ORDER_STATUS_PREPARING", "preparing");
    define("ORDER_STATUS_READY", "ready");
    define("ORDER_STATUS_COMPLETED", "completed");
    define("ORDER_STATUS_CANCELLED", "cancelled");
    define("STUDENT_DISCOUNT_RATE", 0.025);
    define("TAX_RATE", 0.20);
    define("SERVICE_FEE_RATE_HIGH", 0.10);
    define("SERVICE_FEE_RATE_LOW", 0.065);
    define("SERVICE_FEE_THRESHOLD", 100.00);
}

/* =================================================================
   Database Access Layer
   ================================================================= */

/**
 * Singleton PDO connection.
 *
 * @return PDO|null
 */
function getPdoConnection()
{
    static $pdo = null;

    if ($pdo instanceof PDO)
    {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST
         . ";dbname=" . DB_NAME
         . ";charset=" . DB_CHARSET;

    try
    {
        $pdo = new PDO(
            $dsn,
            DB_USER,
            DB_PASS,
            array(
                PDO::ATTR_ERRMODE
                    => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE
                    => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES
                    => false,
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY
                    => true
            )
        );
    }
    catch (PDOException $e)
    {
        writeAppLog(
            "DB connection failed: " . $e->getMessage(),
            "DB_ERROR"
        );
        $pdo = null;
    }

    return $pdo;
}

/**
 * Execute a prepared query and return all rows.
 *
 * @param string $sql
 * @param array  $params
 * @return array
 */
function dbFetchAll($sql, $params = array())
{
    $pdo = getPdoConnection();
    if (!$pdo)
    {
        return array();
    }

    try
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $stmt->closeCursor();
        return $rows ? $rows : array();
    }
    catch (PDOException $e)
    {
        writeAppLog(
            "dbFetchAll error: " . $e->getMessage(),
            "DB_ERROR"
        );
        return array();
    }
}

/**
 * Execute a prepared query and return one row.
 *
 * @param string $sql
 * @param array  $params
 * @return array|null
 */
function dbFetchOne($sql, $params = array())
{
    $rows = dbFetchAll($sql, $params);
    return isset($rows[0]) ? $rows[0] : null;
}

/**
 * Execute an insert and return last insert id.
 *
 * @param string $sql
 * @param array  $params
 * @return int|false
 */
function dbInsert($sql, $params = array())
{
    $pdo = getPdoConnection();
    if (!$pdo)
    {
        return false;
    }

    try
    {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $id = (int)$pdo->lastInsertId();
        $stmt->closeCursor();
        return $id > 0 ? $id : false;
    }
    catch (PDOException $e)
    {
        writeAppLog(
            "dbInsert error: " . $e->getMessage(),
            "DB_ERROR"
        );
        return false;
    }
}

/**
 * Execute a non-select statement.
 *
 * @param string $sql
 * @param array  $params
 * @return bool
 */
function dbExecute($sql, $params = array())
{
    $pdo = getPdoConnection();
    if (!$pdo)
    {
        return false;
    }

    try
    {
        $stmt = $pdo->prepare($sql);
        $ok = $stmt->execute($params);
        $stmt->closeCursor();
        return $ok;
    }
    catch (PDOException $e)
    {
        writeAppLog(
            "dbExecute error: " . $e->getMessage(),
            "DB_ERROR"
        );
        return false;
    }
}

/* =================================================================
   Logging
   ================================================================= */

/**
 * Write a log entry to the Issues folder.
 *
 * @param string $message
 * @param string $category
 * @return void
 */
function writeAppLog($message, $category = "INFO")
{
    $dir = dirname(__DIR__) . "/Issues";
    if (!is_dir($dir))
    {
        @mkdir($dir, 0755, true);
    }
    $file = $dir . "/error_log.txt";
    $line = date("Y-m-d H:i:s")
          . " [" . $category . "] "
          . $message
          . PHP_EOL;
    @file_put_contents($file, $line, FILE_APPEND
        | LOCK_EX);
}

/* =================================================================
   Security Helpers
   ================================================================= */

/**
 * Escape output for HTML contexts.
 *
 * @param mixed $value
 * @return string
 */
function escapeOutput($value)
{
    if ($value === null)
    {
        return "";
    }
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

/**
 * Generate a cryptographically secure token.
 *
 * @param int $bytes
 * @return string
 */
function generateToken($bytes = 32)
{
    return bin2hex(random_bytes($bytes));
}

/**
 * Hash a password with bcrypt.
 *
 * @param string $plain
 * @return string
 */
function hashPassword($plain)
{
    return password_hash(
        $plain,
        PASSWORD_BCRYPT,
        array("cost" => BCRYPT_COST)
    );
}

/**
 * Verify a password against a hash.
 *
 * @param string $plain
 * @param string $hash
 * @return bool
 */
function verifyPassword($plain, $hash)
{
    return password_verify($plain, $hash);
}

/**
 * Set security response headers.
 *
 * @return void
 */
function setSecurityHeaders()
{
    header("X-Frame-Options: DENY");
    header("X-Content-Type-Options: nosniff");
    header(
        "Referrer-Policy: strict-origin-when-cross-origin"
    );
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' https://cdnjs.cloudflare.com; "
        . "style-src 'self' https://cdnjs.cloudflare.com "
        . "'unsafe-inline'; "
        . "font-src 'self' https://cdnjs.cloudflare.com; "
        . "img-src 'self' data: https:;"
    );
    if (!empty($_SERVER["HTTPS"])
        && $_SERVER["HTTPS"] !== "off")
    {
        header(
            "Strict-Transport-Security: "
            . "max-age=31536000; includeSubDomains"
        );
    }
}

/* =================================================================
   Session Management
   ================================================================= */

/**
 * Start a secure session.
 *
 * @return void
 */
function startSecureSession()
{
    if (session_status() === PHP_SESSION_ACTIVE)
    {
        return;
    }

    session_name(SESSION_NAME);
    session_set_cookie_params(
        array(
            "lifetime" => 0,
            "path" => "/",
            "secure" => !empty($_SERVER["HTTPS"])
                && $_SERVER["HTTPS"] !== "off",
            "httponly" => true,
            "samesite" => "Lax"
        )
    );
    session_start();

    if (empty($_SESSION["csrf_token"]))
    {
        $_SESSION["csrf_token"] = generateToken(32);
    }
}

/**
 * Retrieve the current CSRF token.
 *
 * @return string
 */
function getCsrfToken()
{
    startSecureSession();
    return isset($_SESSION["csrf_token"])
        ? $_SESSION["csrf_token"]
        : "";
}

/**
 * Validate a submitted CSRF token.
 *
 * @param string $token
 * @return bool
 */
function validateCsrfToken($token)
{
    startSecureSession();
    if (empty($_SESSION["csrf_token"])
        || empty($token))
    {
        return false;
    }
    return hash_equals($_SESSION["csrf_token"], $token);
}

/**
 * Destroy the current session completely.
 *
 * @return void
 */
function destroySession()
{
    if (session_status() !== PHP_SESSION_ACTIVE)
    {
        return;
    }
    $_SESSION = array();
    if (ini_get("session.use_cookies"))
    {
        $p = session_get_cookie_params();
        setcookie(
            session_name(),
            "",
            time() - 42000,
            $p["path"],
            $p["domain"],
            $p["secure"],
            $p["httponly"]
        );
    }
    session_destroy();
}

/* =================================================================
   Authentication
   ================================================================= */

/**
 * Check whether a user is logged in.
 *
 * @return bool
 */
function isLoggedIn()
{
    startSecureSession();
    return !empty($_SESSION["user_id"])
        && !empty($_SESSION["account_type"]);
}

/**
 * Return the current user id or null.
 *
 * @return int|null
 */
function getCurrentUserId()
{
    startSecureSession();
    return isset($_SESSION["user_id"])
        ? (int)$_SESSION["user_id"]
        : null;
}

/**
 * Return the current account type or empty string.
 *
 * @return string
 */
function getCurrentUserRole()
{
    startSecureSession();
    return isset($_SESSION["account_type"])
        ? $_SESSION["account_type"]
        : "";
}

/**
 * Return a basic current-user array.
 *
 * @return array
 */
function getCurrentUser()
{
    startSecureSession();
    return array(
        "user_id" => getCurrentUserId(),
        "full_name" => isset($_SESSION["full_name"])
            ? $_SESSION["full_name"]
            : "",
        "account_type" => getCurrentUserRole(),
        "email" => isset($_SESSION["email"])
            ? $_SESSION["email"]
            : ""
    );
}

/**
 * Require any authenticated user.
 *
 * @return void
 */
function requireLogin()
{
    if (!isLoggedIn())
    {
        header(
            "Location: " . ROOT_URL
            . "/main.php?page=login"
        );
        exit();
    }
}

/**
 * Require student or standard role.
 *
 * @return void
 */
function requireStudentOrStandard()
{
    requireLogin();
    $role = getCurrentUserRole();
    if ($role !== "student" && $role !== "standard")
    {
        header("Location: " . ROOT_URL . "/index.php");
        exit();
    }
}

/**
 * Require vendor role.
 *
 * @return void
 */
function requireVendor()
{
    requireLogin();
    if (getCurrentUserRole() !== "vendor")
    {
        header("Location: " . ROOT_URL . "/index.php");
        exit();
    }
}

/**
 * Require admin role.
 *
 * @return void
 */
function requireAdmin()
{
    requireLogin();
    if (getCurrentUserRole() !== "admin")
    {
        header("Location: " . ROOT_URL . "/index.php");
        exit();
    }
}

/**
 * Count recent failed login attempts.
 *
 * @param string $ip
 * @param string $username
 * @return int
 */
function getFailedLoginAttemptCount($ip, $username)
{
    $sql = "SELECT COUNT(*) AS cnt
            FROM login_attempts
            WHERE ip_address = :ip
              AND username = :user
              AND attempted_at > DATE_SUB(
                    NOW(), INTERVAL :mins MINUTE
                  )";
    $row = dbFetchOne($sql, array(
        "ip" => $ip,
        "user" => $username,
        "mins" => LOGIN_LOCKOUT_MINUTES
    ));
    return $row ? (int)$row["cnt"] : 0;
}

/**
 * Record a failed login attempt.
 *
 * @param string $ip
 * @param string $username
 * @return void
 */
function recordFailedLoginAttempt($ip, $username)
{
    dbInsert(
        "INSERT INTO login_attempts
            (ip_address, username, attempted_at)
         VALUES (:ip, :user, NOW())",
        array("ip" => $ip, "user" => $username)
    );
}

/**
 * Clear failed attempts after successful login.
 *
 * @param string $ip
 * @param string $username
 * @return void
 */
function clearFailedLoginAttempts($ip, $username)
{
    dbExecute(
        "DELETE FROM login_attempts
         WHERE ip_address = :ip
           AND username = :user",
        array("ip" => $ip, "user" => $username)
    );
}

/**
 * Attempt to authenticate a user.
 *
 * @param string $identifier Email, username, or unique_id
 * @param string $password
 * @return array|false User row on success, false otherwise
 */
function attemptLogin($identifier, $password)
{
    $ip = isset($_SERVER["REMOTE_ADDR"])
        ? $_SERVER["REMOTE_ADDR"]
        : "0.0.0.0";

    if (getFailedLoginAttemptCount($ip, $identifier)
        >= LOGIN_MAX_ATTEMPTS)
    {
        writeAppLog(
            "Login locked for " . $identifier,
            "AUTH"
        );
        return false;
    }

    $sql = "SELECT user_id, unique_id, full_name,
                   username, email, password_hash,
                   account_type, is_active, is_verified
            FROM users
            WHERE (email = :id OR username = :id
                   OR unique_id = :id)
            LIMIT 1";
    $user = dbFetchOne($sql, array("id" => $identifier));

    if (!$user
        || !verifyPassword($password, $user["password_hash"]))
    {
        recordFailedLoginAttempt($ip, $identifier);
        return false;
    }

    if ((int)$user["is_active"] !== 1
        || (int)$user["is_verified"] !== 1)
    {
        return false;
    }

    clearFailedLoginAttempts($ip, $identifier);

    startSecureSession();
    session_regenerate_id(true);
    $_SESSION["user_id"] = (int)$user["user_id"];
    $_SESSION["full_name"] = $user["full_name"];
    $_SESSION["email"] = $user["email"];
    $_SESSION["account_type"] = $user["account_type"];
    $_SESSION["unique_id"] = $user["unique_id"];
    $_SESSION["logged_in"] = true;

    writeAppLog(
        "Login success user_id=" . $user["user_id"],
        "AUTH"
    );
    return $user;
}

/**
 * Register a new user.
 *
 * @param array $data
 * @return array Result with success flag and message
 */
function registerUser($data)
{
    $fullName = trim(isset($data["full_name"])
        ? $data["full_name"] : "");
    $username = trim(isset($data["username"])
        ? $data["username"] : "");
    $email = trim(isset($data["email"])
        ? $data["email"] : "");
    $password = isset($data["password"])
        ? $data["password"] : "";
    $role = isset($data["account_type"])
        ? $data["account_type"] : "student";

    if ($fullName === "" || $username === ""
        || $email === "" || $password === "")
    {
        return array(
            "success" => false,
            "message" => "All fields are required."
        );
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
    {
        return array(
            "success" => false,
            "message" => "Invalid email address."
        );
    }

    if (strlen($password) < 8)
    {
        return array(
            "success" => false,
            "message" => "Password must be at least "
                . "8 characters."
        );
    }

    $allowedRoles = array("student", "standard", "vendor");
    $existingCount = dbFetchOne(
        "SELECT COUNT(*) AS cnt FROM users"
    );
    $isFirst = $existingCount
        && (int)$existingCount["cnt"] === 0;

    if ($isFirst)
    {
        $allowedRoles[] = "admin";
    }

    if (!in_array($role, $allowedRoles, true))
    {
        $role = "student";
    }

    $dup = dbFetchOne(
        "SELECT user_id FROM users
         WHERE email = :email OR username = :user
         LIMIT 1",
        array("email" => $email, "user" => $username)
    );
    if ($dup)
    {
        return array(
            "success" => false,
            "message" => "Email or username already "
                . "registered."
        );
    }

    $uniqueId = strtoupper(bin2hex(random_bytes(8)));
    $hash = hashPassword($password);
    $verified = $isFirst || $role === "student" ? 1 : 0;

    $userId = dbInsert(
        "INSERT INTO users
            (unique_id, full_name, username, email,
             password_hash, account_type, is_active,
             is_verified, created_at, updated_at)
         VALUES
            (:uid, :name, :user, :email, :hash,
             :role, 1, :verified, NOW(), NOW())",
        array(
            "uid" => $uniqueId,
            "name" => $fullName,
            "user" => $username,
            "email" => $email,
            "hash" => $hash,
            "role" => $role,
            "verified" => $verified
        )
    );

    if (!$userId)
    {
        return array(
            "success" => false,
            "message" => "Registration failed. "
                . "Please try again."
        );
    }

    if ($role === "vendor")
    {
        dbInsert(
            "INSERT INTO vendors
                (vendor_user_id, vendor_name,
                 is_open, is_approved, created_at)
             VALUES
                (:uid, :vname, 0, 0, NOW())",
            array(
                "uid" => $userId,
                "vname" => $fullName . " Stall"
            )
        );
    }

    writeAppLog(
        "Registered user_id=" . $userId
        . " role=" . $role,
        "AUTH"
    );

    return array(
        "success" => true,
        "message" => "Account created. Your User ID "
            . "is " . $uniqueId
            . ($verified
                ? ". You may log in now."
                : ". Awaiting administrator approval."),
        "unique_id" => $uniqueId
    );
}

/* =================================================================
   Order Calculations
   ================================================================= */

/**
 * Calculate order totals according to business rules.
 * Tax 20 percent, rounding up to nearest R5,
 * student discount 2.5 percent applied last.
 *
 * @param float  $subtotal
 * @param string $role
 * @return array
 */
function calculateOrderTotals($subtotal, $role)
{
    $subtotal = max(0.0, (float)$subtotal);
    $feeRate = $subtotal >= SERVICE_FEE_THRESHOLD
        ? SERVICE_FEE_RATE_LOW
        : SERVICE_FEE_RATE_HIGH;
    $serviceFee = round($subtotal * $feeRate, 2);
    $taxable = $subtotal + $serviceFee;
    $tax = round($taxable * TAX_RATE, 2);
    $beforeRound = $taxable + $tax;
    $rounded = ceil($beforeRound / 5) * 5;
    $rounding = round($rounded - $beforeRound, 2);
    $discount = 0.0;
    if ($role === "student")
    {
        $discount = round(
            $rounded * STUDENT_DISCOUNT_RATE, 2
        );
    }
    $total = round($rounded - $discount, 2);

    return array(
        "subtotal" => $subtotal,
        "service_fee" => $serviceFee,
        "tax" => $tax,
        "rounding_adjustment" => $rounding,
        "student_discount" => $discount,
        "total_amount" => $total
    );
}

/**
 * Generate a unique order number.
 *
 * @return string
 */
function generateOrderNumber()
{
    return "CE" . date("YmdHis")
         . strtoupper(bin2hex(random_bytes(2)));
}

/**
 * Generate a transaction id.
 *
 * @return string
 */
function generateTransactionId()
{
    return "TD" . date("YmdHis")
         . strtoupper(bin2hex(random_bytes(2)));
}

/**
 * Place an order from cart data.
 *
 * @param int   $userId
 * @param array $cartItems
 * @param array $meta pickup_time, special_requests,
 *              payment_method
 * @return array
 */
function placeOrder($userId, $cartItems, $meta)
{
    if (empty($cartItems) || !is_array($cartItems))
    {
        return array(
            "success" => false,
            "message" => "Cart is empty."
        );
    }

    $vendorId = (int)$cartItems[0]["vendorId"];
    $subtotal = 0.0;
    foreach ($cartItems as $item)
    {
        $subtotal += (float)$item["price"]
                   * (int)$item["quantity"];
    }

    $user = dbFetchOne(
        "SELECT account_type FROM users
         WHERE user_id = :id LIMIT 1",
        array("id" => $userId)
    );
    $role = $user ? $user["account_type"] : "standard";
    $totals = calculateOrderTotals($subtotal, $role);

    $orderNumber = generateOrderNumber();
    $txId = generateTransactionId();

    $orderId = dbInsert(
        "INSERT INTO orders
            (user_id, vendor_id, order_number,
             transaction_id, total_amount, subtotal,
             service_fee, student_discount, tax,
             rounding_adjustment, order_status,
             pickup_time, special_requests,
             order_placed_at, updated_at)
         VALUES
            (:uid, :vid, :onum, :txid, :total,
             :sub, :fee, :disc, :tax, :round,
             'pending', :pickup, :req, NOW(), NOW())",
        array(
            "uid" => $userId,
            "vid" => $vendorId,
            "onum" => $orderNumber,
            "txid" => $txId,
            "total" => $totals["total_amount"],
            "sub" => $totals["subtotal"],
            "fee" => $totals["service_fee"],
            "disc" => $totals["student_discount"],
            "tax" => $totals["tax"],
            "round" => $totals["rounding_adjustment"],
            "pickup" => isset($meta["pickup_time"])
                ? $meta["pickup_time"] : null,
            "req" => isset($meta["special_requests"])
                ? $meta["special_requests"] : null
        )
    );

    if (!$orderId)
    {
        return array(
            "success" => false,
            "message" => "Could not create order."
        );
    }

    foreach ($cartItems as $item)
    {
        $line = (float)$item["price"]
              * (int)$item["quantity"];
        dbInsert(
            "INSERT INTO order_items
                (order_id, item_id, quantity,
                 unit_price, subtotal)
             VALUES
                (:oid, :iid, :qty, :price, :sub)",
            array(
                "oid" => $orderId,
                "iid" => (int)$item["id"],
                "qty" => (int)$item["quantity"],
                "price" => (float)$item["price"],
                "sub" => $line
            )
        );
    }

    $payMethod = isset($meta["payment_method"])
        ? $meta["payment_method"]
        : "cash";
    $ref = "PAY" . $txId;

    dbInsert(
        "INSERT INTO payments
            (order_id, payment_method, payment_status,
             transaction_reference, amount, payment_date)
         VALUES
            (:oid, :method, 'completed', :ref,
             :amount, NOW())",
        array(
            "oid" => $orderId,
            "method" => $payMethod,
            "ref" => $ref,
            "amount" => $totals["total_amount"]
        )
    );

    writeAppLog(
        "Order placed order_id=" . $orderId
        . " number=" . $orderNumber,
        "ORDER"
    );

    return array(
        "success" => true,
        "message" => "Order placed successfully.",
        "order_id" => $orderId,
        "order_number" => $orderNumber
    );
}

/* =================================================================
   Data Retrieval Helpers
   ================================================================= */

/**
 * Fetch approved and open vendors.
 *
 * @return array
 */
function getApprovedVendors()
{
    return dbFetchAll(
        "SELECT v.vendor_id, v.vendor_name,
                v.description, v.address, v.is_open
         FROM vendors v
         JOIN users u ON u.user_id = v.vendor_user_id
         WHERE v.is_approved = 1
           AND u.is_active = 1
         ORDER BY v.vendor_name"
    );
}

/**
 * Fetch menu items for a vendor.
 *
 * @param int $vendorId
 * @return array
 */
function getVendorMenu($vendorId)
{
    return dbFetchAll(
        "SELECT item_id, item_name, description,
                price, quantity_available, category,
                is_available
         FROM menu_items
         WHERE vendor_id = :vid
           AND is_available = 1
           AND quantity_available > 0
         ORDER BY category, item_name",
        array("vid" => (int)$vendorId)
    );
}

/**
 * Fetch orders for a user.
 *
 * @param int    $userId
 * @param string $filter
 * @param int    $limit
 * @param int    $offset
 * @return array
 */
function getUserOrders($userId, $filter = "all",
    $limit = 10, $offset = 0)
{
    $statusCondition = "";
    if ($filter === "pending")
    {
        $statusCondition =
            "AND o.order_status IN "
            . "('pending','accepted','preparing','ready')";
    }
    elseif ($filter === "completed")
    {
        $statusCondition =
            "AND o.order_status = 'completed'";
    }
    elseif ($filter === "cancelled")
    {
        $statusCondition =
            "AND o.order_status = 'cancelled'";
    }

    $sql = "SELECT o.order_id, o.order_number,
                   o.order_status, o.total_amount,
                   o.pickup_time, o.order_placed_at,
                   o.special_requests, v.vendor_name,
                   v.vendor_id
            FROM orders o
            JOIN vendors v ON o.vendor_id = v.vendor_id
            WHERE o.user_id = :uid
            $statusCondition
            ORDER BY o.order_placed_at DESC
            LIMIT " . (int)$limit
          . " OFFSET " . (int)$offset;

    return dbFetchAll($sql, array("uid" => (int)$userId));
}

/**
 * Fetch a single order belonging to a user.
 *
 * @param int $orderId
 * @param int $userId
 * @return array|null
 */
function getUserOrder($orderId, $userId)
{
    return dbFetchOne(
        "SELECT o.*, v.vendor_name
         FROM orders o
         JOIN vendors v ON o.vendor_id = v.vendor_id
         WHERE o.order_id = :oid
           AND o.user_id = :uid
         LIMIT 1",
        array(
            "oid" => (int)$orderId,
            "uid" => (int)$userId
        )
    );
}

/**
 * Fetch items for an order.
 *
 * @param int $orderId
 * @return array
 */
function getOrderItems($orderId)
{
    return dbFetchAll(
        "SELECT oi.quantity, oi.unit_price,
                oi.subtotal, mi.item_name
         FROM order_items oi
         JOIN menu_items mi ON oi.item_id = mi.item_id
         WHERE oi.order_id = :oid",
        array("oid" => (int)$orderId)
    );
}

/**
 * Submit feedback.
 *
 * @param int    $userId
 * @param string $type
 * @param string $subject
 * @param string $message
 * @return array
 */
function submitFeedback($userId, $type, $subject,
    $message)
{
    if ($type !== "complaint" && $type !== "compliment")
    {
        return array(
            "success" => false,
            "message" => "Invalid feedback type."
        );
    }
    if (trim($subject) === "" || trim($message) === "")
    {
        return array(
            "success" => false,
            "message" => "Subject and message required."
        );
    }

    $id = dbInsert(
        "INSERT INTO complaints_compliments
            (user_id, entry_type, subject, message,
             is_resolved, created_at)
         VALUES
            (:uid, :type, :subj, :msg, 0, NOW())",
        array(
            "uid" => (int)$userId,
            "type" => $type,
            "subj" => substr(trim($subject), 0, 200),
            "msg" => substr(trim($message), 0, 2000)
        )
    );

    if (!$id)
    {
        return array(
            "success" => false,
            "message" => "Could not save feedback."
        );
    }

    return array(
        "success" => true,
        "message" => "Feedback submitted successfully."
    );
}

/**
 * Update order status (vendor or admin).
 *
 * @param int    $orderId
 * @param string $newStatus
 * @param int    $actorUserId
 * @return bool
 */
function updateOrderStatus($orderId, $newStatus,
    $actorUserId)
{
    $allowed = array(
        ORDER_STATUS_PENDING,
        ORDER_STATUS_ACCEPTED,
        ORDER_STATUS_PREPARING,
        ORDER_STATUS_READY,
        ORDER_STATUS_COMPLETED,
        ORDER_STATUS_CANCELLED
    );
    if (!in_array($newStatus, $allowed, true))
    {
        return false;
    }

    return dbExecute(
        "UPDATE orders
         SET order_status = :st, updated_at = NOW()
         WHERE order_id = :oid",
        array(
            "st" => $newStatus,
            "oid" => (int)$orderId
        )
    );
}

/* =================================================================
   End of logic.php
   ================================================================= */
