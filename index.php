<?php require_once 'config/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Management System Nexus</title>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
    <link rel="manifest" href="apk/manifest.json">
    <meta name="theme-color" content="#0f172a">
    <style>
        :root {
            --bg-color: #0f172a; /* Deep Slate Background */
            --container-bg: rgba(15, 23, 42, 0.85); /* Coordinated Translucency */
            --text-main: #f8fafc;
            --text-sub: #94a3b8;
            --border-color: rgba(255, 255, 255, 0.1);
            --card-bg: rgba(30, 41, 59, 0.5);
            --faq-bg: rgba(30, 41, 59, 0.4);
            --library-opacity: 0.7;
            --library-overlay: linear-gradient(rgba(15, 23, 42, 0.5), rgba(15, 23, 42, 0.5));
        }

        /* Light Theme Overrides */
        [data-theme="light"] {
            --bg-color: #f8fafc; /* Clean white page background */
            --container-bg: #1e293b; /* Center block remains dark slate */
            --text-main: #f8fafc; /* Text stays light for the dark block */
            --text-sub: #94a3b8;
            --border-color: rgba(255, 255, 255, 0.1);
            --card-bg: rgba(255, 255, 255, 0.03);
            --faq-bg: rgba(255, 255, 255, 0.05);
            --library-opacity: 1;
            --library-overlay: linear-gradient(transparent, transparent);
        }

        body { 
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif; 
            font-size: 18px;
            background: var(--bg-color); 
            margin: 0; 
            padding: 0; 
            display: block;
            min-height: 100vh; 
            color: var(--text-main);
            transition: background 0.3s ease, color 0.3s ease;
        }

        /* Fixed Background Library Image with Low Opacity */
        .library-background-layer {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--library-overlay), url('library-front-view.jpg') no-repeat center center fixed;
            background-size: cover;
            opacity: var(--library-opacity);
            z-index: -2; /* Placed behind the bg-glow and all content */
            transition: opacity 0.5s ease-in-out, background 0.5s ease-in-out;
        }

        /* MNH Style Top Bar */
        .hospital-top-bar {
            background: #1e293b;
            color: white;
            padding: 10px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 15px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .news-ticker {
            flex: 1;
            margin: 0 40px;
            overflow: hidden;
            white-space: nowrap;
            background: rgba(0,0,0,0.2);
            padding: 5px 15px;
            border-radius: 4px;
        }
        .news-ticker marquee { vertical-align: middle; }
        
        /* Search & Lang Header */
        .main-header {
            padding: 20px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--container-bg);
            backdrop-filter: blur(10px);
        }
        .header-search { display: flex; gap: 10px; }
        .header-search input { background: rgba(255,255,255,0.1); border: 1px solid var(--border-color); color: white; padding: 8px 15px; border-radius: 20px; width: 250px; }
        .lang-switch { display: flex; gap: 5px; }
        .lang-btn { background: none; border: 1px solid var(--border-color); color: var(--text-main); padding: 5px 10px; border-radius: 4px; cursor: pointer; font-size: 13px; }
        .lang-btn.active { background: #2563eb; color: white; border-color: #2563eb; }

        /* Pulsating Background Glow */
        .bg-glow {
            position: fixed;
            top: 50%;
            left: 50%;
            width: 80vw;
            height: 80vw;
            background: radial-gradient(circle, rgba(52, 152, 219, 0.15) 0%, transparent 70%);
            transform: translate(-50%, -50%);
            z-index: -1;
            animation: pulse-bg 15s infinite alternate ease-in-out;
        }

        @keyframes pulse-bg {
            0% { transform: translate(-50%, -50%) scale(1); opacity: 0.5; }
            100% { transform: translate(-50%, -50%) scale(1.2); opacity: 0.8; }
        }

        .portal-container { 
            background: var(--container-bg); 
            backdrop-filter: blur(12px); 
            padding: 30px; 
            border-radius: 12px; 
            width: 100%; 
            max-width: 800px; 
            box-shadow: 0 20px 50px rgba(0,0,0,0.5); 
            border: 1px solid var(--border-color);
            text-align: center;
            position: relative;
            animation: fadeIn 1s ease-out;
            margin: 40px auto;
            box-sizing: border-box;
        }

        @media (max-width: 768px) {
            .portal-container { margin: 20px 15px; padding: 20px; }
            h1 { font-size: 28px; }
            .hospital-top-bar { flex-direction: column; text-align: center; gap: 10px; }
            .news-ticker { margin: 10px 0; width: 100%; }
            .main-header { flex-direction: column; gap: 15px; padding: 15px; }
            .header-search input { width: 100%; }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        h1 { 
            margin-top: 0; 
            font-size: 42px; 
            letter-spacing: 1px;
            color: var(--text-main);
            text-shadow: 0 0 15px rgba(52, 152, 219, 0.3);
        }
        p.subtitle { 
            color: var(--text-sub); 
            margin-bottom: 40px; 
            font-size: 17px; 
        }
        .gateway-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); 
            gap: 20px; 
        }
        .portal-card { 
            background: var(--card-bg); 
            border: 1px solid var(--border-color); 
            border-radius: 8px; 
            padding: 25px 20px; 
            text-decoration: none; 
            color: var(--text-main); 
            transition: all 0.3s ease; 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            justify-content: center;
            animation: slideUp 0.5s ease-out forwards;
            opacity: 0;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Entrance Stagger */
        .portal-card:nth-child(1) { animation-delay: 0.1s; }
        .portal-card:nth-child(2) { animation-delay: 0.2s; }
        .portal-card:nth-child(3) { animation-delay: 0.3s; }
        .portal-card:nth-child(4) { animation-delay: 0.4s; }
        .portal-card:nth-child(5) { animation-delay: 0.5s; }
        .portal-card:nth-child(6) { animation-delay: 0.6s; }
        .portal-card:nth-child(7) { animation-delay: 0.7s; }
        .portal-card:nth-child(8) { animation-delay: 0.8s; }

        .portal-card:hover { 
            background: #3498db; 
            transform: translateY(-5px); 
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
            border-color: #3498db;
        }
        .icon { 
            font-size: 32px; 
            margin-bottom: 12px; 
        }
        .role-title { 
            font-size: 18px; 
            font-weight: 700; 
            margin-bottom: 6px; 
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .role-desc { 
            font-size: 12px; 
            color: var(--text-sub); 
            transition: color 0.3s ease;
        }
        .portal-card:hover .role-desc {
            color: #fff;
        }

        .status-dot {
            height: 8px;
            width: 8px;
            background-color: #22c55e;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
            box-shadow: 0 0 8px #22c55e;
            animation: blink 2s infinite;
        }
        @keyframes blink {
            0% { opacity: 1; }
            50% { opacity: 0.4; }
            100% { opacity: 1; }
        }

        .system-status {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 13px;
            color: var(--text-sub);
            text-transform: uppercase;
            font-weight: bold;
            letter-spacing: 1px;
        }

        /* Clinical Services Section */
        .services-section { margin-top: 50px; padding: 20px; text-align: left; }
        .services-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-top: 20px; }
        .service-item { background: var(--card-bg); padding: 15px; border-radius: 8px; border: 1px solid var(--border-color); text-align: center; transition: 0.3s; }
        .service-item:hover { border-color: #22c55e; transform: translateY(-3px); }
        .service-item h4 { margin: 10px 0 5px 0; font-size: 16px; }
        .service-item p { font-size: 13px; color: var(--text-sub); }

        /* Social Links */
        .social-links { display: flex; justify-content: center; gap: 20px; margin-top: 20px; }
        .social-links a { color: var(--text-sub); text-decoration: none; font-size: 18px; transition: 0.3s; }
        .social-links a:hover { color: #3498db; }

        /* Theme Controls */
        .theme-switcher {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 30px;
        }
        .theme-btn {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            padding: 8px 15px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }
        .theme-btn:hover, .theme-btn.active { background: #3498db; color: white; border-color: #3498db; }

        /* FAQ Section */
        .faq-section {
            margin-top: 60px;
            text-align: left;
        }
        .faq-section h2 { font-size: 24px; color: var(--text-main); margin-bottom: 20px; text-align: center; }
        details {
            background: var(--faq-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            margin-bottom: 10px;
            padding: 15px;
            transition: 0.3s;
        }
        summary { font-weight: 600; cursor: pointer; outline: none; list-style: none; display: flex; justify-content: space-between; align-items: center; }
        summary::after { content: '＋'; font-size: 18px; color: #3498db; }
        details[open] summary::after { content: '－'; }
        .faq-content { padding-top: 15px; font-size: 16px; color: var(--text-sub); line-height: 1.6; }

        /* Contact Section */
        .contact-section {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 1px solid var(--border-color);
        }
        .btn-mail {
            background: #2563eb; color: white; text-decoration: none; padding: 12px 30px; border-radius: 30px; font-weight: bold; font-size: 16px; display: inline-flex; align-items: center; gap: 10px; transition: 0.3s;
        }
        .btn-mail:hover { background: #1d4ed8; transform: scale(1.05); box-shadow: 0 10px 20px rgba(37, 99, 235, 0.2); }

        .dev-footer {
            margin-top: 40px;
            font-size: 13px;
            color: var(--text-sub);
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        /* Specialized Hover Transitions */
        .admin-card:hover { background-color: #e74c3c; border-color: #e74c3c; box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4); }
        .recep-card:hover { background-color: #10b981; border-color: #10b981; box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4); }
        .doc-card:hover { background-color: #2980b9; border-color: #2980b9; box-shadow: 0 5px 15px rgba(41, 128, 185, 0.4); }
        .cash-card:hover { background-color: #22c55e; border-color: #22c55e; box-shadow: 0 5px 15px rgba(34, 197, 94, 0.4); }
        .pharma-card:hover { background-color: #8e44ad; border-color: #8e44ad; box-shadow: 0 5px 15px rgba(142, 68, 173, 0.4); }
        .patient-card:hover { background-color: #0891b2; border-color: #0891b2; box-shadow: 0 5px 15px rgba(8, 145, 178, 0.4); }
        .nurse-card:hover { background-color: #6366f1; border-color: #6366f1; box-shadow: 0 5px 15px rgba(99, 102, 241, 0.4); }
        .lab-card:hover { background-color: #f59e0b; border-color: #f59e0b; box-shadow: 0 5px 15px rgba(245, 158, 11, 0.4); }

        /* Working Hours Table */
        .working-hours-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 15px;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: hidden;
        }
        .working-hours-table th, .working-hours-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        .working-hours-table th {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-main);
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .working-hours-table tr:last-child td { border-bottom: none; }
    </style>
</head>
<body>

    <div class="library-background-layer"></div>
    <div class="bg-glow"></div>

    <div class="hospital-top-bar">
        <div>Emergency: +255 757 332 653</div>
        <div class="news-ticker">
            <marquee scrollamount="2">GROUP NUMBER 8 PROJECT WORK BY MR. HASSAN GWAJE | System Central Command Status: Operational | Secure clinical terminal authorization active.</marquee>
        </div>
        <div class="lang-switch">
            <button id="btn-sw" class="lang-btn" onclick="setLanguage('sw')">Kiswahili</button>
            <button id="btn-en" class="lang-btn" onclick="setLanguage('en')">English</button>
        </div>
    </div>

    <div class="main-header">
        <div id="hospital-name" style="font-weight: bold; font-size: 1.2em; letter-spacing: 1px;">GROUP NUMBER 8 HOSPITAL</div>
        <div class="header-search">
            <input type="text" id="search-input" placeholder="Search services, doctors, or nodes...">
        </div>
    </div>

    <div class="portal-container">
        <div class="system-status">
            <span class="status-dot"></span> System Live: Central Command
        </div>

        <div class="theme-switcher">
            <button class="theme-btn" onclick="setTheme('light')">Light</button>
            <button class="theme-btn" onclick="setTheme('dark')">Dark</button>
            <button class="theme-btn" onclick="setTheme('system')">System</button>
        </div>

        <h1 id="portal-title">HMS NEXUS</h1>

        <div id="patient-fancy-welcome" style="margin: 0 auto 35px auto; padding: 20px; border-left: 4px solid #3498db; background: rgba(52, 152, 219, 0.05); border-radius: 0 8px 8px 0; text-align: left; font-style: italic; line-height: 1.6; color: var(--text-main); max-width: 700px;">
            "Healing with Compassion, Leading with Innovation. At HMS Nexus, we combine clinical excellence with state-of-the-art technology to provide a personalized healthcare experience. Your wellness journey begins here."
        </div>

        <p id="portal-subtitle" class="subtitle">Select your clinical assignment node to authorize secure terminal access.</p>
        
        <div class="gateway-grid">
            <a href="admin_login.php" class="portal-card admin-card">
                <div class="role-title" id="role-admin-t">Admin</div>
                <div class="role-desc" id="role-admin-d">Admin Control Center</div>
            </a>

            <a href="receptionist_login.php" class="portal-card recep-card">
                <div class="role-title" id="role-recep-t">Receptionist</div>
                <div class="role-desc" id="role-recep-d">Patient Intake Streams</div>
            </a>

            <a href="doctor_login.php" class="portal-card doc-card">
                <div class="role-title" id="role-doc-t">Doctor</div>
                <div class="role-desc" id="role-doc-d">Clinical Workspaces</div>
            </a>

            <a href="cashier_login.php" class="portal-card cash-card">
                <div class="role-title" id="role-cash-t">Cashier</div>
                <div class="role-desc" id="role-cash-d">Cashier & Patient Billing</div>
            </a>

            <a href="pharmacist_login.php" class="portal-card pharma-card">
                <div class="role-title" id="role-pharma-t">Pharmacist</div>
                <div class="role-desc" id="role-pharma-d">Pharmacy Stock & Fulfillment</div>
            </a>

            <a href="lab_login.php" class="portal-card lab-card">
                <div class="role-title" id="role-lab-t">Lab Technician</div>
                <div class="role-desc" id="role-lab-d">Diagnostic Testing Systems</div>
            </a>

            <a href="patient_login.php" class="portal-card patient-card">
                <div class="role-title" id="role-patient-t">Patient Portal</div>
                <div class="role-desc" id="role-patient-d">Medical Records & Billing</div>
            </a>

            <a href="nurse_login.php" class="portal-card nurse-card">
                <div class="role-title" id="role-nurse-t">Nurse</div>
                <div class="role-desc" id="role-nurse-d">Patient Care & Vitals</div>
            </a>
        </div>

        <div class="services-section">
            <h2 id="services-title" style="text-align:center; font-size: 20px;">Primary Healthcare Services</h2>
            <div class="services-grid">
                <div class="service-item">
                    <h4 id="service-cardio-t">General Medicine (OPD)</h4>
                    <p id="service-cardio-d">Primary healthcare and general medical consultations.</p>
                </div>
                <div class="service-item">
                    <h4 id="service-neuro-t">Maternal & Child Health</h4>
                    <p id="service-neuro-d">Antenatal care, family planning, and immunization.</p>
                </div>
                <div class="service-item">
                    <h4 id="service-ortho-t">Laboratory & Pharmacy</h4>
                    <p id="service-ortho-d">Diagnostic testing and essential medicine fulfillment.</p>
                </div>
            </div>
        </div>

        <div class="working-hours-section" style="margin-top: 50px; text-align: left; padding: 0 20px;">
            <h2 id="hours-title" style="text-align:center; font-size: 20px;">Facility Operational Hours</h2>
            <table class="working-hours-table">
                <thead>
                    <tr><th id="th-day">Day</th><th id="th-hours">Time Slot</th></tr>
                </thead>
                <tbody>
                    <tr><td id="day-week">Monday - Friday</td><td>08:00 AM - 08:00 PM</td></tr>
                    <tr><td id="day-sat">Saturday</td><td>09:00 AM - 05:00 PM</td></tr>
                    <tr><td id="day-sun">Sunday</td><td>10:00 AM - 02:00 PM</td></tr>
                    <tr style="color: #ef4444; font-weight: bold;">
                        <td id="day-emerg">Emergency Dept.</td>
                        <td id="val-emerg">24/7 Service Available</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="faq-section">
            <h2 id="faq-title">Frequently Asked Questions</h2>
            
            <details>
                <summary id="faq-q1">How do I reset my terminal security password?</summary>
                <div class="faq-content" id="faq-a1">
                    Passwords can only be reset by the System Executive. Please visit the Administrative Provisioning Hub with your physical employee ID for verification.
                </div>
            </details>

            <details>
                <summary>Is patient data accessible from outside the hospital network?</summary>
                <div class="faq-content">
                    No. The Medical Matrix Hub is restricted to local intranet Central Command for maximum security and compliance with healthcare data protection laws.
                </div>
            </details>

            <details>
                <summary>What should I do if my node is unresponsive?</summary>
                <div class="faq-content">
                    Ensure you are logged into your specific departmental gateway. If issues persist, clear your browser cache or contact IT support at extension #808.
                </div>
            </details>
        </div>

        <div class="contact-section">
            <p id="contact-text" class="subtitle">Are you a patient needing medical assistance or registry support?</p>
            <a href="mailto:givenpaschal99@gmail.com?subject=HMS%20Patient%20Inquiry" class="btn-mail">
                <span id="contact-btn">Contact Medical Registry</span>
            </a>
        </div>

        <div class="social-links">
            <a href="https://wa.me/255757332653" style="color: #22c55e; font-weight: bold;" title="WhatsApp Support">WhatsApp</a>
            <a href="https://www.instagram.com/general_autumn" style="color: #e1306c; font-weight: bold;" title="Instagram">Instagram</a>
            <a href="mailto:givenpaschal99@gmail.com" style="color: #3498db; font-weight: bold;" title="Email">Email</a>
        </div>

        <div class="dev-footer">
            <span id="footer-dev">Project Developed by Group Number 8</span><br>
            <small style="opacity:0.6;">United Republic of Tanzania | Ministry of Health</small>
        </div>
    </div>

    <script>
        const translations = {
            'en': {
                'hospital-name': 'GROUP NUMBER 8 HOSPITAL',
                'search-placeholder': 'Search services, doctors, or nodes...',
                'portal-title': 'HMS NEXUS',
                'portal-subtitle': 'Select your clinical assignment node to authorize secure terminal access.',
                'role-admin-t': 'Admin', 'role-admin-d': 'Admin Control Center',
                'role-recep-t': 'Receptionist', 'role-recep-d': 'Patient Intake Streams',
                'role-doc-t': 'Doctor', 'role-doc-d': 'Clinical Workspaces',
                'role-cash-t': 'Cashier', 'role-cash-d': 'Cashier & Patient Billing',
                'role-pharma-t': 'Pharmacist', 'role-pharma-d': 'Pharmacy Stock & Fulfillment',
                'role-lab-t': 'Lab Technician', 'role-lab-d': 'Diagnostic Testing Systems',
                'role-patient-t': 'Patient Portal', 'role-patient-d': 'Medical Records & Billing',
                'role-nurse-t': 'Nurse', 'role-nurse-d': 'Patient Care & Vitals',
                'services-title': 'Primary Care Services',
                'service-cardio-t': 'General Medicine (OPD)', 'service-cardio-d': 'Primary healthcare and general medical consultations.',
                'service-neuro-t': 'Maternal & Child Health', 'service-neuro-d': 'Antenatal care, family planning, and immunization.',
                'service-ortho-t': 'Laboratory & Pharmacy', 'service-ortho-d': 'Diagnostic testing and essential medicine fulfillment.',
                'faq-title': 'Support and FAQ',
                'faq-q1': 'How do I reset my terminal security password?',
                'faq-a1': 'Passwords can only be reset by the System Executive. Please visit the Administrative Provisioning Hub with your physical employee ID for verification.',
                'patient-fancy-welcome': '"Healing with Compassion, Leading with Innovation. At HMS Nexus, we combine clinical excellence with state-of-the-art technology to provide a personalized healthcare experience. Your wellness journey begins here."',
                'hours-title': 'Facility Operational Hours',
                'th-day': 'Day',
                'th-hours': 'Time Slot',
                'day-week': 'Monday - Friday',
                'day-sat': 'Saturday',
                'day-sun': 'Sunday',
                'day-emerg': 'Emergency Dept.',
                'val-emerg': '24/7 Service Available',
                'contact-text': 'Are you a patient needing medical assistance or registry support?',
                'contact-btn': 'Contact Medical Registry',
                'footer-dev': 'Project Developed by Group Number 8'
            },
            'sw': {
                'hospital-name': 'HOSPITALI YA KIKUNDI NAMBA 8',
                'search-placeholder': 'Tafuta huduma, madaktari, au vituo...',
                'portal-title': 'HMS NEXUS',
                'portal-subtitle': 'Chagua kituo chako cha kazi cha kliniki ili kuidhinisha ufikiaji salama wa terminal.',
                'role-admin-t': 'Admin', 'role-admin-d': 'Kituo cha Udhibiti wa Admin',
                'role-recep-t': 'Mapokezi', 'role-recep-d': 'Mifumo ya Upokeaji Wagonjwa',
                'role-doc-t': 'Daktari', 'role-doc-d': 'Nafasi za Kazi za Kliniki',
                'role-cash-t': 'Mweka Hazina', 'role-cash-d': 'Malipo ya Wagonjwa',
                'role-pharma-t': 'Mfamasia', 'role-pharma-d': 'Akiba ya Dawa na Utoaji',
                'role-lab-t': 'Fundi Maabara', 'role-lab-d': 'Mifumo ya Uchunguzi wa Kichocheo',
                'role-patient-t': 'Tovuti ya Wagonjwa', 'role-patient-d': 'Kumbukumbu za Matibabu na Malipo',
                'role-nurse-t': 'Muuguzi', 'role-nurse-d': 'Ishara Muhimu na Huduma',
                'services-title': 'Huduma za Afya za Msingi',
                'service-cardio-t': 'Huduma za Nje (OPD)', 'service-cardio-d': 'Huduma za afya za msingi na ushauri wa jumla wa matibabu.',
                'service-neuro-t': 'Afya ya Uzazi na Mtoto (RCH)', 'service-neuro-d': 'Huduma za wajawazito, uzazi wa mpango, na chanjo za watoto.',
                'service-ortho-t': 'Maabara na Dawa', 'service-ortho-d': 'Vipimo vya msingi vya uchunguzi na utoaji wa dawa.',
                'faq-title': 'Maswali Yanayoulizwa Mara kwa Mara',
                'faq-q1': 'Ninawezaje kubadilisha nenosiri langu la usalama?',
                'faq-a1': 'Nenosiri linaweza tu kubadilishwa na Mtendaji wa Mfumo. Tafadhali tembelea kituo cha utawala ukiwa na kitambulisho chako cha kazi.',
                'patient-fancy-welcome': '"Kuponya kwa Huruma, Kuongoza kwa Ubunifu. Katika HMS Nexus, tunachanganya ubora wa kliniki na teknolojia ya kisasa ili kutoa uzoefu wa huduma ya afya uliobinafsishwa. Safari yako ya ustawi inaanza hapa."',
                'hours-title': 'Muda wa Kazi wa Kituo',
                'th-day': 'Siku',
                'th-hours': 'Muda wa Huduma',
                'day-week': 'Jumatatu - Ijumaa',
                'day-sat': 'Jumamosi',
                'day-sun': 'Jumapili',
                'day-emerg': 'Kitengo cha Dharura',
                'val-emerg': 'Huduma ya Saa 24 Kila Siku',
                'contact-text': 'Je, wewe ni mgonjwa unahitaji msaada wa matibabu au usajili?',
                'contact-btn': 'Wasiliana na Masjala ya Matibabu',
                'footer-dev': 'Mradi Umeandaliwa na Kikundi Namba 8'
            }
        };

        function setLanguage(lang) {
            localStorage.setItem('hms-lang', lang);
            applyLanguage();
        }

        function applyLanguage() {
            const lang = localStorage.getItem('hms-lang') || 'en';
            const dictionary = translations[lang];

            // Update all elements mapped in the dictionary
            for (const [id, text] of Object.entries(dictionary)) {
                const el = document.getElementById(id);
                if (el) {
                    if (el.tagName === 'INPUT') el.placeholder = text;
                    else el.textContent = text;
                }
            }

            // Update Active Button State
            document.getElementById('btn-en').classList.toggle('active', lang === 'en');
            document.getElementById('btn-sw').classList.toggle('active', lang === 'sw');
        }

        function setTheme(theme) {
            localStorage.setItem('hms-theme', theme);
            applyTheme();
        }

        function applyTheme() {
            const saved = localStorage.getItem('hms-theme') || 'dark';
            if (saved === 'system') {
                const isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
            } else {
                document.documentElement.setAttribute('data-theme', saved);
            }
        }

        applyTheme();
        applyLanguage();

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('apk/sw.js', { scope: '/hospital_management_system/' });
            });
        }

        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', applyTheme);
    </script>
</body>
</html>