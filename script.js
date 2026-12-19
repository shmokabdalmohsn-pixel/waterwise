// =====================================
// WaterWise - حاسبة البصمة المائية
// =====================================

// التأكد من وجود نموذج الحاسبة في الصفحة
const waterCalculator = document.getElementById("waterCalculator");

if (waterCalculator) {

    waterCalculator.addEventListener("submit", function(event) {
        event.preventDefault();

        // قراءة القيم المدخلة
        const shower = Number(document.getElementById("shower").value);
        const tap = Number(document.getElementById("tap").value);
        const toilet = Number(document.getElementById("toilet").value);
        const laundry = Number(document.getElementById("laundry").value);
        const dishes = Number(document.getElementById("dishes").value);

        // التأكد من صحة البيانات
        const values = [shower, tap, toilet, laundry, dishes];

        if (values.some(value => !Number.isFinite(value) || value < 0)) {
            alert("الرجاء إدخال أرقام صحيحة وغير سالبة.");
            return;
        }

        // معدلات تقديرية لاستهلاك المياه
        const showerLiters = shower * 9;
        const tapLiters = tap * 6;
        const toiletLiters = toilet * 6;
        const laundryLiters = (laundry * 60) / 7;
        const dishesLiters = (dishes * 15) / 7;

        // إجمالي الاستهلاك اليومي باللتر
        const totalLiters =
            showerLiters +
            tapLiters +
            toiletLiters +
            laundryLiters +
            dishesLiters;

        // درجة ترشيد تجريبية من 100
        // 150 لترًا يوميًا: الدرجة 100
        // تنخفض الدرجة نقطة لكل 3 لترات إضافية
        const score = Math.max(
            0,
            Math.min(100, Math.round(100 - Math.max(0, totalLiters - 150) / 3))
        );

        // تحديد مستوى الترشيد
        let level = "";

        if (score >= 80) {
            level = "ممتاز 🌟";
        } else if (score >= 60) {
            level = "جيد 👍";
        } else {
            level = "يحتاج إلى تحسين 💧";
        }

        // عرض النتيجة
        const resultBox = document.getElementById("calculatorResult");

        resultBox.hidden = false;

        resultBox.textContent =
            `استهلاكك اليومي التقديري: ${totalLiters.toFixed(2)} لتر
درجة الترشيد: ${score} من 100
مستوى الترشيد: ${level}`;

        resultBox.style.whiteSpace = "pre-line";
        // حفظ نتيجة الحاسبة مؤقتًا لعرضها في صفحة النتائج
const waterResult = {
    totalLiters: totalLiters,
    score: score,
    level: level,
    showerLiters: showerLiters,
    tapLiters: tapLiters,
    toiletLiters: toiletLiters,
    laundryLiters: laundryLiters,
    dishesLiters: dishesLiters
};

sessionStorage.setItem(
    "waterwiseResult",
    JSON.stringify(waterResult)
);

        // إرسال بيانات الحاسبة إلى PHP لحفظها
        
        fetch("save_result.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                shower: shower,
                tap: tap,
                toilet: toilet,
                laundry: laundry,
                dishes: dishes
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.assign("results.html");
            } else {
                alert(data.message);
            }
        })
        .catch(error => {
            console.error(error);
            alert("حدث خطأ أثناء حفظ النتيجة.");
        });

    });
}
// =====================================
// WaterWise - عرض صفحة النتائج
// =====================================

// التأكد من وجود صفحة النتائج
const resultScore = document.getElementById("resultScore");

if (resultScore) {

    // قراءة النتائج المحفوظة من الحاسبة
    const savedResult = sessionStorage.getItem("waterwiseResult");

    if (savedResult) {

        const result = JSON.parse(savedResult);

        // عرض درجة الترشيد
        document.getElementById("resultScore").textContent =
            result.score;

        // عرض مستوى الترشيد
        document.getElementById("resultLevel").textContent =
            result.level;

        // عرض إجمالي استهلاك المياه
        document.getElementById("resultLiters").textContent =
            result.totalLiters.toFixed(2);
// إظهار تنبيه عند ارتفاع استهلاك المياه
const waterUsageAlert = document.getElementById("waterUsageAlert");

if (waterUsageAlert) {
    waterUsageAlert.hidden = Number(result.totalLiters) <= 200;
}
        // عرض حالة الترشيد
        document.getElementById("resultStatus").textContent =
            result.level;

        // عرض تفاصيل استهلاك المياه
        document.getElementById("showerResult").textContent =
            result.showerLiters.toFixed(2) + " لتر";

        document.getElementById("tapResult").textContent =
            result.tapLiters.toFixed(2) + " لتر";

        document.getElementById("toiletResult").textContent =
            result.toiletLiters.toFixed(2) + " لتر";

        document.getElementById("laundryResult").textContent =
            result.laundryLiters.toFixed(2) + " لتر";

        document.getElementById("dishesResult").textContent =
            result.dishesLiters.toFixed(2) + " لتر";
    }
}

