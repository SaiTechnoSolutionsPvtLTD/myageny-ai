<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'myAgenci.ai')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/de5a089ae19a67b2b6f7f59203abf1b0ba0f9474.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/de5a089ae19a67b2b6f7f59203abf1b0ba0f9474.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome (If needed) & Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <script type="module">
  // Import the functions you need from the SDKs you need
  import { initializeApp } from "https://www.gstatic.com/firebasejs/13.5.1/firebase-app.js";
  import { getAnalytics } from "https://www.gstatic.com/firebasejs/13.5.1/firebase-analytics.js";
  // TODO: Add SDKs for Firebase products that you want to use
  // https://firebase.google.com/docs/web/setup#available-libraries

  // Your web app's Firebase configuration
  // For Firebase JS SDK v7.20.0 and later, measurementId is optional
  const firebaseConfig = {
    apiKey: "AIzaSyCFVFAUwH8vFglrygPKbfJFEstZKA1gylo",
    authDomain: "myagenci-20aa8.firebaseapp.com",
    projectId: "myagenci-20aa8",
    storageBucket: "myagenci-20aa8.firebasestorage.app",
    messagingSenderId: "134437114903",
    appId: "1:134437114903:web:bc9a96d56e9bc95592f852",
    measurementId: "G-0343PM4RV5"
  };

  // Initialize Firebase
  const app = initializeApp(firebaseConfig);
  const analytics = getAnalytics(app);
