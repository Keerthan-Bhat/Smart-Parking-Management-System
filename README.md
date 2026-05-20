# 🅿️ ParkFlow AI — Smart Parking Management System

A full-stack **PHP + MySQL** web application that digitizes parking lot management with real-time slot monitoring, vehicle entry/exit tracking, automated fee calculation, and an AI-powered assistant for analytics and queries.

> Built as a final-year project using PHP 8, MySQL, JavaScript, HTML/CSS, Chart.js, and the Gemini AI API.

---

## 🌟 Features

| Feature | Description |
|---|---|
| 🟩 **Live Slot Dashboard** | Color-coded grid (Green = Free, Red = Occupied, Yellow = Reserved) with AJAX polling every 4 seconds |
| 🚗 **Vehicle Check-In** | Auto-assigns the nearest available slot or lets operator manually choose one |
| 🧾 **Vehicle Check-Out** | Calculates duration-based fees (rounded up to the hour) and generates a printable thermal receipt |
| 📅 **Slot Reservations** | Future time-window booking with auto-release if vehicle doesn't arrive within the grace period |
| 📊 **Reports & Analytics** | Daily/Monthly revenue charts, 24-hour peak heatmap index, top utilized slots, CSV export |
| ⚙️ **System Settings** | Admin-only panel to manage hourly rates, parking slots, and user accounts |
| 🤖 **AI Assistant** | Powered by Gemini 1.5 Flash API with a built-in rule-based fallback (works offline too!) |
| 🔐 **Role-Based Access** | Admin (full control) vs Operator (entry/exit only) |

---

## 🛠️ Tech Stack

- **Backend**: PHP 8.2, PDO (MySQL)
- **Frontend**: Vanilla HTML5, CSS3, JavaScript (ES6+)
- **Database**: MySQL / MariaDB
- **Charts**: Chart.js
- **AI**: Google Gemini 1.5 Flash API (free tier)
- **Icons**: Font Awesome 6
- **Fonts**: Google Fonts (Outfit, Fira Code)

---

## 🚀 Local Setup (XAMPP)

### Prerequisites
- [XAMPP](https://www.apachefriends.org/download.html) (PHP 8.0+, MariaDB 10.4+)
- A Gemini API key *(optional — the chatbot works without one)*

### Steps

**1. Clone the repository**
```bash
git clone https://github.com/YOUR_USERNAME/smart-parking-management-system.git
```

**2. Copy into XAMPP htdocs**
```bash
cp -r smart-parking-management-system C:/xampp/htdocs/smart-parking
```

**3. Configure the application**
```bash
cd C:/xampp/htdocs/smart-parking
cp config.example.php config.php
# Open config.php and fill in your DB credentials and (optionally) Gemini API key
```

**4. Start XAMPP**
- Open **XAMPP Control Panel**
- Click **Start** next to **Apache**
- Click **Start** next to **MySQL**

**5. Open in browser**
```
http://localhost/smart-parking/
```
> The database and all tables will be **auto-created** on first load. No manual SQL import needed!

---

## 🔑 Default Login Credentials

| Role | Username | Password |
|---|---|---|
| Administrator | `admin` | `admin123` |
| Operator | `operator` | `operator123` |

> ⚠️ Change these credentials immediately after your first login in **Settings → User Accounts**.

---

## 📂 Project Structure

```
smart-parking/
├── index.php               # Login page
├── dashboard.php           # Live slot grid
├── entry.php               # Vehicle check-in
├── exit.php                # Vehicle check-out + receipt
├── bookings.php            # Reservations manager
├── reports.php             # Analytics & charts
├── settings.php            # Admin configuration panel
├── ai-chat.php             # AI assistant interface
├── logout.php              # Session teardown
├── schema.sql              # Database schema & seed data
├── config.example.php      # Configuration template
├── api/
│   ├── check-status.php    # AJAX poller (live dashboard sync)
│   ├── process-entry.php   # Check-in API
│   ├── process-exit.php    # Check-out & fee billing API
│   ├── process-booking.php # Reservation API
│   └── chat-handler.php    # AI chat endpoint
├── includes/
│   ├── db.php              # Database singleton + auto-installer
│   ├── auth.php            # Auth & role management
│   ├── header.php          # Page header template
│   ├── sidebar.php         # Sidebar navigation template
│   └── footer.php          # Page footer template
└── assets/
    ├── css/style.css       # Dark theme + grid layouts
    └── js/
        ├── app.js          # Global utilities & print handler
        ├── dashboard.js    # Live polling + occupancy predictor
        └── charts.js       # Chart.js initializers
```

---

## 🤖 AI Assistant Setup (Optional)

1. Get a **free** Gemini API key at [aistudio.google.com](https://aistudio.google.com/app/apikey)
2. Open `config.php` and set:
```php
define('GEMINI_API_KEY', 'YOUR_API_KEY_HERE');
```
3. The chatbot will now use **Gemini 1.5 Flash** for natural language responses.

> Without an API key, the assistant uses a built-in rule-based engine that can still answer questions about slot availability, revenue, rates, and peak hours directly from the database.

---

## 📸 Screenshots

<img width="1893" height="900" alt="image" src="https://github.com/user-attachments/assets/d5eb3717-555a-4222-afbe-66975c5a102e" />


---

## 📄 License

This project is open source and available under the [MIT License](LICENSE).
