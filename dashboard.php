<?php
// WaterWise - لوحة التحكم

session_start();
require_once "db.php";

// التأكد من تسجيل الدخول
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

// جلب معلومات المستخدم ومدينته
$stmt = $pdo->prepare("
    SELECT users.full_name, cities.city_name
    FROM users
    LEFT JOIN cities ON users.city_id = cities.id
    WHERE users.id = ?
");

$stmt->execute([$user_id]);
$user = $stmt->fetch();

// التأكد من وجود الحساب
if (!$user) {
    header("Location: logout.php");
    exit;
}

// جلب آخر نتيجة للمستخدم
$stmt = $pdo->prepare("
    SELECT total_liters, score, created_at
    FROM water_results
    WHERE user_id = ?
    ORDER BY created_at DESC, id DESC
    LIMIT 1
");

$stmt->execute([$user_id]);
$result = $stmt->fetch();

// جلب عدد التحديات المكتملة
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM user_challenges
    WHERE user_id = ? AND status = 'completed'
");

$stmt->execute([$user_id]);
$completed_challenges = $stmt->fetchColumn();

// جلب عدد الإشعارات غير المقروءة
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ? AND is_read = 0
");

$stmt->execute([$user_id]);
$unread_notifications = $stmt->fetchColumn();


// آخر سبع عمليات حساب محفوظة للمستخدم لعرض رسم حقيقي
$stmt = $pdo->prepare("SELECT total_liters, created_at FROM water_results WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 7");
$stmt->execute([$user_id]);
$recent_usage = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));

