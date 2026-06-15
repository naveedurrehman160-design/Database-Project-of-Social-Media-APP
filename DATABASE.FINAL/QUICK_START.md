# 🚀 Quick Start - Database Setup

## Step-by-Step Guide (5 minutes)

### 1️⃣ Start XAMPP
- Open **XAMPP Control Panel**
- Click **Start** for **Apache**
- Click **Start** for **MySQL**
- Click **Admin** next to MySQL (opens phpMyAdmin)

### 2️⃣ Create Database
**In phpMyAdmin:**
1. Click **SQL** tab at the top
2. Open file: `C:\DB LAB PROJECT\database\schema.sql`
3. Copy ALL content (Ctrl+A, Ctrl+C)
4. Paste into SQL tab
5. Click **Go** button
6. ✅ Wait for "Query OK" message

### 3️⃣ Load Demo Data
**In phpMyAdmin:**
1. Click **SQL** tab again
2. Open file: `C:\DB LAB PROJECT\database\seed_data.sql`
3. Copy ALL content
4. Paste into SQL tab
5. Click **Go** button
6. ✅ Wait for success message

### 4️⃣ Verify Installation
**Option A: Browse in phpMyAdmin**
- Click `subconscious_social` in left sidebar
- See 11 tables
- Click on `users` table → Should show 10 users

**Option B: Run PHP Test (Recommended!)**
- Open browser
- Go to: `http://localhost/DB%20LAB%20PROJECT/database/test_connection.php`
- See all green checkmarks ✅

---

## 📊 What You'll See

### Database Structure
```
subconscious_social/
├── users (10 demo accounts)
├── posts (15 sample posts)
├── follows (30 relationships)
├── likes (~40 likes)
├── comments (10 comments)
├── shares
├── notifications (8 notifications)
├── hashtags (15 trending tags)
├── post_hashtags
├── messages
└── sessions
```

### Demo Accounts (All password: password123)
- sarah@gmail.com - Sarah Johnson
- mike@gmail.com - Mike Chen
- emma@gmail.com - Emma Rodriguez
- alex@gmail.com - Alex Kumar
- lisa@gmail.com - Lisa Martinez

---

## 🐞 Troubleshooting

### "Error importing file"
→ Make sure you copied the ENTIRE file content

### "Foreign key constraint fails"
→ Run schema.sql BEFORE seed_data.sql

### "Access denied"
→ XAMPP default: username=`root`, password=(empty)

### "Cannot connect"
→ Make sure MySQL is running in XAMPP

---

## ✅ Success Checklist

- [ ] XAMPP MySQL running
- [ ] schema.sql imported successfully
- [ ] seed_data.sql imported successfully
- [ ] Can see 11 tables in phpMyAdmin
- [ ] PHP test page shows all green checkmarks
- [ ] Demo login credentials work

---

## 🎯 After Setup

### Test the Database
Run this query in phpMyAdmin SQL tab:
```sql
USE subconscious_social;
SELECT * FROM user_stats LIMIT 5;
```

### View the Test Dashboard
Open in browser:
```
http://localhost/DB%20LAB%20PROJECT/database/test_connection.php
```

### Start Building Backend
1. Create `api/` folder
2. Use `config.php` for database connection
3. Build authentication endpoints
4. Create CRUD operations

---

**Total Time:** ~5 minutes  
**Difficulty:** ⭐ Easy  
**Next:** Build PHP backend API!
