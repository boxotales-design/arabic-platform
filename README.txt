PHP + MySQL Backend (Hostinger shared-friendly) — Arabic & Islamic Learning Platform MVP

What you get
- Signup/login/logout (sessions, password hashing)
- Courses from database
- Course page with syllabus (units + lessons)
- Lesson page with access control (free vs member) + preview lessons
- Saved progress (mark complete)
- Membership codes (cheap membership without payment integration)
- Admin panel: create courses/units/lessons, create membership codes, manage users

Deploy on Hostinger (recommended)
1) Create a subdomain: learn.yourdomain.com
2) Create a MySQL database + user in hPanel
3) Upload all files to the subdomain folder (document root)
4) Edit config.php with DB credentials + APP_URL
5) Visit: https://learn.yourdomain.com/install.php
6) Log in with the admin account shown, then DELETE install.php

Default admin created by install.php
- Email: admin@example.com
- Password: ChangeMe123!
Change immediately.

Membership model (cheapest)
- Admin generates membership codes (e.g., 30 days)
- You sell codes manually (PayPal invoice / payment link / bank transfer)
- Student redeems code at /redeem.php

Video hosting
- Use YouTube/Vimeo/Bunny/Cloudflare Stream URL in lesson.
- Avoid hosting large video files on shared hosting.
