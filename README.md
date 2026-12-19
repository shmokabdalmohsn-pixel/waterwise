# 💧 WaterWise: Web-Based Water Conservation System

**كل قطرة تحدث فرقًا · Every drop makes a difference**

WaterWise is an Arabic (RTL) web platform that helps residents of the **Qassim region, Saudi Arabia** understand and reduce their water consumption. Users calculate their water footprint, receive a **conservation score out of 100**, get personalized saving tips and notifications, and compete through a **leaderboard between Qassim cities**.

> Graduation project: Diploma in Web Development, Applied College, Qassim University (Fall 2026). Built by a team of 5 students.

---

## ✨ Features

| Feature | Description |
|---|---|
| 🧮 Water footprint calculator | Calculates daily consumption and gives a conservation score out of 100 |
| 👤 User accounts | Registration and login with hashed passwords and secure sessions |
| 📊 Dashboard & history | Tracks saved results and consumption over time |
| 💡 Saving tips | Personalized water-saving recommendations |
| 🔔 Notifications | In-app notifications with read/unread status and filtering |
| 🏆 Challenges & achievements | Encourages saving habits through challenges |
| 🏙️ City competition | Leaderboard comparing cities across the Qassim region |

## 🛠️ Tech Stack

- **Front end:** HTML, CSS, JavaScript (Arabic RTL interface)
- **Back end:** PHP (PDO)
- **Database:** MySQL / MariaDB (9 tables)
- **Environment:** XAMPP, VS Code

## 🔒 Security Practices

- Passwords stored with `password_hash()` and checked with `password_verify()`
- Prepared statements (PDO) to prevent SQL injection
- `session_regenerate_id()` on login to prevent session fixation
- CSRF tokens on notification and challenge API requests
- Database errors logged, not shown to visitors

## ✅ Testing

The system passed **all 5 functional test cases** covering registration, login, the calculator, saving results and notifications.

## 🚀 Run Locally

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy this folder into `htdocs/`.
3. Create a MySQL database named `waterwise_db` in phpMyAdmin and set up the tables.
4. Update the connection details in `db.php` if needed.
5. Open `http://localhost/waterwise/` in your browser.

## 📁 Project Documents

- [Academic poster](docs/WaterWise_Poster.pdf)
- [Final presentation (17 slides)](docs/WaterWise_Presentation.pptx)

## 🔮 Future Improvements

- More accurate consumption calculations
- Expanding coverage to all regions of Saudi Arabia

---

👩‍💻 **Shumukh Alrashidi**: [GitHub profile](https://github.com/shmokabdalmohsn-pixel)
