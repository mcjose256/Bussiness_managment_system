# Joetech Business System
**Network-Based Sales, Profit, and Inventory Monitoring System**

Joetech Business System is a professional, supermarket-inspired retail management solution built for technology businesses, hardware shops, and general retail. It is designed to operate over a Local Area Network (LAN), allowing a central server to manage multiple Point of Sale (POS) terminals without needing an internet connection.

---

## 🚀 Key Features

### 🛒 Point of Sale (POS) Terminal
- **Bargaining Support:** Cashiers can adjust selling prices in real-time during a sale to support customer negotiations.
- **Service & Product Aware:** Handles both physical inventory and labor-based services (like repair or design).
- **Receipt Generation:** Professional receipts with custom branding, footer notes, and transaction IDs.
- **Void/Cancel Logic:** Built-in safeguards to cancel sales and automatically restore stock inventory.

### 📦 Inventory & Stock Control
- **Audit Trail:** Detailed "Stock Movements" log tracking every IN (restock) and OUT (sale/damage).
- **Low Stock Alerts:** Automatic dashboard notifications when items drop below a specific threshold.
- **Service Management:** Handles non-physical products (Web Design, Repair) without affecting stock counts.

### 📊 Reports & Analytics
- **Profit Tracking:** Real-time calculation of Gross and Net profit based on actual negotiated selling prices.
- **Expense Management:** Standardized expense categorization to track business overheads accurately.
- **Performance Monitoring:** Summaries for daily, weekly, and monthly performance.

### 🛡️ Security & Branding (Developer Edition)
- **White-Label Engine:** A dedicated settings page to rebrand the system for any client in seconds.
- **Developer Lock:** System configuration and data reset tools are locked specifically to the developer's master account.
- **Soft Deletion:** Products are never truly deleted, protecting historical sales data integrity.

---

## 🛠️ Technology Stack
- **Backend:** PHP 8.x (using PDO for secure database transactions)
- **Database:** MySQL / MariaDB
- **Frontend:** Vanilla JavaScript (ES6+), AJAX/Fetch API, CSS3 (Flexbox Layout)
- **Architecture:** Client-Server Model (LAN Based)

---

## 📂 Project Structure
```text
joetech_business/
├── admin/               # Admin Dashboard and Management Pages
│   ├── includes/        # Master Sidebar and Footer components
│   └── ...
├── api/                 # Secure JSON API endpoints
│   ├── auth/            # Login/Logout logic
│   ├── products/        # Inventory CRUD & Stock movements
│   ├── sales/           # Sales processing and Void logic
│   └── settings/        # System configuration logic
├── classes/             # OOP Logic (Product, Sale, Expense classes)
├── config/              # Database connection and global constants
├── includes/            # Global helper functions and session security
├── pos/                 # Point of Sale interface for cashiers
<<<<<<< HEAD
└── index.php            # Root Login Page
=======
└── index.php            # Root Login Page
>>>>>>> 0599af58462c7bf34230f4e8185d7c7dc2f04ce3
