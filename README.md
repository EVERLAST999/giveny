# HMS Nexus - Advanced Hospital Management System

**Developed by:** Group Number 8 Project Team  
**Lead Developer:** Mr. Hassan Gwaje  
**Institution:** United Republic of Tanzania | Ministry of Health

HMS Nexus is a professional-grade, role-based Hospital Management System designed to streamline clinical workflows, financial management, and internal communications. The system features a centralized "Central Command" architecture with 8 distinct portals.

---

## 🚀 System Architecture
The system utilizes a **Role-Based Access Control (RBAC)** model to ensure data isolation and institutional security.

### Functional Portals
1.  **Admin (System Executive):** Personnel provisioning, security auditing, global revenue analytics (CSV/PDF export), and patient account recovery.
2.  **Receptionist:** Patient registration, EMR initialization, and triage assignment to medical practitioners.
3.  **Nurse (Nursing Station):** Clinical triage activities, including the collection of vital signs (BP, Temp, Pulse, Weight) before physician consultation.
4.  **Doctor (Clinical Stream):** Patient consultation, laboratory investigation requests, and pharmaceutical prescription management.
5.  **Lab Technician (Pathology):** Diagnostic evaluation of requests and publishing of secure laboratory findings.
6.  **Pharmacist (Dispensary):** Inventory management, stock control/restocking, and medication fulfillment with automated revenue injection.
7.  **Cashier (Revenue Hub):** Finalizing payments across multiple channels (Cash, Mobile Money, Insurance) and generating official government-formatted receipts.
8.  **Patient Portal:** Self-service access to clinical records, lab results, and financial statements.

---

## 🛡️ Security Protocols
-   **Password Hashing:** Implemented via `password_hash()` using the `PASSWORD_DEFAULT` algorithm (BCRYPT).
-   **Self-Healing Security:** Login gateways automatically detect legacy plain-text passwords, verify them, and upgrade them to secure hashes upon successful entry.
-   **CSRF Protection:** Integrated token validation for all POST transactions.
-   **Session Isolation:** Departmental gateways are strictly isolated via `require_role()` checks to prevent privilege escalation.
-   **Communication Audit:** All automated system emails are logged for administrative oversight.

---

## 🛠️ Technology Stack
-   **Backend:** PHP 8.2 (Core)
-   **Database:** MySQL / MariaDB (PDO Driver)
-   **Mailing:** PHPMailer (SMTP Integration)
-   **Frontend:** Custom CSS3 (Modern/Responsive), Vanilla JavaScript
-   **Visualizations:** Chart.js (Revenue Trends & Distribution)
-   **Documentation:** Unified layout engine with centralized components (`header.php`, `sidebar.php`).

---

## 📦 Installation & Setup

### 1. Environment Requirements
-   XAMPP / WAMP / MAMP (PHP 7.4 or higher)
-   MariaDB/MySQL Database

### 2. Database Deployment
1.  Create a database named `hospital_management_system`.
2.  Import the provided SQL schema dump.
3.  Execute `update_roles.sql` to ensure the Role hierarchy is correctly initialized.

### 3. Configuration
Edit `config/db.php` to update your database and SMTP credentials:
```php
$host = 'localhost';
$db   = 'hospital_management_system';
$user = 'root';
$pass = '';

define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
```

### 4. Admin Provisioning
Run the deployment script once in your browser to create the first executive account:
`http://localhost/hospital_management_system/create_admin.php`

---

## 🔑 Default Testing Credentials
| Portal | Username | Password |
| :--- | :--- | :--- |
| **Admin** | `admin01` | `password123` |
| **Nurse** | `nurse01` | `password123` |
| **Staff** | *Provisioned by Admin* | *Set by Admin* |

---

## 🌐 Key UI Features
-   **HMS Nexus Gateway:** The central entry point supporting Light/Dark themes and English/Kiswahili translations.
-   **Interactive Sidebars:** Unified navigation that automatically highlights the active module based on the user's role.
-   **Universal Search:** Real-time medicine search and patient filtering.
-   **Dynamic Identity:** Favicon and system icons dynamically pull from the Administrator's profile picture for institutional branding.
-   **Profile Management:** All users can update their username, password, and avatar by clicking their profile picture in any dashboard header.

---

## 📜 Software License
This software is the proprietary property of **Group Number 8 Project Team**.

### Usage Rights
1. **Internal Use:** Authorized personnel of Group 8 and the Ministry of Health, Tanzania, are granted rights to deploy and utilize this system for clinical and administrative purposes.
2. **Academic & Demonstration:** This project is part of a certified project work. Reproduction or distribution for commercial purposes without explicit consent from the Lead Developer (**Mr. Hassan Gwaje**) is strictly prohibited.
3. **Modifications:** Authorized contributors within Group 8 may modify the source code to adapt to specific institutional requirements.
4. **Attribution:** All deployments must maintain the original attribution to Group Number 8 and the Lead Developer.

---

## 📄 Legal & Compliance
This software is designed for clinical environments and adheres to standard healthcare data integrity protocols. 
*Note: Local intranet deployment is recommended for maximum security.*

**GROUP NUMBER 8 PROJECT WORK**  
United Republic of Tanzania | Ministry of Health