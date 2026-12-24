# 🎓 StudyOrbit – Student Study Management System

**StudyOrbit** is a web-based Student Study Management System designed to help students organize their academic activities, manage courses, track study progress, and improve their learning productivity.

## 📌 Project Overview

Managing multiple courses, topics, and study schedules can be challenging for students. StudyOrbit provides a centralized platform where students can organize their academic tasks and monitor their learning progress efficiently.

## ✨ Features

- **Student Dashboard** – View an overview of academic activities.
- **Course Management** – Add and manage courses.
- **Topic Management** – Organize course topics and track completion.
- **Study Schedule** – Generate and manage daily study schedules.
- **Progress Tracker** – Monitor study progress.
- **Weak Topics** – Identify topics that need more attention.
- **Reports** – Review weekly study performance.
- **User Authentication** – Separate student and admin access.

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Backend development |
| MySQL | Database management |
| HTML5 | Webpage structure |
| CSS3 | Styling and layout |
| JavaScript | Frontend interactivity |
| XAMPP | Local development environment |

## 📂 Project Structure

```text
StudyOrbit/
│
├── admin/
├── assets/
├── auth/
├── config/
├── includes/
├── sql/
├── student/
├── index.php
├── .gitignore
└── README.md
```

**Note:** The actual database configuration file is excluded from the public repository for security.

## ⚙️ Installation & Setup

1. Install [XAMPP](https://www.apachefriends.org/).
2. Clone or download this repository.
3. Place the project folder inside the XAMPP `htdocs` directory.
4. Start Apache and MySQL from XAMPP.
5. Open phpMyAdmin:

   `http://localhost/phpmyadmin`

6. Create a MySQL database named `studyorbit`.
7. Import the SQL file from the `sql/` directory.
8. Configure your database connection in `config/db.php`.
9. Open the project in your browser:

   `http://localhost/StudyOrbit/`

## 🔐 Security

- Database credentials are not included in the public repository.
- Configure your own database connection before running the project.
- Do not upload private user information or passwords.

## 🚀 Future Improvements

- Email-based password recovery.
- Enhanced study analytics.
- Improved user interface and experience.
- Additional productivity features.

## 👨‍💻 Developer

**Developed as an academic software engineering project.**

---

⭐ If you find this project interesting, feel free to explore the repository!
