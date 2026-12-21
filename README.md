# EasyFixx — Home Repair Technician Marketplace

A platform that connects customers with verified repair technicians (air-con, plumbing, electrical, etc.).

| Folder | What |
|---|---|
| `web/` | Customer site, technician dashboard and admin panel — **PHP + MySQL (PDO), Tailwind CSS** |
| `mobile/` | Technician / customer mobile prototype — **Flutter + Firebase Cloud Firestore** |

## Features
- Customer: search technicians by service, book a job with photos, track bookings
- Technician: registration with certificate upload, dashboard with jobs, history and profile
- Admin: approve technicians, manage service categories
- Help center, terms and privacy pages

## Run
- Web: create a MySQL database, set credentials in `web/config/db.php`, serve the `web/` folder
- Mobile: add your own `google-services.json` from Firebase, then `flutter pub get && flutter run`
