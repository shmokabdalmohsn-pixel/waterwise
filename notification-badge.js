document.addEventListener("DOMContentLoaded", () => {
    const bells = document.querySelectorAll(
        '.top-actions a[href="notifications.php"]'
    );

    if (!bells.length) return;

    bells.forEach(bell => {
        bell.classList.add("ww-notification-bell");
        bell.setAttribute("aria-label", "الإشعارات");
    });

    async function updateNotificationCount() {
        try {
            const response = await fetch("unread_notifications.php", {
                cache: "no-store"
            });

            if (!response.ok) return;

            const data = await response.json();
            const count = Math.max(0, Number(data.count) || 0);

            bells.forEach(bell => {
                let badge = bell.querySelector(".ww-notification-badge");

                if (count > 0) {
                    // إنشاء الدائرة عند وجود إشعارات جديدة
                    if (!badge) {
                        badge = document.createElement("span");
                        badge.className = "ww-notification-badge";
                        bell.appendChild(badge);
                    }

                    badge.hidden = false;
                    badge.textContent = count > 99 ? "99+" : String(count);

                } else {
                    // حذف الدائرة عند عدم وجود إشعارات
                    if (badge) {
                        badge.remove();
                    }
                }

                bell.setAttribute(
                    "aria-label",
                    `الإشعارات: ${count} غير مقروءة`
                );
            });

        } catch (error) {
            console.error("تعذر تحديث الإشعارات:", error);
        }
    }

    updateNotificationCount();

    // تحديث العدد كل 30 ثانية
    setInterval(updateNotificationCount, 30000);
});