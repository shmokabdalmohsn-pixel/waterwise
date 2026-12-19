document.addEventListener("DOMContentLoaded", () => {

    const buttons = document.querySelectorAll(".filter-btn");
    const cards = document.querySelectorAll(
        "#notificationsList .notification-card"
    );

    buttons.forEach(button => {

        button.addEventListener("click", () => {

            // تغيير لون الزر المحدد
            buttons.forEach(btn => {
                btn.classList.remove("active");
            });

            button.classList.add("active");

            const filter = button.dataset.filter;

            cards.forEach(card => {

                const isUnread = card.classList.contains("unread");

                if (filter === "all") {
                    card.hidden = false;
                }

                else if (filter === "unread") {
                    card.hidden = !isUnread;
                }

                else if (filter === "read") {
                    card.hidden = isUnread;
                }

            });

        });

    });

});
// تحديد الإشعار كمقروء عند الضغط عليه
document.addEventListener("DOMContentLoaded", () => {
    const cards = document.querySelectorAll(
        "#notificationsList .notification-card[data-id]"
    );

    const csrfToken = document.querySelector(
        'meta[name="notification-csrf"]'
    )?.content;

    async function markAsRead(card) {
        // إذا كان الإشعار مقروءًا، لا نرسل طلبًا جديدًا
        if (!card.classList.contains("unread")) return;

        const id = Number(card.dataset.id);

        if (!Number.isInteger(id) || id <= 0 || !csrfToken) return;

        try {
            const response = await fetch("mark_notification_read.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": csrfToken
                },
                body: JSON.stringify({ id })
            });

            if (!response.ok) {
                throw new Error("فشل تحديث الإشعار");
            }

            const data = await response.json();

            if (data.success) {
                card.classList.remove("unread");
                card.setAttribute("aria-label", "إشعار مقروء");

                // تحديث التصفية الحالية
                document.querySelector(
                    ".filter-btn.active"
                )?.click();

                // تحديث عداد الجرس مباشرة
                const countResponse = await fetch(
                    "unread_notifications.php",
                    { cache: "no-store" }
                );

                if (countResponse.ok) {
                    const countData = await countResponse.json();
                    const count = Number(countData.count) || 0;

                    document.querySelectorAll(
                        ".ww-notification-bell"
                    ).forEach(bell => {
                        let badge = bell.querySelector(
                            ".ww-notification-badge"
                        );

                        if (count > 0) {
                            if (!badge) {
                                badge = document.createElement("span");
                                badge.className = "ww-notification-badge";
                                bell.appendChild(badge);
                            }

                            badge.hidden = false;
                            badge.textContent =
                                count > 99 ? "99+" : count;
                        } else if (badge) {
                            badge.remove();
                        }
                    });
                }
            }

        } catch (error) {
            console.error(error);
            alert("تعذر تحديث الإشعار، حاولي مرة أخرى.");
        }
    }

    cards.forEach(card => {
        card.addEventListener("click", () => {
            markAsRead(card);
        });

        // دعم الضغط بلوحة المفاتيح
        card.addEventListener("keydown", event => {
            if (event.key === "Enter" || event.key === " ") {
                event.preventDefault();
                markAsRead(card);
            }
        });
    });
});