// إجمالي عمليات الحساب المحفوظة
$stmt = $pdo->prepare("SELECT COUNT(*) FROM water_results WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_calculations = (int) $stmt->fetchColumn();

$score_value = $result ? max(0, min(100, (int) $result['score'])) : 0;
$score_tip = !$result ? 'احسبي بصمتك المائية عشان تظهر لك نصيحة مناسبة.'
    : ($score_value >= 80 ? 'ممتاز! واصلي المحافظة على عاداتك في ترشيد المياه.'
    : ($score_value >= 50 ? 'تقدرين تحسين نتيجتك بتقليل وقت الاستحمام وإغلاق الصنبور.'
    : 'ابدئي بخطوات بسيطة: قللي وقت الاستحمام وأصلحي أي تسريب.'));

// دالة لحماية النصوص عند عرضها
function safe($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>لوحة التحكم | WaterWise</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="waterwise-theme.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="waterwise_design3/design3.css">
<link rel="stylesheet" href="waterwise-unified.css">
  <link rel="stylesheet" href="waterwise-menu.css">
<link rel="stylesheet" href="dashboard-refresh.css">
</head>
<script src="notification-badge.js" defer></script>
<body class="ww-unified-page">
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
<div class="top-actions"><a aria-label="الإشعارات" href="notifications.php"><svg><use href="#i-bell"></use></svg></a><a aria-label="الملف الشخصي" href="profile.php"><svg><use href="#i-user"></use></svg></a><button aria-controls="sidebar" aria-expanded="false" aria-label="فتح القائمة" class="menu-toggle" id="menu-toggle">☰</button></div>
</header>
<aside class="sidebar" id="sidebar" aria-label="القائمة الجانبية">
    <div class="side-brand"><span class="brand-mark"><svg><use href="#i-drop"/></svg><svg class="brand-leaf"><use href="#i-leaf"/></svg></span><strong>WaterWise</strong></div>
    <nav class="side-nav" aria-label="صفحات WaterWise">
      <a href="calculator.html"><svg aria-hidden="true"><use href="#i-drop"/></svg>الاستهلاك</a>
      <a href="dashboard.php" class="active" aria-current="page"><svg aria-hidden="true"><use href="#i-chart"/></svg>التقارير</a>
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
<div class="hero-copy"><span class="eyebrow"><svg><use href="#i-leaf"></use></svg> WATERWISE • كل قطرة تُحدث فرقًا</span><h1 id="ww-page-title">لوحة التحكم</h1><p>تابعي إنجازاتك واستهلاكك من مكان واحد</p></div>
<div class="wave-layers" aria-hidden="true"><div class="wave wave-back"></div><div class="wave wave-mid"></div><div class="wave wave-front"></div></div></section>

        
        


        <section class="dash-refresh" aria-label="ملخص استهلاك المياه">
          <div class="dash-intro">
            <div class="dash-greeting">
              <span class="dash-eyebrow">لوحتك الشخصية • WATERWISE</span>
              <h2>مرحبًا، <?= safe($user['full_name'] ?? 'بك') ?></h2>
              <p class="dash-city">مدينتك: <strong><?= safe($user['city_name'] ?? 'غير محددة') ?></strong></p>
              <p>تابعي استهلاكك للمياه، وراقبي تقدمك خطوة بخطوة.</p>
              <a class="dash-action" href="calculator.html">احسبي بصمتك المائية <span aria-hidden="true">←</span></a>
            </div>
            <div class="dash-score-area">
              <div class="dash-ring" role="img" aria-label="درجة الترشيد <?= $result ? $score_value . ' من 100' : 'غير متوفرة' ?>" style="--dash-score:<?= $score_value ?>">
                <div class="dash-ring-inner"><strong><?= $result ? $score_value . '%' : '—' ?></strong><span>درجة الترشيد</span></div>
              </div>
              <span class="dash-score-note"><?= $result ? ($score_value >= 80 ? 'أداء ممتاز' : ($score_value >= 50 ? 'في تقدم' : 'لنبدأ التحسين')) : 'ابدئي بالحساب' ?></span>
            </div>
          </div>

          <div class="dash-metrics">
            <article class="dash-metric"><span class="dash-metric-icon" aria-hidden="true"><svg><use href="#i-drop"/></svg></span><span>درجة الترشيد</span><strong><?= $result ? $score_value : '—' ?></strong><small>من 100</small></article>
            <article class="dash-metric"><span class="dash-metric-icon" aria-hidden="true"><svg><use href="#i-chart"/></svg></span><span>آخر استهلاك يومي</span><strong><?= $result ? number_format((float)$result['total_liters'],2) : '—' ?></strong><small>لتر</small></article>
            <article class="dash-metric"><span class="dash-metric-icon" aria-hidden="true"><svg><use href="#i-calendar"/></svg></span><span>التحديات المكتملة</span><strong><?= (int)$completed_challenges ?></strong><small>تحديات</small></article>
            <article class="dash-metric"><span class="dash-metric-icon" aria-hidden="true"><svg><use href="#i-grid"/></svg></span><span>مرات حساب البصمة</span><strong><?= $total_calculations ?></strong><small>عملية محفوظة</small></article>
          </div>

          <div class="dash-bottom">
            <section class="dash-chart-card" aria-label="مخطط استهلاك المياه">
              <div class="dash-card-title"><span class="dash-kicker">تتبع استهلاكك</span><h3>آخر <?= count($recent_usage) ?> عمليات حساب</h3></div>
              <?php if (count($recent_usage)): ?>
              <?php $max_usage = max(1, ...array_map(static fn($r) => (float)$r['total_liters'], $recent_usage)); ?>
              <div class="dash-chart" role="img" aria-label="مخطط أعمدة لآخر عمليات حساب استهلاك المياه">
                <?php foreach ($recent_usage as $row): ?>
                <?php $liters = (float)$row['total_liters']; $height = max(5, ($liters / $max_usage) * 100); ?>
                <div class="dash-bar-item" title="<?= safe(number_format($liters,2)) ?> لتر - <?= safe($row['created_at']) ?>">
                  <span class="dash-bar-value"><?= safe(number_format($liters,1)) ?></span>
                  <span class="dash-bar-track"><span class="dash-bar" style="height:<?= round($height,2) ?>%"></span></span>
                  <span class="dash-bar-label"><?= safe(date('d/m', strtotime($row['created_at']))) ?></span>
                </div>
                <?php endforeach; ?>
              </div><p class="dash-footnote">الأعمدة تمثل عمليات الحساب المحفوظة، وليس بالضرورة أيامًا متتالية.</p>
              <?php else: ?>
              <div class="dash-empty">ما فيه بيانات استهلاك محفوظة بعد. <a href="calculator.html">ابدئي بالحاسبة</a></div>
              <?php endif; ?>
            </section>
            <div class="dash-side-widgets">
              <section class="dash-tip-card"><span class="dash-kicker">نصيحة مخصصة</span><h3>خطوة بسيطة تفرق</h3><p><?= safe($score_tip) ?></p><a href="tips.html">المزيد من نصائح الترشيد ←</a></section>
              <section class="dash-badge-card"><span class="dash-kicker">إنجازاتك</span><h3>تقدم يستحق الفخر</h3>
                <div class="dash-badges">
                  <div class="dash-badge <?= $total_calculations > 0 ? 'earned' : '' ?>"><span aria-hidden="true">◉</span><strong>أول بصمة</strong><small><?= $total_calculations > 0 ? 'مكتمل' : 'لم يكتمل' ?></small></div>
                  <div class="dash-badge <?= $score_value >= 80 && $result ? 'earned' : '' ?>"><span aria-hidden="true">✦</span><strong>ترشيد مميز</strong><small><?= $score_value >= 80 && $result ? 'مكتمل' : 'لم يكتمل' ?></small></div>
                  <div class="dash-badge <?= $completed_challenges > 0 ? 'earned' : '' ?>"><span aria-hidden="true">◇</span><strong>تحدٍ مكتمل</strong><small><?= $completed_challenges > 0 ? 'مكتمل' : 'لم يكتمل' ?></small></div>
                </div>
              </section>
            </div>
          </div>
          <nav class="dash-footer-links" aria-label="روابط سريعة">
            <a href="history.php">سجل الاستهلاك</a><a href="challenges.html">التحديات</a><a href="cities.php">منافسة المدن</a><a href="notifications.php">الإشعارات <?= (int)$unread_notifications ?></a>
          </nav>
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
</body>
</html>