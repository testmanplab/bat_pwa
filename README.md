# BAT Meal Booking PWA

A Progressive Web Application for Seamless Meal Booking at British American Tobacco Bangladesh

---

## Table of Contents

1. [Overview](#overview)  
2. [Features](#features)  
3. [Project Modality](#project-modality)  
4. [How It Works](#how-it-works)  
5. [System Architecture](#system-architecture)  
6. [Technology Stack](#technology-stack)  
7. [Brand Colors](#brand-colors)  

---

## Overview

The **BAT Meal Booking PWA** is a secure, cross-platform web application designed to streamline meal booking and management for BAT Bangladesh employees. It integrates with Microsoft Azure AD for Single Sign-On (SSO) and with BAT’s existing Canteenms (Luminous & Gatehouse) systems via REST APIs to validate employee credentials and real-time data synchronisation. By leveraging Progressive Web App technologies—Service Worker for offline caching and Web Push API for notifications—it delivers a native-like experience on ios, Android, Windows, macOS, and Linux.

Key objectives:

- Replace manual canteen queues with an intuitive booking flow  
- Automate wallet deductions, cancellations, and refunds  
- Provide actionable insights via reporting dashboards  
- Enable vendors to manage dispatches and monitor demand  

---

## Features

| Feature                   | Description                                                                                                                                              |
|---------------------------|----------------------------------------------------------------------------------------------------------------------------------------------------------|
| **SSO Authentication**    | Employees authenticate via Microsoft Azure AD (Entra ID) using OAuth 2.0, enforcing corporate password policies and role-based access.    |
| **Meal Booking**          | Select lunch for the next day or bulk-book up to 7 days. Booking window: 00:00–18:00 (previous day); auto-cancel unconfirmed bulk orders at 21:00|
| **Order Confirmation**    | Confirmation modal generates a unique OrderID. Employees see “Collect without punching ID” prompt to expedite service.                                    |
| **Wallet Management**     | Daily cron at 18:00 deducts meal count; cancellations before 23:59 same day restore balance.                                               |
| **Order Modification**    | Change meal type or location until 18:00 of the previous booking day.                                                                                     |
| **Cancellations & Refunds** | Full refund if canceled by 23:59 on booking day.                                                                                                         |
| **Push Notifications**    | 17:00 reminder for next-day booking; vendor dispatch alerts; post-delivery confirmation prompt until 18:00.                                              |
| **Reporting & Analytics** | Consumption, forecasting, and vendor performance reports; exportable in PDF/Excel.                                                                        |
| **Vendor Dashboard**      | View incoming orders by OrderID, mark dispatched orders, and generate up to 6-month historical reports.                                                   |
| **Security & Compliance** | HTTPS with TLS 1.3, Cloudflare WAF & Turnstile CAPTCHA, AES disk-level encryption (LUKS), MySQL tablespace encryption, ISO 27001 alignment.  |
| **Offline & PWA**         | Service Worker for asset caching; “Add to Home Screen” installation; falls back gracefully when offline.                                                  |

---

## Project Modality

This project follows an iterative Agile approach, broken into documentation, design, development, UAT, and deployment phases. Major milestones include:

- **Documentation & Design**:  
  – Backend API design, security measurement.  

- **Authentication & Validation**:  
  – Azure AD SSO integration, MFA prompts, Gatehouse & Canteenms data source integration.  

- **Core Backend Modules**:  
  – Order CRUD, OTP generation, cancellation, vendor confirmation, wallet reconciliation, and notification service.  

- **PWA Setup & Bulk Ordering**:  
  – Service Worker registration, IndexedDB flags, bulk-order API & UI integration.  

---

## How It Works

1. **Login & Location**  
   - User clicks “Login with SSO” → redirected to Azure AD → upon success, redirected back with a valid token.  
   - On first login, the user selects the consuming location (DF or SF), which is stored in the session.

2. **Booking Flow**  
   - Navigate to “Menu”: choose between various items set by the business admin
   - Confirm selection in a modal → unique OrderID generated and displayed.  
   - For bulk orders, select multiple dates; each day prompts confirmation at 21:00 or auto-cancels if unconfirmed.

3. **Wallet & Cancellation**  
   - Deducts meal count from the employee’s wallet.  
   - Cancellations up to 23:59 on booking day trigger an automatic refund to the wallet.

4. **Notifications**  
   - 17:00 reminder for unbooked employees.  
   - Real-time vendor updates trigger immediate alerts.  
   - Post-delivery pop-up until 18:00 to confirm receipt; auto-mark as “Received” afterwards.

5. **Vendor & Admin Dashboards**  
   - Vendors view OrderIDs, mark dispatch; system pushes notification.  
   - Admins access analytics, filter by date, meal type, location, and export reports.

---

## System Architecture

- **Client Layer**  
  - HTML5, CSS3 (Bootstrap 5), Vanilla JS, PWA manifest, Service Worker (`sw.js` & `sw-footer.js`) for offline and push, PWA configuration.  
- **API Layer**  
  - PHP 8 backend on Apache 2.4, exposing REST endpoints for authentication, booking, wallet, notifications, and reporting.  
- **Data Layer**  
  - MySQL 8 with InnoDB tablespace encryption; employee and order data synchronised with Luminous & Gatehouse via secure REST.  
- **Integration**  
  - Azure AD for OAuth; Cloudflare Turnstile for bot protection; Cloudflare WAF & DDoS mitigation.  
- **Infrastructure**  
  - Hosted on DigitalOcean Ubuntu 20.04 LTS droplets; snapshots for DR; ISO 27001–aligned patch management.  

Key diagrams (see Technical System Design v0.1, pp. 8–10) illustrate component interactions, order journey, wallet management, and incident processes:contentReference[oaicite:20]{index=20}:contentReference[oaicite:21]{index=21}.

---

## Technology Stack

| Layer               | Technology / Tool                         |
|---------------------|-------------------------------------------|
| **Cloud & Hosting** | DigitalOcean Droplets, Snapshots, Firewall (Cloudflare) |
| **Backend**         | PHP 8     |
| **Frontend**        | HTML5, CSS3, Bootstrap 5, Vanilla JS|
| **Auth & Security** | Azure AD (OAuth 2.0), Cloudflare Turnstile, TLS 1.3, AES/LUKS, MySQL encryption |
| **Push & Offline**  | Service Worker, Web Push API, IndexedDB|
| **VCS & CI/CD**     | Git, GitHub|
---