// =====================================
// WaterWise - النصائح المخصصة
// =====================================

// التأكد من وجود صفحة النصائح
const personalizedTips = document.getElementById("personalizedTips");

if (personalizedTips) {

    // قراءة نتائج الحاسبة المحفوظة
    const savedResult = sessionStorage.getItem("waterwiseResult");

    if (savedResult) {

        const result = JSON.parse(savedResult);

        // عرض درجة الترشيد
        document.getElementById("tipsScore").textContent = result.score;

        // عرض مستوى الترشيد
        document.getElementById("tipsLevel").textContent = result.level;

        // تجميع النصائح المناسبة
        const tips = [];

        if (result.showerLiters > 50) {
            tips.push({
                title: "🚿 قلّل مدة الاستحمام",
                description: "حاول تقليل مدة الاستحمام واستخدام رأس دش موفّر للمياه."
            });
        }

        if (result.tapLiters > 30) {
            tips.push({
                title: "🚰 انتبه لاستهلاك الصنبور",
                description: "أغلق الصنبور أثناء تنظيف الأسنان أو عند عدم استخدام المياه."
            });
        }

        if (result.toiletLiters > 40) {
            tips.push({
                title: "🚽 استخدم السيفون بكفاءة",
                description: "تأكد من عدم وجود تسريبات، وفكّر في استخدام سيفون موفّر للمياه."
            });
        }

        if (result.laundryLiters > 30) {
            tips.push({
                title: "🧺 قلّل استهلاك غسالة الملابس",
                description: "شغّل الغسالة بحمولة مناسبة، واستخدم البرامج الموفّرة للمياه."
            });
        }

        if (result.dishesLiters > 10) {
            tips.push({
                title: "🍽️ وفّر المياه عند غسل الصحون",
                description: "شغّل غسالة الصحون عند امتلائها واستخدم البرنامج الاقتصادي."
            });
        }

        // إذا كان الاستهلاك منخفضًا
        if (tips.length === 0) {
            tips.push({
                title: "🌟 استمر في الترشيد",
                description: "استهلاكك في الأنشطة المقاسة منخفض نسبيًا. استمر في المحافظة على المياه!"
            });
        }

        // إزالة النص التجريبي
        personalizedTips.innerHTML = "";

        // عرض النصائح داخل بطاقات
        tips.forEach(function(tip) {

            const card = document.createElement("article");
            card.className = "tip-card";

            const title = document.createElement("h3");
            title.textContent = tip.title;

            const description = document.createElement("p");
            description.textContent = tip.description;

            card.appendChild(title);
            card.appendChild(description);

            personalizedTips.appendChild(card);
        });
    }
}

// =====================================
// WaterWise - الرسم البياني للاستهلاك
// =====================================

// التأكد من وجود الرسم البياني في الصفحة
const waterChart = document.getElementById("waterChart");

if (waterChart) {

    // استرجاع نتائج الحاسبة المحفوظة
    const savedChartResult = sessionStorage.getItem("waterwiseResult");

    if (savedChartResult) {

        const result = JSON.parse(savedChartResult);

        // الأنشطة وكميات المياه المستهلكة
        const activities = [
            { name: "الاستحمام", liters: result.showerLiters },
            { name: "الصنبور", liters: result.tapLiters },
            { name: "السيفون", liters: result.toiletLiters },
            { name: "غسالة الملابس", liters: result.laundryLiters },
            { name: "غسالة الصحون", liters: result.dishesLiters }
        ];

        // أعلى قيمة لتحديد ارتفاع الأعمدة
        const maxLiters = Math.max(
            1,
            ...activities.map(activity => activity.liters)
        );

        // إنشاء الأعمدة
        activities.forEach(function(activity) {

            const item = document.createElement("div");
            item.className = "chart-item";

            // قيمة الاستهلاك
            const value = document.createElement("span");
            value.className = "chart-value";
            value.textContent = activity.liters.toFixed(2) + " لتر";

            // العمود
            const bar = document.createElement("div");
            bar.className = "chart-bar";

            const height = (activity.liters / maxLiters) * 180;
            bar.style.height = height + "px";

            // اسم النشاط
            const label = document.createElement("span");
            label.className = "chart-label";
            label.textContent = activity.name;

            // إضافة العناصر للرسم
            item.appendChild(value);
            item.appendChild(bar);
            item.appendChild(label);

            waterChart.appendChild(item);
        });

    } else {
        waterChart.textContent =
            "استخدمي حاسبة البصمة المائية أولًا لعرض الرسم البياني.";
    }
}