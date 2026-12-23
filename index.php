<?php
/*
FILE NAME: index.php
DATE MODIFIED: 2026-12-24

PURPOSE: Presentation and information display
for Campus Eats. Provides the primary public
interface, HTML structure, and content.
References external CSS and JavaScript.
Keeps presentation separate from business logic.
ISSUES: None
*/

require_once __DIR__ . "/logic.php";

setSecurityHeaders();
startSecureSession();

if (isLoggedIn())
{
    $role = getCurrentUserRole();
    if ($role === "admin")
    {
        header("Location: " . ROOT_URL
            . "/main.php?page=admin_dash");
        exit();
    }
    if ($role === "vendor")
    {
        header("Location: " . ROOT_URL
            . "/main.php?page=vendor_dash");
        exit();
    }
    header("Location: " . ROOT_URL
        . "/main.php?page=student_dash");
    exit();
}

$csrfToken = getCsrfToken();
$vendors = getApprovedVendors();
$totalVendors = count($vendors);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token"
          content="<?php echo escapeOutput($csrfToken); ?>">
    <title>Campus Eats · Skip the line.
        Pick up on campus.</title>
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet"
          href="<?php echo ASSETS_URL; ?>/main.css">
</head>
<body>
    <header class="public-header">
        <div class="container">
            <a href="<?php echo ROOT_URL; ?>/index.php"
               class="logo">Campus Eats</a>
            <nav>
                <ul class="nav-links">
                    <li>
                        <a href="#how-it-works">
                            How it works
                        </a>
                    </li>
                    <li>
                        <a href="#vendors">
                            Vendors
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo ROOT_URL;
                            ?>/main.php?page=login">
                            Sign In
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo ROOT_URL;
                            ?>/main.php?page=register"
                           class="btn btn-primary btn-sm">
                            Order now
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="main-content">
        <section id="home" class="hero"
                 aria-labelledby="hero-heading">
            <div class="container">
                <h1 id="hero-heading">
                    Skip the line.<br>
                    <span>Pick up on campus.</span>
                </h1>
                <p>
                    Campus Eats is the on-campus
                    pickup network. Order ahead from
                    your favourite campus vendor, then
                    grab it on the way to class. No
                    delivery fee, no waiting.
                </p>
                <div class="hero-buttons">
                    <a href="<?php echo ROOT_URL;
                        ?>/main.php?page=register"
                       class="btn btn-primary">
                        <i class="fas fa-user-plus"
                           aria-hidden="true"></i>
                        Order now
                    </a>
                    <a href="#vendors"
                       class="btn btn-outline">
                        <i class="fas fa-store"
                           aria-hidden="true"></i>
                        Browse vendors
                    </a>
                </div>
            </div>
        </section>

        <section class="stats-section"
                 aria-labelledby="stats-heading">
            <h2 id="stats-heading" class="sr-only">
                Campus Eats at a glance
            </h2>
            <div class="container">
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-number">
                            <?php
                                echo number_format(
                                    $totalVendors
                                );
                            ?>
                        </div>
                        <div class="stat-label">
                            Campus Vendors
                        </div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">
                            Live
                        </div>
                        <div class="stat-label">
                            Order Tracking
                        </div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">
                            ~8 min
                        </div>
                        <div class="stat-label">
                            Avg Pickup
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="how-it-works" class="how-it-works"
                 aria-labelledby="how-heading">
            <div class="container">
                <div class="section-title">
                    <h2 id="how-heading">
                        Pickup in three steps
                    </h2>
                    <p>
                        Designed around the campus
                        rhythm, between lectures,
                        before practice, after the
                        library.
                    </p>
                </div>
                <div class="steps">
                    <div class="step">
                        <div class="step-number"
                             aria-hidden="true">1</div>
                        <h3>Browse and order</h3>
                        <p>
                            Pick items from any campus
                            vendor and confirm your order.
                        </p>
                    </div>
                    <div class="step">
                        <div class="step-number"
                             aria-hidden="true">2</div>
                        <h3>Vendor prepares</h3>
                        <p>
                            Track status from Pending
                            to Preparing to Completed.
                        </p>
                    </div>
                    <div class="step">
                        <div class="step-number"
                             aria-hidden="true">3</div>
                        <h3>Pick it up</h3>
                        <p>
                            Walk to the vendor stall
                            and grab your bag.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section id="services" class="features"
                 aria-labelledby="features-heading">
            <div class="container">
                <div class="section-title">
                    <h2 id="features-heading">
                        Everything the system manages
                    </h2>
                    <p>
                        Four core modules, as defined
                        in the process specification.
                    </p>
                </div>
                <div class="features-grid">
                    <div class="feature-card">
                        <i class="fas fa-users"
                           aria-hidden="true"></i>
                        <h3>User management</h3>
                        <p>
                            Students, standard users,
                            vendors and administrators
                            each have a dedicated
                            workspace.
                        </p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-store"
                           aria-hidden="true"></i>
                        <h3>Vendor management</h3>
                        <p>
                            Onboard campus vendors with
                            location, menu control, and
                            approvals.
                        </p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-utensils"
                           aria-hidden="true"></i>
                        <h3>Menu management</h3>
                        <p>
                            Items, prices and
                            descriptions stay in sync
                            across clients.
                        </p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-clipboard-list"
                           aria-hidden="true"></i>
                        <h3>Order management</h3>
                        <p>
                            From placement through
                            preparation to pickup,
                            every status is tracked.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section id="vendors" class="vendors"
                 aria-labelledby="vendors-heading">
            <div class="container">
                <div class="section-title">
                    <h2 id="vendors-heading">
                        Featured vendors
                    </h2>
                    <p>
                        Order ahead from these campus
                        stalls.
                    </p>
                </div>

                <?php if (!empty($vendors)): ?>
                    <div class="vendor-grid">
                        <?php foreach ($vendors as $v): ?>
                            <article
                                class="featured-vendor">
                                <div
                                    class="featured-vendor-header">
                                    <h3>
                                        <?php
                                            echo
                                            escapeOutput(
                                                $v[
                                                "vendor_name"
                                                ]
                                            );
                                        ?>
                                    </h3>
                                </div>
                                <div
                                    class="featured-vendor-body">
                                    <?php
                                    if (!empty(
                                        $v["address"]
                                    )):
                                    ?>
                                        <p>
                                            <i class=
                                            "fas fa-map-marker-alt"
                                            aria-hidden=
                                            "true"></i>
                                            <?php
                                                echo
                                                escapeOutput(
                                                    $v[
                                                    "address"
                                                    ]
                                                );
                                            ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p class="vendors-cta"
                       style="text-align:center;
                       margin-top:2rem;">
                        <a href="<?php echo ROOT_URL;
                            ?>/main.php?page=register"
                           class="btn btn-primary">
                            <i class="fas fa-user-plus"
                               aria-hidden="true"></i>
                            Sign up or log in to place
                            an order
                        </a>
                    </p>
                <?php else: ?>
                    <div class="empty-state"
                         role="status">
                        <i class="fas fa-store-slash"
                           aria-hidden="true"></i>
                        <h3>No Vendors Available</h3>
                        <p>
                            No vendors are currently
                            available. Please check
                            back later.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="cta"
                 aria-labelledby="vendor-cta-heading">
            <div class="container">
                <h2 id="vendor-cta-heading">
                    Run a stall on campus?
                </h2>
                <p>
                    List your menu, take pickup orders,
                    and fulfil them with a simple
                    status workflow.
                </p>
                <a href="<?php echo ROOT_URL;
                    ?>/main.php?page=register"
                   class="btn btn-secondary">
                    <i class="fas fa-store"
                       aria-hidden="true"></i>
                    Become a vendor
                </a>
            </div>
        </section>
    </main>

    <footer class="public-footer">
        <div class="container">
            <p>
                &copy; <?php echo date("Y"); ?>
                Campus Eats. Pickup only. No delivery.
            </p>
        </div>
    </footer>

    <script src="<?php echo ASSETS_URL; ?>/error.js">
    </script>
    <script src="<?php echo ASSETS_URL; ?>/main.js">
    </script>
</body>
</html>