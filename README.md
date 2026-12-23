# 🎓 Student Achievement Tracker v2
### Full-Stack PHP + MySQL Web Application

---

## 📁 Complete File Structure

```
student_achievement_tracker/
│
├── config.php              ← DB connection + all helper functions
├── index.php               ← Login page (bcrypt password auth)
├── navbar.php              ← Shared navbar + global CSS styles
├── logout.php              ← Session destroy
│
├── dashboard_admin.php     ← Admin: stats + user management
├── admin_users.php         ← Admin: full CRUD for all users
│
├── dashboard_student.php   ← Student: view achievements + suggestions
├── add_achievement.php     ← Student: add/edit achievement + file upload
│
├── dashboard_faculty.php   ← Faculty: overview + pending queue
├── verify.php              ← Faculty/Admin: approve/reject with remarks
│
├── dashboard_recruiter.php ← Recruiter: filtered talent pool
│
├── profile.php             ← All roles: student profile view
├── cv.php                  ← All roles: print-ready verified CV
├── leaderboard.php         ← All roles: animated score leaderboard
│
├── database.sql            ← Full schema + dummy data
└── uploads/                ← Auto-created folder for proof files
```

---

## ⚙️ XAMPP Setup — Step by Step

### STEP 1 — Install XAMPP
Download: https://www.apachefriends.org/  
Install and launch the XAMPP Control Panel.

### STEP 2 — Start Services
In XAMPP Control Panel:
- Click **Start** next to **Apache** → should turn green
- Click **Start** next to **MySQL** → should turn green

### STEP 3 — Copy Project to htdocs
Copy the entire project folder to:
```
Windows: C:\xampp\htdocs\student_achievement_tracker\
Mac:     /Applications/XAMPP/htdocs/student_achievement_tracker/
Linux:   /opt/lampp/htdocs/student_achievement_tracker/
```

### STEP 4 — Create the Database
1. Open browser → go to: `http://localhost/phpmyadmin`
2. Click **"New"** in the left panel
3. Enter database name: **`student_tracker_v2`**
4. Click **Create**
5. Click the **Import** tab at the top
6. Click **Choose File** → select `database.sql`
7. Click **Go** at the bottom
8. ✅ You should see green success messages

### STEP 5 — Configure DB Connection
Open `config.php` and check this line:
```php
$conn = mysqli_connect("localhost", "root", "", "student_tracker_v2", 3307);
```
- Port **3307** is used by some XAMPP installs — change to **3306** if needed
- To check your port: XAMPP → MySQL → Config → my.ini → look for `port=`
- If you have a MySQL password, add it in the 3rd argument `""`

### STEP 6 — Create uploads folder (if missing)
Create a folder named `uploads` inside the project:
```
C:\xampp\htdocs\student_achievement_tracker\uploads\
```
Make sure it's writable (right-click → Properties → Security on Windows)

### STEP 7 — Open the App
Go to: `http://localhost/student_achievement_tracker/`

---

## 🔑 Login Credentials

All passwords: **`Password@123`**

| Role      | Email                  | Name              |
|-----------|------------------------|-------------------|
| Admin     | admin@college.edu      | System Admin      |
| Faculty   | meena@college.edu      | Dr. Meena Iyer    |
| Faculty   | raj@college.edu        | Prof. Raj Nair    |
| Student   | arjun@student.edu      | Arjun Kumar       |
| Student   | priya@student.edu      | Priya Sharma      |
| Student   | rahul@student.edu      | Rahul Verma       |
| Student   | sneha@student.edu      | Sneha Patel       |
| Recruiter | hr@techcorp.com        | TechCorp HR       |

> Click any demo row on the login page to auto-fill credentials!

---

## 🎬 Demo Flow

1. **Login as Student** (`arjun@student.edu`) → Add a new achievement → Upload a certificate PDF
2. **Login as Faculty** (`meena@college.edu`) → Go to Verify → Approve with a remark
3. **Login as Recruiter** (`hr@techcorp.com`) → Filter by Internship → View student CV
4. **Login as Admin** (`admin@college.edu`) → Manage Users → Change roles → Reset passwords

---

## 🏅 Score System

| Type          | Points |
|---------------|--------|
| Internship    | 20 pts |
| Hackathon     | 15 pts |
| Research      | 12 pts |
| Project       | 10 pts |
| Certification |  5 pts |
| Other         |  3 pts |

---

## 🔐 Security Features

- **Password hashing** with PHP `password_hash()` (bcrypt)
- **Session-based authentication** with role checks on every page
- **Input sanitization** using `mysqli_real_escape_string()` + `htmlspecialchars()`
- **File upload validation** — type whitelist + 5MB size limit + unique filename
- **Route protection** — `requireRole()` redirects unauthorized access

---

## 🆕 v2 vs Previous Version

| Feature              | v1 | v2 |
|----------------------|----|----|
| Admin module         | ❌ | ✅ |
| Password hashing     | ❌ | ✅ (bcrypt) |
| File upload + validation | ❌ | ✅ |
| Inline user editing  | ❌ | ✅ |
| Password reset       | ❌ | ✅ |
| Research type        | ❌ | ✅ |
| Search in verify     | ❌ | ✅ |
| Role management      | ❌ | ✅ |

---

## 🔧 Troubleshooting

**"Connection failed"** → Check MySQL is running + port is correct in config.php  
**"Table not found"** → Re-import database.sql in phpMyAdmin  
**Login fails for all users** → The SQL dummy passwords are bcrypt hashes for `Password@123` — make sure import succeeded  
**File uploads fail** → Create `uploads/` folder and ensure write permissions  
**Blank page** → Add to top of config.php: `ini_set('display_errors',1); error_reporting(E_ALL);`