</script>

    <style>
        /* ===== GLOBAL RESET & BASE ===== */
        :root {
            --font-family: 'Inter', sans-serif;
            /* Dashboard page variables */
            --color-bg: #fcfcfc;
            --color-bg-secondary: #f8f8f8;
            --color-text-primary: #121212;
            --color-text-secondary: #9e9e9e;
            --color-text-tertiary: #8e8e8e;
            --color-primary: #60308c;
            --color-accent: #fa6203;
            --color-border: #e1dee3;
            --color-white: #ffffff;
            --color-success: #469d89;
            --color-danger: #ff5a55;
            --color-warning: #c99411;
            /* Lead page variables */
            --bg-color: #fcfcfc;
            --text-primary: #121212;
            --text-secondary: #7c7c7c;
            --text-tertiary: #9e9e9e;
            --border-color: #e1dee3;
            --primary-orange: #fe5f04;
            --accent-green: #469d89;
            --accent-red: #ff5a55;
            --accent-purple: #60308c;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: var(--font-family);
            background-color: var(--color-bg);
            color: var(--color-text-primary);
            display: flex;

            -webkit-font-smoothing: antialiased;
        }
        main {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            position: relative;
            min-height: 100vh;
        }
        .main-content-scroll {
            flex-grow: 1;
            overflow-y: auto;
            padding: 0 32px 32px 32px;
        }
        .sticky-header {
            position: sticky;
            top: 0;
            background-color: var(--color-bg);
            z-index: 10;
        }
        input[type="date"],
        input[type="time"],
        input[type="datetime-local"] {
            accent-color: #ff7c30;
            color-scheme: light;
        }
        input[type="date"]::-webkit-calendar-picker-indicator,
        input[type="time"]::-webkit-calendar-picker-indicator,
        input[type="datetime-local"]::-webkit-calendar-picker-indicator {
            cursor: pointer;
            border-radius: 8px;
            padding: 4px;
            transition: background-color .15s ease, opacity .15s ease;
        }
        input[type="date"]::-webkit-calendar-picker-indicator:hover,
        input[type="time"]::-webkit-calendar-picker-indicator:hover,
        input[type="datetime-local"]::-webkit-calendar-picker-indicator:hover {
            background-color: rgba(255, 124, 48, 0.14);
        }
        input[type="date"]:focus,
        input[type="time"]:focus,
        input[type="datetime-local"]:focus {
            border-color: #ff7c30 !important;
            box-shadow: 0 0 0 3px rgba(255, 124, 48, 0.12) !important;
        }
        main table thead th {
            text-transform: uppercase;
            letter-spacing: .6px;
        }
        .app-pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            padding: 14px 18px;
            border-top: 1px solid #f0eef2;
            background: #fff;
        }
        .app-pagination__info {
            font-size: 12px;
            color: #8a8a8a;
        }
        .app-pagination__info strong {
            color: #121212;
            font-weight: 700;
        }
        .app-pagination__links {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .app-pagination__link,
        .app-pagination__ellipsis {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 36px;
            padding: 6px 11px;
            border-radius: 8px;
            border: 1px solid #e1dee3;
            background: #fff;
            font-size: 12px;
            font-weight: 700;
            color: #666;
            text-decoration: none;
            transition: all .15s ease;
        }
        .app-pagination__link:hover,
        .app-pagination__link.is-active {
            background: #fe5f04;
            border-color: #fe5f04;
            color: #fff;
        }
        .app-pagination__link.is-disabled {
            opacity: .45;
            cursor: default;
            pointer-events: none;
        }
        .app-pagination__ellipsis {
            border-color: transparent;
            background: transparent;
            color: #9e9e9e;
            min-width: auto;
            padding: 6px 2px;
        }
        .app-notify-fab {
            position: fixed;
            right: 20px;
            top: 50%;
            bottom: auto;
            transform: translateY(-50%);
            z-index: 1200;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 10px;
        }
        .app-notify-toggle {
            position: relative;
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: linear-gradient(135deg, #fe5f04 0%, #ff8c3a 100%);
            color: #fff;
            box-shadow: 0 10px 24px rgba(254, 95, 4, 0.28);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .app-notify-toggle:hover {
            transform: scale(1.05);
            box-shadow: 0 14px 28px rgba(254, 95, 4, 0.35);
        }
        .app-notify-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border-radius: 999px;
            background: #fff;
            color: #fe5f04;
            font-size: 10px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.15);
        }
        .app-notify-panel {
            position: absolute;
            top: 50%;
            bottom: auto;
            right: 56px;
            transform: translateY(-50%);
            width: 360px;
            max-width: calc(100vw - 80px);
            max-height: min(72vh, 620px);
            overflow: hidden;
            border-radius: 18px;
            border: 1px solid #ebe7ef;
            background: #fff;
            box-shadow: 0 24px 60px rgba(18,18,18,.16);
            display: none;
        }
        .app-notify-fab.is-open .app-notify-panel { display: flex; flex-direction: column; }
        .app-notify-head {
            padding: 16px 18px;
            border-bottom: 1px solid #f1eff3;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .app-notify-title {
            font-size: 15px;
            font-weight: 800;
            color: #121212;
        }
        .app-notify-sub {
            margin-top: 3px;
            font-size: 12px;
            color: #8a8a8a;
        }
        .app-notify-readall {
            padding: 8px 10px;
            border-radius: 10px;
            border: 1px solid #e1dee3;
            background: #fff;
            color: #666;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .app-notify-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .app-notify-push-btn {
            padding: 8px 10px;
            border-radius: 10px;
            border: 1px solid #e1dee3;
            background: #fff;
            color: #60308c;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .app-notify-push-btn.is-enabled {
            border-color: #469d89;
            color: #469d89;
            background: rgba(70, 157, 137, 0.08);
        }
        .app-notify-list {
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            padding: 10px;
            gap: 8px;
        }
        .app-notify-item {
            width: 100%;
            text-align: left;
            border: 1px solid #eee9f0;
            border-radius: 14px;
            padding: 12px 13px;
            background: #fff;
            transition: all .16s ease;
        }
        .app-notify-item:hover {
            border-color: #fdba74;
            background: #fffaf5;
        }
        .app-notify-item.is-unread {
            border-color: #fed7aa;
            background: #fff7ed;
        }
        .app-notify-item-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 6px;
        }
        .app-notify-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 8px;
            border-radius: 999px;
            background: #f8fafc;
            color: #475569;
            font-size: 11px;
            font-weight: 800;
            text-transform: capitalize;
        }
        .app-notify-time {
            font-size: 11px;
            color: #8a8a8a;
            white-space: nowrap;
        }
        .app-notify-item-title {
            font-size: 13px;
            font-weight: 800;
            color: #121212;
            line-height: 1.35;
        }
        .app-notify-item-copy {
            margin-top: 4px;
            font-size: 12px;
            line-height: 1.5;
            color: #666;
        }
        .app-notify-item-detail {
            margin-top: 6px;
            font-size: 11px;
            color: #8a8a8a;
        }
        .app-notify-empty {
            padding: 26px 20px;
            text-align: center;
            color: #8a8a8a;
            font-size: 13px;
        }
        @media (max-width: 768px) {
            .app-notify-fab {
                right: 14px;
                top: 50%;
                bottom: auto;
                transform: translateY(-50%);
            }
            .app-notify-toggle {
                width: 40px;
                height: 40px;
                border-radius: 12px;
                font-size: 16px;
            }
            .app-notify-panel {
                right: 48px;
                top: 50%;
                bottom: auto;
                transform: translateY(-50%);
                width: min(340px, calc(100vw - 68px));
            }
        }
        img, svg { display: block; max-width: 100%; }
        h1, h2, h3, h4, h5, h6, p { margin: 0; }
        a { text-decoration: none; color: inherit; }
        button { background: none; border: none; cursor: pointer; font-family: inherit; }
        .flex-row { display: flex; flex-direction: row; align-items: center; }
        .flex-col { display: flex; flex-direction: column; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-2 { gap: 8px; }
        .gap-3 { gap: 12px; }
        .gap-4 { gap: 16px; }
        .text-sm { font-size: 14px; }
        .text-xs { font-size: 12px; }
        .font-medium { font-weight: 500; }
        .font-semibold { font-weight: 600; }
        .text-gray { color: var(--color-text-secondary); }
        .container { display: flex; width: 100%; max-width: 1440px; margin: 0 auto; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #e1dee3; border-radius: 3px; }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 256px;
            flex-shrink: 0;
            border-right: 1px solid #e1dee3;
            padding: 20px;
            display: flex;
            flex-direction: column;
            background-color: #fcfcfc;
            height: 100vh;
            position: sticky;
            top: 0;
            overflow-y: auto;
        }
        .sidebar-header { margin-bottom: 20px; }
        .logo-container { display: flex; align-items: center; gap: 8px; margin-bottom: 20px; }
        .logo-icon { width: 32px; height: 32px; border-radius: 20px; overflow: hidden; }
        .logo-img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .logo-text { font-weight: 700; font-size: 16px; color: #121212; flex-grow: 1; }
        .collapse-icon { cursor: pointer; }
        .sidebar-accent {
            width: 100%; height: 1px;
            background: linear-gradient(90deg, transparent, #fe5f04, transparent);
            animation: shimmer 3s ease-in-out infinite;
            margin: 12px 0;
        }
        @keyframes shimmer {
            0%, 100% { opacity: 0.3; }
            50% { opacity: 0.8; }
        }
        .accent-line { display: none; }
        .accent-dots { display: none; }
        .search-placeholder { flex-grow: 1; color: #9e9e9e; font-size: 14px; }
        .shortcut-hint { display: flex; align-items: center; gap: 4px; font-size: 12px; color: #121212; }
        .sidebar-nav { flex-grow: 1; display: flex; flex-direction: column; gap: 24px; }
        .nav-section { display: flex; flex-direction: column; gap: 8px; }
        .nav-title { font-size: 12px; color: #8e8e8e; font-weight: 600; margin-bottom: 4px; letter-spacing: 0.5px; }
        .section-header { display: flex; justify-content: space-between; align-items: center; }
        .nav-items { display: flex; flex-direction: column; gap: 2px; }
        .nav-item {
            display: flex; align-items: center; height: 37px;
            cursor: pointer; position: relative; text-decoration: none;
        }
        .nav-item.active .nav-content { background-color: #f0f0f0; border-radius: 20px; }
        .active-indicator {
            position: absolute; left: -20px; width: 4px; height: 24px;
            background-color: #fe5f04; border-radius: 0 4px 4px 0;
        }
        .nav-content {
            display: flex; align-items: center; gap: 8px;
            padding: 0 12px; width: 100%; height: 100%;
            color: #2e2e2e; font-size: 14px; font-weight: 500;
        }
        .nav-content:hover { background-color: #f8f8f8; border-radius: 20px; }
        .chevron { margin-left: auto; }
        .shortcut-icon {
            width: 20px; height: 20px; background-color: #f0f0f0;
            border-radius: 6px; display: flex; align-items: center;
            justify-content: center; font-size: 12px;
        }
        .shortcut-text { display: flex; align-items: center; justify-content: space-between; flex-grow: 1; }
        /* ===== SIDEBAR FOOTER & ACTIONS ===== */
        .sidebar-footer {
            margin-top: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding-top: 16px;
            border-top: 1px dashed rgba(225, 222, 227, 0.7);
        }

        /* Support Card */
        .support-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            background: linear-gradient(135deg, #ffffff 0%, #fafafa 100%);
            border: 1px solid rgba(225, 222, 227, 0.8);
            border-radius: 12px;
            color: #2e2e2e;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.01);
            text-decoration: none;
        }
        .support-card:hover {
            background: linear-gradient(135deg, rgba(254, 95, 4, 0.04) 0%, rgba(254, 95, 4, 0.01) 100%);
            border-color: rgba(254, 95, 4, 0.3);
            box-shadow: 0 4px 12px rgba(254, 95, 4, 0.08);
            transform: translateY(-1px);
        }
        .support-card.active {
            background: linear-gradient(135deg, rgba(254, 95, 4, 0.08) 0%, rgba(254, 95, 4, 0.02) 100%);
            border-color: rgba(254, 95, 4, 0.4);
            color: #fe5f04;
            box-shadow: 0 4px 12px rgba(254, 95, 4, 0.08);
        }
        .support-icon-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: rgba(254, 95, 4, 0.08);
            color: #fe5f04;
            transition: all 0.25s ease;
            flex-shrink: 0;
        }
        .support-card:hover .support-icon-wrapper,
        .support-card.active .support-icon-wrapper {
            background: #fe5f04;
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(254, 95, 4, 0.3);
        }

        /* User Profile Card */
        .user-profile-card {
            background: linear-gradient(135deg, #ffffff 0%, #fafafa 100%);
            border: 1px solid rgba(225, 222, 227, 0.8);
            border-radius: 16px;
            padding: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
            display: flex;
            flex-direction: column;
            gap: 10px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .user-profile-card:hover {
            border-color: rgba(96, 48, 140, 0.2);
            box-shadow: 0 6px 18px rgba(96, 48, 140, 0.05);
        }
        .user-profile-details {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-info {
            display: flex;
            flex-direction: column;
            flex-grow: 1;
            min-width: 0;
        }
        .user-name {
            font-size: 13.5px;
            font-weight: 700;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.3;
        }
        .user-role-badge {
            font-size: 10px;
            color: #60308c;
            background: rgba(96, 48, 140, 0.06);
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-block;
            margin-top: 3px;
            width: fit-content;
            border: 1px solid rgba(96, 48, 140, 0.1);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }
        .user-avatar-v {
            position: relative;
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, #60308c, #8e44ad);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 15px;
            font-weight: 800;
            box-shadow: 0 4px 10px rgba(96, 48, 140, 0.25);
            flex-shrink: 0;
            transition: transform 0.25s ease;
        }
        .user-profile-card:hover .user-avatar-v {
            transform: scale(1.05);
        }
        .user-status-dot {
            position: absolute;
            bottom: -1px;
            right: -1px;
            width: 9px;
            height: 9px;
            background-color: #469d89;
            border: 2px solid #ffffff;
            border-radius: 50%;
        }
        .user-profile-actions {
            display: flex;
            border-top: 1px dashed rgba(225, 222, 227, 0.7);
            padding-top: 8px;
        }
        .profile-action-btn {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .logout-btn {
            color: #ff5a55;
            background: rgba(255, 90, 85, 0.04);
            border: 1px solid rgba(255, 90, 85, 0.15);
        }
        .logout-btn:hover {
            color: #ffffff;
            background: #ff5a55;
            box-shadow: 0 4px 12px rgba(255, 90, 85, 0.25);
            border-color: #ff5a55;
        }


        .submenu {
    display: none;
    padding-left: 40px;
    transition: max-height 0.3s ease;
}

.submenu.show {
    display: block;
}

.submenu-item {
    display: block;
    padding: 8px 0;
    color: #aaa;
    text-decoration: none;
    font-size: 14px;
    transition: max-height 0.3s ease;
}

.submenu-item.active {
    color: #ff7c30;
    font-weight: 600;
}

.has-dropdown .chevron {
    transition: transform 0.3s ease;
}

/* =========================================================
   GLOBAL SELECT2 MODERN CRM THEME STYLES
   ========================================================= */
.select2-container {
    width: 100% !important;
    max-width: 100%;
}
.select2-container--open {
    z-index: 999999 !important;
}

/* Single Select */
.select2-container--default .select2-selection--single {
    min-height: 40px;
    height: auto;
    border: 1px solid #e1dee3;
    border-radius: 10px;
    background-color: #faf7f4;
    transition: all .15s ease;
    display: flex;
    align-items: center;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: #121212;
    font-size: 13px;
    font-weight: 500;
    line-height: 38px;
    padding-left: 12px;
    padding-right: 32px;
}
.select2-container--default .select2-selection--single .select2-selection__placeholder {
    color: #9e9e9e;
    font-size: 13px;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 38px;
    right: 8px;
    top: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
.select2-container--default .select2-selection--single .select2-selection__arrow b {
    border-color: #7c7c7c transparent transparent transparent;
    border-width: 5px 4px 0 4px;
}
.select2-container--default.select2-container--open .select2-selection--single .select2-selection__arrow b {
    border-color: transparent transparent #fe5f04 transparent;
    border-width: 0 4px 5px 4px;
}
.select2-container--default .select2-selection--single .select2-selection__clear {
    color: #9e9e9e;
    font-size: 16px;
    font-weight: bold;
    position: absolute !important;
    right: 26px !important;
    top: 50% !important;
    transform: translateY(-50%) !important;
    float: none !important;
    margin: 0 !important;
    z-index: 2;
}
.select2-container--default .select2-selection--single .select2-selection__clear:hover {
    color: #fe5f04;
}

/* Focus & Open States */
.select2-container--default.select2-container--focus .select2-selection--single,
.select2-container--default.select2-container--open .select2-selection--single {
    border-color: #fe5f04 !important;
    background-color: #fff !important;
    box-shadow: 0 0 0 3px rgba(254, 95, 4, 0.12) !important;
    outline: none;
}

/* Multiple Select */
.select2-container--default .select2-selection--multiple {
    min-height: 40px;
    border: 1px solid #e1dee3;
    border-radius: 10px;
    background-color: #faf7f4;
    padding: 3px 6px;
    transition: all .15s ease;
}
.select2-container--default.select2-container--focus .select2-selection--multiple,
.select2-container--default.select2-container--open .select2-selection--multiple {
    border-color: #fe5f04 !important;
    background-color: #fff !important;
    box-shadow: 0 0 0 3px rgba(254, 95, 4, 0.12) !important;
}
.select2-container--default .select2-selection--multiple .select2-selection__choice {
    background-color: #fff2ea;
    border: 1px solid #fed7aa;
    color: #c2410c;
    border-radius: 8px;
    padding: 3px 10px;
    font-size: 12px;
    font-weight: 700;
    margin: 3px 4px 3px 0;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    color: #ea580c;
    margin-right: 4px;
    font-weight: bold;
    border: none;
    background: transparent;
    padding: 0;
    cursor: pointer;
}
.select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: #9a3412;
}

/* Dropdown Menu */
.select2-dropdown {
    border: 1px solid #e1dee3 !important;
    border-radius: 12px !important;
    overflow: hidden;
    box-shadow: 0 14px 30px rgba(18, 18, 18, 0.12) !important;
    background-color: #fff;
}
.select2-search--dropdown {
    padding: 8px 10px;
    background: #faf8fb;
    border-bottom: 1px solid #f1eef2;
}
.select2-search--dropdown .select2-search__field {
    border: 1px solid #e1dee3 !important;
    border-radius: 8px !important;
    padding: 7px 10px !important;
    font-size: 13px !important;
    outline: none !important;
    background: #fff !important;
    width: 100% !important;
    box-sizing: border-box !important;
}
.select2-search--dropdown .select2-search__field:focus {
    border-color: #fe5f04 !important;
    box-shadow: 0 0 0 2px rgba(254, 95, 4, 0.12) !important;
}
.select2-results__options {
    max-height: 240px;
    overflow-y: auto;
    padding: 4px 0;
}
.select2-results__option {
    font-size: 13px;
    padding: 8px 14px;
    color: #2e2e2e;
}
.select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
    background: linear-gradient(135deg, #fe5f04, #ff7c30) !important;
    color: #fff !important;
}
.select2-container--default .select2-results__option--selected {
    background-color: #fff7f2 !important;
    color: #fe5f04 !important;
    font-weight: 700;
}
.select2-container--default .select2-results__option[aria-disabled="true"] {
    color: #b0b0b0;
}

/* ── Universal Table Action Dropdown Styles & Overflow Fix ── */
.crm-table-dropdown,
.eob-table-dropdown,
.payroll-table-dropdown,
.table-dropdown,
details.action-dropdown,
details[class*="table-dropdown"] {
    position: relative;
    display: inline-block;
}
.crm-table-dropdown summary,
.eob-table-dropdown summary,
.payroll-table-dropdown summary,
.table-dropdown summary,
details.action-dropdown summary,
details[class*="table-dropdown"] summary {
    list-style: none;
    outline: none;
    cursor: pointer;
}
.crm-table-dropdown summary::-webkit-details-marker,
.eob-table-dropdown summary::-webkit-details-marker,
.payroll-table-dropdown summary::-webkit-details-marker,
.table-dropdown summary::-webkit-details-marker,
details.action-dropdown summary::-webkit-details-marker,
details[class*="table-dropdown"] summary::-webkit-details-marker {
    display: none;
}

.crm-table-dropdown[open],
.eob-table-dropdown[open],
.payroll-table-dropdown[open],
.table-dropdown[open],
details.action-dropdown[open],
details[class*="table-dropdown"][open] {
    z-index: 1050 !important;
}

.crm-table-dropdown-menu,
.eob-table-dropdown-menu,
.payroll-table-dropdown-menu,
.table-dropdown-menu,
details[open] > div[class*="dropdown-menu"] {
    position: absolute;
    right: 0;
    top: calc(100% + 6px);
    min-width: 150px;
    padding: 6px;
    border-radius: 12px;
    border: 1px solid #ece7ec;
    background: #ffffff;
    box-shadow: 0 16px 40px rgba(18, 18, 18, 0.18), 0 4px 12px rgba(0, 0, 0, 0.08);
    z-index: 99999 !important;
    display: flex;
    flex-direction: column;
    gap: 4px;
    text-align: left;
}

/* Dropup orientation when space below is tight */
.crm-table-dropdown.dropup .crm-table-dropdown-menu,
.eob-table-dropdown.dropup .eob-table-dropdown-menu,
.payroll-table-dropdown.dropup .payroll-table-dropdown-menu,
.table-dropdown.dropup .table-dropdown-menu,
details[open].dropup > div[class*="dropdown-menu"] {
    top: auto !important;
    bottom: calc(100% + 6px) !important;
    box-shadow: 0 -16px 40px rgba(18, 18, 18, 0.18), 0 -4px 12px rgba(0, 0, 0, 0.08) !important;
}

/* Ensure table cards never clip dropdown menus and maintain a spacious default height */
.crm-table-card,
.eob-table-card,
.payroll-table-card,
.task-table-card,
.pa-table-card,
.ovp-table-card,
.cu-table-card,
.usr-table-card,
.lpd-table-card,
.ld-table-card,
.prd-table-card,
.table-card,
.prj-table-card,
.smm-table-card,
.al-table-card,
.rec-rem-table-card,
[class*="table-card"] {
    overflow: visible !important;
    min-height: 480px;
}

/* Safe min-height & overflow for all table wrappers so single-row tables never clip dropdowns */
.crm-table-wrap,
.eob-table-wrap,
.payroll-table-wrap,
.table-wrap,
.hk-table-wrap,
.eob-list-wrap,
.task-table-wrap,
.umap-table-wrap,
.map-table-wrap,
.att-table-wrap,
.lpd-table-wrap,
.st-table-wrap,
.ds-table-wrap,
.tlop-table-wrap,
.al-table-wrap,
.prj-table-wrap,
.pjd-table-wrap,
.pa-table-wrap,
.ovp-table-wrap,
.pm-table-wrap,
.pts-table-wrap,
.rec-rem-table-wrap,
.fields-table-scroll,
.fields-table-wrap,
.table-responsive,
[class*="table-wrap"],
[class*="table-responsive"],
[class*="table-container"],
.table-container {
    min-height: 420px;
}

/* Ensure open dropdowns and their parent row/cells are properly elevated within the table */
details.crm-table-dropdown[open],
details.eob-table-dropdown[open],
details.payroll-table-dropdown[open],
details[class*="table-dropdown"][open],
details.action-dropdown[open],
details[open] > summary {
    position: relative;
    z-index: 60;
}

details[open] > div[class*="dropdown-menu"],
.crm-table-dropdown-menu,
.eob-table-dropdown-menu,
.payroll-table-dropdown-menu,
.table-dropdown-menu {
    z-index: 70;
}

tr:has(details[open]),
td:has(details[open]) {
    position: relative;
    z-index: 60;
}

/* Ensure table content and page bodies have safe spacing so floating FABs never cover action buttons */
.eob-body,
.crm-page-body,
.att-page,
.ld-body,
.task-page,
.al-page,
.prj-page,
.cmp-page,
.usr-page,
.main-content,
.main-content-scroll,
main {
    {{--  padding-bottom: 90px !important;  --}}
}

/* Safe right padding on table Actions column */
table th:last-child,
table td:last-child,
.crm-table th:last-child,
.crm-table td:last-child,
.eob-list-table th:last-child,
.eob-list-table td:last-child,
.ld-tbl th:last-child,
.ld-tbl td:last-child {
    padding-right: 24px !important;
}

/* On small screens, keep horizontal scroll with safe padding */
@media (max-width: 991px) {
    .crm-table-wrap,
    .eob-table-wrap,
    .payroll-table-wrap,
    .table-wrap,
    .hk-table-wrap,
    .eob-list-wrap,
    .task-table-wrap,
    .umap-table-wrap,
    .map-table-wrap,
    .att-table-wrap,
    .lpd-table-wrap,
    .st-table-wrap,
    .ds-table-wrap,
    .tlop-table-wrap,
    .al-table-wrap,
    .prj-table-wrap,
    .pjd-table-wrap,
    .pa-table-wrap,
    .ovp-table-wrap,
    .pm-table-wrap,
    .pts-table-wrap,
    .rec-rem-table-wrap,
    .fields-table-scroll,
    .fields-table-wrap,
    .table-responsive,
    [class*="table-wrap"],
    [class*="table-responsive"],
    [class*="table-container"],
    .table-container {
        overflow-x: auto;
        padding-bottom: 90px;
    }
}

.has-dropdown.open .chevron {
    transform: rotate(90deg);
}

        .module-fab {
            position: fixed;
            right: 20px;
            bottom: 20px;
            z-index: 1200;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 0;
            color: #fff;
            background: linear-gradient(135deg, #fe5f04 0%, #ff8c3a 100%);
            box-shadow: 0 10px 24px rgba(254, 95, 4, 0.28);
            transition: transform .2s ease, box-shadow .2s ease;
            animation: moduleFabFloat 2.6s ease-in-out infinite;
        }
        .module-fab:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 14px 28px rgba(254, 95, 4, 0.35);
        }
        .module-fab:focus-visible {
            outline: 2px solid rgba(254, 95, 4, 0.3);
            outline-offset: 3px;
        }
        .module-fab__pulse {
            position: absolute;
            inset: -5px;
            border-radius: 50%;
            border: 1px solid rgba(254, 95, 4, 0.28);
            animation: moduleFabPulse 2.6s ease-out infinite;
        }
        .module-fab__icon {
            position: relative;
            z-index: 1;
            font-size: 18px;
        }
        .module-overlay {
            position: fixed;
            inset: 0;
            z-index: 100000 !important;
            background: rgba(18, 18, 18, 0.38);
            opacity: 0;
            pointer-events: none;
            transition: opacity .24s ease;
        }
        .module-overlay.is-open {
            opacity: 1;
            pointer-events: auto;
        }
        .module-panel {
            position: fixed;
            top: 0;
            right: 0;
            z-index: 100001 !important;
            width: min(380px, calc(100vw - 20px));
            height: 100vh;
            padding: 20px 20px 28px 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            background: #ffffff;
            border-left: 1px solid #e2e8f0;
            box-shadow: -20px 0 50px rgba(15, 23, 42, 0.12);
            transform: translateX(108%);
            transition: transform .3s cubic-bezier(.16, 1, .3, 1);
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: rgba(254, 95, 4, 0.2) transparent;
        }
        .module-panel::-webkit-scrollbar {
            width: 4px;
        }
        .module-panel::-webkit-scrollbar-thumb {
            background: rgba(254, 95, 4, 0.2);
            border-radius: 8px;
        }
        .module-panel.is-open {
            transform: translateX(0);
        }
        .module-panel__header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f1f5f9;
        }
        .module-panel__eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            background: linear-gradient(135deg, rgba(254, 95, 4, 0.12), rgba(254, 124, 48, 0.12));
            color: #d94600;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .module-panel__title {
            margin-top: 6px;
            font-size: 19px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }
        .module-panel__text {
            margin-top: 3px;
            color: #64748b;
            font-size: 12px;
            line-height: 1.4;
        }
        .module-panel__close {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #f8fafc;
            color: #64748b;
            border: 1px solid #e2e8f0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            transition: all .2s ease;
            cursor: pointer;
            flex-shrink: 0;
        }
        .module-panel__close:hover {
            transform: rotate(90deg);
            background: #fee2e2;
            color: #dc2626;
            border-color: #fecaca;
        }
        .module-grid {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .module-card {
            position: relative;
            padding: 12px 14px;
            border-radius: 14px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
            transition: all .22s cubic-bezier(.16, 1, .3, 1);
        }
        .module-card:hover {
            transform: translateX(4px);
            box-shadow: 0 10px 24px -4px rgba(15, 23, 42, 0.08);
            background: #ffffff;
        }
        .module-card__icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: #ffffff;
            flex-shrink: 0;
            transition: transform .22s ease;
        }
        .module-card:hover .module-card__icon {
            transform: scale(1.06);
        }
        .module-card__body {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
            flex: 1;
        }
        .module-card__title {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
            transition: color .2s ease;
        }
        .module-card__desc {
            font-size: 12px;
            line-height: 1.35;
            color: #64748b;
        }
        .module-card__arrow {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: #f8fafc;
            color: #94a3b8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            flex-shrink: 0;
            transition: all .2s ease;
            border: 1px solid #e2e8f0;
        }
        .module-card:hover .module-card__arrow {
            transform: translateX(3px);
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }

        /* Specific module colors & glow effects */
        .module-card--crm .module-card__icon {
            background: linear-gradient(135deg, #0d9488 0%, #14b8a6 100%);
            box-shadow: 0 6px 16px rgba(13, 148, 136, 0.28);
        }
        .module-card--crm:hover {
            border-color: #0d9488;
        }
        .module-card--crm:hover .module-card__title {
            color: #0d9488;
        }

        .module-card--hrms .module-card__icon {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.28);
        }
        .module-card--hrms:hover {
            border-color: #6366f1;
        }
        .module-card--hrms:hover .module-card__title {
            color: #6366f1;
        }

        .module-card--production .module-card__icon,
        .module-card--projects .module-card__icon {
            background: linear-gradient(135deg, #fe5f04 0%, #ff8c42 100%);
            box-shadow: 0 6px 16px rgba(254, 95, 4, 0.28);
        }
        .module-card--production:hover,
        .module-card--projects:hover {
            border-color: #fe5f04;
        }
        .module-card--production:hover .module-card__title,
        .module-card--projects:hover .module-card__title {
            color: #fe5f04;
        }

        .module-card--cst .module-card__icon {
            background: linear-gradient(135deg, #ec4899 0%, #f43f5e 100%);
            box-shadow: 0 6px 16px rgba(236, 72, 153, 0.28);
        }
        .module-card--cst:hover {
            border-color: #ec4899;
        }
        .module-card--cst:hover .module-card__title {
            color: #ec4899;
        }

        .module-card--accounts .module-card__icon {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            box-shadow: 0 6px 16px rgba(5, 150, 105, 0.28);
        }
        .module-card--accounts:hover {
            border-color: #059669;
        }
        .module-card--accounts:hover .module-card__title {
            color: #059669;
        }
        @keyframes moduleFabFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }
        @keyframes moduleFabPulse {
            0% {
                opacity: .55;
                transform: scale(.88);
            }
            70% {
                opacity: 0;
                transform: scale(1.2);
            }
            100% {
                opacity: 0;
                transform: scale(1.2);
            }
        }
        @media (max-width: 768px) {
            .main-content-scroll {
                padding: 0 18px 24px 18px;
            }
            .module-panel {
                width: min(100vw, 100%);
                padding: 16px 14px 20px;
            }
            .module-fab {
                right: 14px;
                bottom: 14px;
                width: 40px;
                height: 40px;
            }
            .module-fab .module-fab__icon {
                font-size: 16px;
            }
        }

    </style>
    @stack('styles')
    <!-- ApexCharts CDN -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
</head>
<body>
    @php
        $notificationUser = auth()->user();
        $notificationItems = collect();
        $notificationUnreadCount = 0;

        if ($notificationUser && \Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            $branchNotifData = \App\Services\NotificationService::getBranchFilteredNotifications($notificationUser, 8);
            $notificationItems = $branchNotifData['items'];
            $notificationUnreadCount = $branchNotifData['unread_count'];
        }
    @endphp

    @include('layouts.sidebar')

    <main>

        @yield('content')
    </main>

    @if($notificationUser && \Illuminate\Support\Facades\Schema::hasTable('notifications'))
        <div class="app-notify-fab" id="appNotifyFab">
            <button type="button" class="app-notify-toggle" id="appNotifyToggle" aria-label="Open notifications" aria-expanded="false">
                <i class="bi bi-bell-fill"></i>
                @if($notificationUnreadCount > 0)
                    <span class="app-notify-badge">{{ $notificationUnreadCount > 99 ? '99+' : $notificationUnreadCount }}</span>
                @endif
            </button>

            <div class="app-notify-panel" id="appNotifyPanel">
                <div class="app-notify-head">
                    <div>
                        <div class="app-notify-title">Notifications</div>
                        <div class="app-notify-sub">{{ $notificationUnreadCount }} unread update{{ $notificationUnreadCount === 1 ? '' : 's' }}</div>
                    </div>
                    <div class="app-notify-actions">
                        <button type="button" class="app-notify-push-btn" id="appPushToggleBtn" style="display: none;" title="Enable or disable browser push notifications">
                            <i class="bi bi-bell"></i>
                            <span id="appPushToggleLabel">Enable Push</span>
                        </button>
                        @if($notificationUnreadCount > 0)
                            <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                                @csrf
                                <button type="submit" class="app-notify-readall">Mark all read</button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="app-notify-list">
                    @forelse($notificationItems as $notification)
                        @php
                            $data = $notification->data ?? [];
                            $isUnread = $notification->read_at === null;
                        @endphp
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button type="submit" class="app-notify-item {{ $isUnread ? 'is-unread' : '' }}">
                                <div class="app-notify-item-top">
                                    <span class="app-notify-chip">
                                        <i class="bi {{ ($data['request_type'] ?? '') === 'permission' ? 'bi-clock-history' : 'bi-calendar-check' }}"></i>
                                        {{ $data['request_type'] ?? 'update' }}
                                    </span>
                                    <span class="app-notify-time">{{ $notification->created_at?->diffForHumans() }}</span>
                                </div>
                                <div class="app-notify-item-title">{{ $data['title'] ?? 'HRMS Notification' }}</div>
                                <div class="app-notify-item-copy">{{ $data['message'] ?? 'You have a new update.' }}</div>
                                @if(!empty($data['detail']))
                                    <div class="app-notify-item-detail">{{ $data['detail'] }}</div>
                                @endif
                            </button>
                        </form>
                    @empty
                        <div class="app-notify-empty">No notifications yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @include('layouts.module_sidebar')

     <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
     <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    @stack('scripts')
    <script>

    window.initSelect2 = function(scope) {
        if (!window.jQuery || !window.jQuery.fn.select2) return;

        var $context = scope ? $(scope) : $(document);
        var $selects;

        if ($context.is('select')) {
            $selects = $context;
        } else {
            $selects = $context.find('form select, select.select2, select.form-select, select.form-control');
        }

        $selects.each(function() {
            var $select = $(this);

            if ($select.hasClass('no-select2') ||
                $select.data('no-select2') !== undefined ||
                $select.hasClass('swal2-select') ||
                $select.hasClass('select2-hidden-accessible')) {
                return;
            }

            var $modal = $select.closest('.modal, [role="dialog"], .pp-modal, .cu-modal, .exp-modal, .holiday-modal, .ts-modal, .att-modal, .eob-modal, .modal-dialog');
            var placeholder = $select.data('placeholder') || $select.attr('placeholder') || '';
            if (!placeholder && $select.find('option[value=""]').length > 0) {
                placeholder = $select.find('option[value=""]').first().text() || 'Select an option';
            }

            var allowClear = Boolean($select.find('option[value=""]').length > 0 || $select.prop('multiple'));
            if ($select.data('allow-clear') !== undefined) {
                allowClear = Boolean($select.data('allow-clear') === true || $select.data('allow-clear') === 'true');
            }

            var config = {
                width: '100%',
                allowClear: allowClear
            };

            if (placeholder) {
                config.placeholder = placeholder;
            }

            if ($modal.length > 0) {
                config.dropdownParent = $modal;
            }

            $select.select2(config);
        });
    };

    $(document).ready(function() {
        window.initSelect2();

        // Re-initialize Select2 when Bootstrap modals are opened
        $(document).on('shown.bs.modal', function(e) {
            window.initSelect2(e.target);
        });

        // Observer for custom modals/dynamic elements toggling display
        if (window.MutationObserver) {
            var select2Observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'attributes' && (mutation.attributeName === 'style' || mutation.attributeName === 'class')) {
                        var target = mutation.target;
                        if ($(target).is('.modal, [role="dialog"], .cu-modal, .pp-modal, .exp-modal, .holiday-modal, .ts-modal, .att-modal, .eob-modal') && $(target).is(':visible')) {
                            window.initSelect2(target);
                        }
                    }
                });
            });

            select2Observer.observe(document.body, {
                attributes: true,
                subtree: true,
                attributeFilter: ['style', 'class']
            });
        }
    });

function toggleDropdown(element) {
    const submenu = element.nextElementSibling;

    // Close if already open (THIS WAS MISSING 🔥)
    if (submenu.classList.contains('show')) {
        submenu.classList.remove('show');
        element.classList.remove('open');
        return;
    }

    // Close all other dropdowns
    document.querySelectorAll('.submenu').forEach(menu => {
        menu.classList.remove('show');
    });

    document.querySelectorAll('.has-dropdown').forEach(item => {
        item.classList.remove('open');
    });

    // Open current
    submenu.classList.add('show');
    element.classList.add('open');
}

(function () {
    const notifyFab = document.getElementById('appNotifyFab');
    const notifyToggle = document.getElementById('appNotifyToggle');
    const notifyPanel = document.getElementById('appNotifyPanel');

    if (!notifyFab || !notifyToggle || !notifyPanel) {
        return;
    }

    notifyToggle.addEventListener('click', function () {
        const isOpen = notifyFab.classList.toggle('is-open');
        notifyToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    document.addEventListener('click', function (event) {
        if (!notifyFab.contains(event.target)) {
            notifyFab.classList.remove('is-open');
            notifyToggle.setAttribute('aria-expanded', 'false');
        }
    });
})();

(function () {
    const moduleFab = document.getElementById('moduleFab');
    const modulePanel = document.getElementById('modulePanel');
    const moduleOverlay = document.getElementById('moduleOverlay');
    const moduleClose = document.getElementById('moduleClose');

    if (!moduleFab || !modulePanel || !moduleOverlay || !moduleClose) {
        return;
    }

    function setModulePanelState(isOpen) {
        moduleFab.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        modulePanel.classList.toggle('is-open', isOpen);
        moduleOverlay.classList.toggle('is-open', isOpen);
        document.body.style.overflow = isOpen ? 'hidden' : '';
    }

    moduleFab.addEventListener('click', function () {
        const isOpen = moduleFab.getAttribute('aria-expanded') === 'true';
        setModulePanelState(!isOpen);
    });

    moduleClose.addEventListener('click', function () {
        setModulePanelState(false);
    });

    moduleOverlay.addEventListener('click', function () {
        setModulePanelState(false);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setModulePanelState(false);
        }
    });
})();

// ── Universal Table Action Dropdown Handler ──
(function() {
    function getDropdownSelector() {
        return 'details.crm-table-dropdown, details.eob-table-dropdown, details.payroll-table-dropdown, details.table-dropdown, details.action-dropdown, details[class*="table-dropdown"]';
    }

    function getOpenTableDropdowns() {
        return document.querySelectorAll(getDropdownSelector() + '[open]');
    }

    function positionDropdown(details) {
        if (!details.open) return;

        const trigger = details.querySelector('summary') || details;
        const menu = details.querySelector('div[class*="dropdown-menu"], .crm-table-dropdown-menu, .eob-table-dropdown-menu, .payroll-table-dropdown-menu, .table-dropdown-menu');
        if (!menu) return;

        // Elevate parent table elements and ensure overflow is visible on cards
        const td = details.closest('td');
        const tr = details.closest('tr');
        const tbody = details.closest('tbody');
        const table = details.closest('table');
        const card = details.closest('[class*="table-card"], [class*="card"]');
        const wrap = details.closest('[class*="table-wrap"], [class*="table-responsive"], .table-responsive') || (table ? table.parentElement : null);

        if (td) { td.style.position = 'relative'; td.style.zIndex = '60'; }
        if (tr) { tr.style.position = 'relative'; tr.style.zIndex = '60'; }
        if (tbody) { tbody.style.position = 'relative'; tbody.style.zIndex = '60'; }
        if (table) { table.style.position = 'relative'; table.style.zIndex = '60'; }
        if (card) { card.style.overflow = 'visible'; }
        if (wrap) { wrap.style.minHeight = '420px'; }

        const triggerRect = trigger.getBoundingClientRect();
        const menuHeight = menu.offsetHeight || 180;
        const spaceBelowViewport = window.innerHeight - triggerRect.bottom;
        const spaceAboveViewport = triggerRect.top;

        // If space below in viewport is tight, flip up
        if (spaceBelowViewport < menuHeight + 20 && spaceAboveViewport > menuHeight + 20) {
            details.classList.add('dropup');
        } else {
            details.classList.remove('dropup');
        }
    }

    // Single document click handler to coordinate all details dropdowns
    document.addEventListener('click', function(event) {
        const clickedSummary = event.target.closest(getDropdownSelector() + ' > summary');
        const clickedDetails = clickedSummary ? clickedSummary.closest('details') : event.target.closest(getDropdownSelector());

        // Close every OTHER open dropdown
        getOpenTableDropdowns().forEach(function(openDetails) {
            if (openDetails !== clickedDetails) {
                openDetails.removeAttribute('open');
                openDetails.classList.remove('dropup');
                const td = openDetails.closest('td');
                const tr = openDetails.closest('tr');
                if (td) { td.style.position = ''; td.style.zIndex = ''; }
                if (tr) { tr.style.position = ''; tr.style.zIndex = ''; }
            }
        });

        // If clicking an action item/button/link inside the menu, close it
        const clickedAction = event.target.closest('.crm-table-dropdown-item, .eob-table-dropdown-item, .payroll-table-dropdown-item, [class*="dropdown-item"], a, button');
        if (clickedAction && clickedDetails && !clickedSummary) {
            setTimeout(function() {
                clickedDetails.removeAttribute('open');
                clickedDetails.classList.remove('dropup');
                const td = clickedDetails.closest('td');
                const tr = clickedDetails.closest('tr');
                if (td) { td.style.position = ''; td.style.zIndex = ''; }
                if (tr) { tr.style.position = ''; tr.style.zIndex = ''; }
            }, 120);
        }
    });

    // Listen to toggle event on details
    document.addEventListener('toggle', function(event) {
        const target = event.target;
        if (target && target.matches && target.matches(getDropdownSelector())) {
            if (target.open) {
                // Close any other open details
                getOpenTableDropdowns().forEach(function(openDetails) {
                    if (openDetails !== target) {
                        openDetails.removeAttribute('open');
                        openDetails.classList.remove('dropup');
                        const td = openDetails.closest('td');
                        const tr = openDetails.closest('tr');
                        if (td) { td.style.position = ''; td.style.zIndex = ''; }
                        if (tr) { tr.style.position = ''; tr.style.zIndex = ''; }
                    }
                });
                positionDropdown(target);
            } else {
                target.classList.remove('dropup');
                const td = target.closest('td');
                const tr = target.closest('tr');
                if (td) { td.style.position = ''; td.style.zIndex = ''; }
                if (tr) { tr.style.position = ''; tr.style.zIndex = ''; }
            }
        }
    }, true);

    // Escape key to close any open dropdown
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            getOpenTableDropdowns().forEach(function(openDetails) {
                openDetails.removeAttribute('open');
                openDetails.classList.remove('dropup');
                const td = openDetails.closest('td');
                const tr = openDetails.closest('tr');
                if (td) { td.style.position = ''; td.style.zIndex = ''; }
                if (tr) { tr.style.position = ''; tr.style.zIndex = ''; }
            });
        }
    });
})();
    </script>
    @auth
    <script>
    (function () {
        const btn = document.getElementById('appPushToggleBtn');
        const label = document.getElementById('appPushToggleLabel');
        if (!btn || !label || !('serviceWorker' in navigator) || !('PushManager' in window)) {
            return;
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const vapidKeyUrl = @json(route('push.vapid-public-key'));
        const subscribeUrl = @json(route('push.subscribe'));
        const unsubscribeUrl = @json(route('push.unsubscribe'));

        function urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const rawData = window.atob(base64);
            const outputArray = new Uint8Array(rawData.length);
            for (let i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray;
        }

        function setButtonState(isSubscribed) {
            btn.style.display = 'inline-flex';
            btn.classList.toggle('is-enabled', isSubscribed);
            label.textContent = isSubscribed ? 'Push On' : 'Enable Push';
        }

        async function saveSubscriptionToServer(subscription) {
            const subJson = subscription.toJSON();
            const contentEncoding = (PushManager.supportedContentEncodings || ['aesgcm'])[0];

            await fetch(subscribeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    endpoint: subJson.endpoint,
                    keys: subJson.keys,
                    contentEncoding: contentEncoding
                })
            });
        }

        async function syncSubscription(registration) {
            let existing = await registration.pushManager.getSubscription();
            if (!existing && Notification.permission === 'granted') {
                try {
                    const keyRes = await fetch(vapidKeyUrl, { headers: { 'Accept': 'application/json' } });
                    const keyJson = await keyRes.json();
                    if (keyJson.publicKey) {
                        existing = await registration.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: urlBase64ToUint8Array(keyJson.publicKey)
                        });
                    }
                } catch (err) {
                    console.warn('Auto push re-subscribe failed:', err);
                }
            }

            if (existing) {
                await saveSubscriptionToServer(existing).catch(function () {});
                setButtonState(true);
                return existing;
            }
            setButtonState(false);
            return null;
        }

        navigator.serviceWorker.register('/sw.js').then(async function (registration) {
            await syncSubscription(registration);

            btn.addEventListener('click', async function () {
                btn.disabled = true;
                try {
                    const current = await registration.pushManager.getSubscription();
                    if (current) {
                        await fetch(unsubscribeUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ endpoint: current.endpoint })
                        });
                        await current.unsubscribe();
                        setButtonState(false);
                        return;
                    }

                    const permission = await Notification.requestPermission();
                    if (permission !== 'granted') {
                        return;
                    }

                    const keyRes = await fetch(vapidKeyUrl, { headers: { 'Accept': 'application/json' } });
                    const keyJson = await keyRes.json();
                    if (!keyJson.publicKey) {
                        return;
                    }

                    const subscription = await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(keyJson.publicKey)
                    });

                    const subJson = subscription.toJSON();
                    const contentEncoding = (PushManager.supportedContentEncodings || ['aesgcm'])[0];

                    await fetch(subscribeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            endpoint: subJson.endpoint,
                            keys: subJson.keys,
                            contentEncoding: contentEncoding
                        })
                    });

                    setButtonState(true);
                } catch (err) {
                    console.warn('Push subscription error:', err);
                } finally {
                    btn.disabled = false;
                }
            });
        }).catch(function (err) {
            console.warn('Service Worker registration failed:', err);
        });

        // Custom MyAgenci notification chime (Web Audio API)
        let myAgenciAudioCtx = null;
        function ensureMyAgenciAudioCtx() {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return null;
            if (!myAgenciAudioCtx) {
                myAgenciAudioCtx = new AudioCtx();
            }
            if (myAgenciAudioCtx.state === 'suspended') {
                myAgenciAudioCtx.resume().catch(function () {});
            }
            return myAgenciAudioCtx;
        }

        ['click', 'keydown', 'touchstart'].forEach(function (evt) {
            window.addEventListener(evt, ensureMyAgenciAudioCtx, { once: true, passive: true });
        });

        function playMyAgenciNotificationSound() {
            try {
                const ctx = ensureMyAgenciAudioCtx();
                if (!ctx) return;

                const notes = [
                    { freq: 587.33, start: 0.00, dur: 0.14 }, // D5
                    { freq: 739.99, start: 0.11, dur: 0.14 }, // F#5
                    { freq: 880.00, start: 0.22, dur: 0.16 }, // A5
                    { freq: 1174.66, start: 0.34, dur: 0.32 } // D6
                ];

                const now = ctx.currentTime;
                notes.forEach(function (n) {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(n.freq, now + n.start);

                    gain.gain.setValueAtTime(0.001, now + n.start);
                    gain.gain.exponentialRampToValueAtTime(0.18, now + n.start + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + n.start + n.dur);

                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + n.start);
                    osc.stop(now + n.start + n.dur + 0.02);
                });
            } catch (e) {
                console.warn('MyAgenci notification sound skipped:', e);
            }
        }

        window.playMyAgenciNotificationSound = playMyAgenciNotificationSound;

        navigator.serviceWorker.addEventListener('message', function (event) {
            if (event.data && event.data.type === 'MYAGENCI_PUSH_SOUND') {
                playMyAgenciNotificationSound();
            }
        });
    })();
    </script>
    @endauth
</body>
</html>
