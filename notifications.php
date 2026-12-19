<?php
session_start();
require_once "db.php";
// إنشاء رمز حماية لطلبات تحديث الإشعارات
if (empty($_SESSION["notification_csrf"])) {
    $_SESSION["notification_csrf"] = bin2hex(random_bytes(32));
}

// التأكد من تسجيل دخول المستخدم
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}
// تحديد إشعارات المستخدم كمقروءة عند فتح الصفحة

// جلب إشعارات المستخدم المسجل دخوله فقط
$stmt = $pdo->prepare("
    SELECT id, title, message, is_read, created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC, id DESC
");

$stmt->execute([$_SESSION["user_id"]]);
$notifications = $stmt->fetchAll();

// حماية النصوص عند عرضها
function safe($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>الإشعارات | WaterWise</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="waterwise-theme.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="waterwise_design3/design3.css">
<link rel="stylesheet" href="waterwise-unified.css">
  <link rel="stylesheet" href="waterwise-menu.css">
  <link rel="stylesheet" href="notifications-design.css">
  <meta name="notification-csrf"
      content="<?php echo htmlspecialchars($_SESSION['notification_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
</head>
<script src="notification-badge.js" defer></script>
<body class="ww-unified-page ww-notifications-redesign">
<svg aria-hidden="true" class="svg-sprite" xmlns="http://www.w3.org/2000/svg">
<symbol id="i-drop" viewbox="0 0 24 24"><path d="M12 2C9 7 5 11 5 15a7 7 0 0 0 14 0c0-4-4-8-7-13Z"></path><path d="M9 17a3 3 0 0 0 3 3"></path></symbol>
<symbol id="i-leaf" viewbox="0 0 24 24"><path d="M20 4C10 4 4 8 4 15a5 5 0 0 0 5 5c7 0 11-6 11-16Z"></path><path d="M4 20c4-6 8-9 14-12"></path></symbol>
<symbol id="i-home" viewbox="0 0 24 24"><path d="m3 11 9-8 9 8v9H3Z"></path><path d="M9 20v-7h6v7"></path></symbol>
<symbol id="i-chart" viewbox="0 0 24 24"><path d="M3 20h18M5 17v-6h3v6M11 17V5h3v12M17 17V9h3v8"></path></symbol>
<symbol id="i-calendar" viewbox="0 0 24 24"><rect height="16" rx="2" width="18" x="3" y="5"></rect><path d="M7 2v6M17 2v6M3 10h18m-13 5 3 3 5-5"></path></symbol>
<symbol id="i-grid" viewbox="0 0 24 24"><rect height="7" rx="1" width="7" x="3" y="3"></rect><rect height="7" rx="1" width="7" x="14" y="3"></rect><rect height="7" rx="1" width="7" x="3" y="14"></rect><rect height="7" rx="1" width="7" x="14" y="14"></rect></symbol>
<symbol id="i-bell" viewbox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 8-3 8-3 10h18c0-2-3-2-3-10ZM10 21h4"></path></symbol>
<symbol id="i-user" viewbox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></symbol>
<symbol id="i-settings" viewbox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="m10 2-.5 3-2 1-3-1-2 4 2.5 2v2L2.5 15l2 4 3-1 2 1 .5 3h4l.5-3 2-1 3 1 2-4-2.5-2v-2L21.5 9l-2-4-3 1-2-1L14 2Z"></path></symbol>
<symbol id="i-bulb" viewbox="0 0 24 24"><path d="M9 18h6M10 22h4M9 15c-2-1-4-3-4-6a7 7 0 0 1 14 0c0 3-2 5-4 6l-1 3h-4Z"></path></symbol>
<symbol id="i-arrow" viewbox="0 0 24 24"><path d="M20 12H4m7-7-7 7 7 7"></path></symbol>
</svg>
<header class="topbar">
<a aria-label="WaterWise الرئيسية" class="brand" href="index.html"><span class="brand-mark"><svg><use href="#i-drop"></use></svg><svg class="brand-leaf"><use href="#i-leaf"></use></svg></span><span>WaterWise</span></a>
<nav aria-label="القائمة العلوية" class="topnav">
      <a href="index.html">الرئيسية</a>
      <a href="index.html#services">الخدمات</a>
      <a href="tips.html">التوعية</a>
      <a href="about.html">من نحن</a>
    </nav>
<div class="top-actions"><a aria-label="الإشعارات" class="active" href="notifications.php"><svg><use href="#i-bell"></use></svg></a><a aria-label="الملف الشخصي" href="profile.php"><svg><use href="#i-user"></use></svg></a><button aria-controls="sidebar" aria-expanded="false" aria-label="فتح القائمة" class="menu-toggle" id="menu-toggle">☰</button></div>
</header>
<aside class="sidebar" id="sidebar" aria-label="القائمة الجانبية">
    <div class="side-brand"><span class="brand-mark"><svg><use href="#i-drop"/></svg><svg class="brand-leaf"><use href="#i-leaf"/></svg></span><strong>WaterWise</strong></div>
    <nav class="side-nav" aria-label="صفحات WaterWise">
      <a href="calculator.html"><svg aria-hidden="true"><use href="#i-drop"/></svg>الاستهلاك</a>
      <a href="dashboard.php"><svg aria-hidden="true"><use href="#i-chart"/></svg>التقارير</a>
      <a href="tips.html"><svg aria-hidden="true"><use href="#i-leaf"/></svg>التوعية</a>
      <a href="results.html"><svg aria-hidden="true"><use href="#i-chart"/></svg>النتائج</a>
      <a href="challenges.html"><svg aria-hidden="true"><use href="#i-calendar"/></svg>التحديات</a>
      <a href="cities.php">
    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none">
        <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linecap="round"
              stroke-linejoin="round"/>
        <circle cx="12" cy="10" r="2.5"
                stroke="currentColor"
                stroke-width="1.8"/>
    </svg>
    مدن القصيم
</a>
      <a href="profile.php" class="ww-settings-link"><svg aria-hidden="true"><use href="#i-settings"/></svg>الإعدادات</a>
    </nav>
  </aside>
<div class="mobile-overlay" id="mobile-overlay"></div>

    <!-- القائمة الجانبية -->
    

    <!-- المحتوى الرئيسي -->
    <main class="main-content">
<section class="hero ww-shared-hero" aria-labelledby="ww-page-title">
<div class="hero-decoration" aria-hidden="true"><svg class="decor-leaf"><use href="#i-leaf"></use></svg></div>
<div class="hero-copy"><span class="eyebrow"><svg><use href="#i-leaf"></use></svg> WATERWISE • كل قطرة تُحدث فرقًا</span><h1 id="ww-page-title">الإشعارات</h1><p>آخر التحديثات والتنبيهات</p></div>
<div class="wave-layers" aria-hidden="true"><div class="wave wave-back"></div><div class="wave wave-mid"></div><div class="wave wave-front"></div></div></section>

        
        


        <section class="notifications-section">

            <div class="notifications-header">
                <h2>إشعاراتك</h2>
                <p>
                   تابع آخر التحديثات المتعلقة
باستهلاك المياه والتحديات ونصائح الترشيد.
                </p>
            </div>
<!-- تصفية الإشعارات -->
<div class="notifications-filters">
    <button type="button" class="filter-btn active" data-filter="all">
        الكل
    </button>

    <button type="button" class="filter-btn" data-filter="unread">
        غير مقروءة
    </button>

    <button type="button" class="filter-btn" data-filter="read">
        مقروءة
    </button>
</div>
            <!-- قائمة الإشعارات -->
            <div class="notifications-list"
                 id="notificationsList">

                <?php if (empty($notifications)): ?>

    <article class="notification-card">
        <div class="notification-icon">🔔</div>
        <div class="notification-content">
            <h3>لا توجد إشعارات حاليًا</h3>
            <p>ستظهر هنا الإشعارات المسجلة لحسابك في WaterWise.</p>
        </div>
    </article>

<?php else: ?>

    <?php foreach ($notifications as $notification): ?>

        <article
    class="notification-card <?php echo (int)$notification["is_read"] === 0 ? "unread" : ""; ?>"
    data-id="<?php echo (int)$notification["id"]; ?>"
    tabindex="0"
    role="button"
    aria-label="تحديد الإشعار كمقروء"
>

            <?php
$title = $notification["title"];

if (strpos($title, "تحسّن") !== false) {
   $icon = '<svg width="30" height="30" viewBox="0 0 24 24" fill="none"
xmlns="http://www.w3.org/2000/svg">
<path d="M20 4C11 4 5 8 5 15a5 5 0 0 0 5 5c7 0 11-6 10-16Z"
stroke="#23876B" stroke-width="1.8" stroke-linecap="round"
stroke-linejoin="round"/>
<path d="M4 21c3-6 7-9 12-12"
stroke="#23876B" stroke-width="1.8" stroke-linecap="round"/>
</svg>';
    $iconClass = "improvement";
} elseif (strpos($title, "ارتفاع") !== false) {
    $icon = '<svg width="30" height="30" viewBox="0 0 24 24" fill="none"
xmlns="http://www.w3.org/2000/svg">
<path d="M10.3 3.9L2.5 17.5C1.7 18.9 2.7 20.5 4.3 20.5H19.7C21.3 20.5 22.3 18.9 21.5 17.5L13.7 3.9C12.9 2.5 11.1 2.5 10.3 3.9Z"
stroke="#D97757" stroke-width="1.8"
stroke-linecap="round" stroke-linejoin="round"/>
<path d="M12 9V14"
stroke="#D97757" stroke-width="1.8"
stroke-linecap="round"/>
<circle cx="12" cy="17.5" r="1" fill="#D97757"/>
</svg>';
    $iconClass = "warning";
} elseif (strpos($title, "حساب") !== false) {
    $icon = '<svg width="30" height="30" viewBox="0 0 24 24" fill="none"
xmlns="http://www.w3.org/2000/svg">
<path d="M12 2C12 2 5 10 5 15a7 7 0 0 0 14 0C19 10 12 2 12 2Z"
stroke="#1E5A6E" stroke-width="1.8"
stroke-linecap="round" stroke-linejoin="round"/>
<path d="M9 16a3 3 0 0 0 3 3"
stroke="#1E5A6E" stroke-width="1.8"
stroke-linecap="round"/>
</svg>';
    $iconClass = "calculation";
} else {
    $icon = "🔔";
    $iconClass = "general";
}
?>

<div class="notification-icon <?php echo $iconClass; ?>">
    <?php echo $icon; ?>
</div>

            <div class="notification-content">

                <h3><?php echo safe($notification["title"]); ?></h3>

                <p><?php echo safe($notification["message"]); ?></p>

                <span class="notification-date">
                    <?php echo safe($notification["created_at"]); ?>
                </span>

            </div>

        </article>

    <?php endforeach; ?>

<?php endif; ?>

            </div>

            <div class="notifications-actions">
                <a href="dashboard.php"
                   class="primary-btn">
                    العودة للوحة التحكم
                </a>
            </div>

        </section>

        <footer>
            <p>
                © 2026 WaterWise —
                مشروع ترشيد المياه في منطقة القصيم
            </p>
        </footer>

    </main>

    <script src="script.js"></script>

<script src="waterwise_design3/design3.js" defer></script>
<script src="notifications-filter.js" defer></script>
</body>
</html>