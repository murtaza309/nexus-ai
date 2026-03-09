# Nexus AI - Professional AI Support System

**Nexus AI** is an elite, enterprise-grade WordPress chatbot plugin designed to provide intelligent customer support while simultaneously acting as a powerful lead-generation tool. Built with a modern, scalable Object-Oriented Programming (OOP) architecture, it offers a seamless experience for both users and site administrators.

## 🚀 Key Features

* **Intelligent Lead Capture:** Replaces forced logins with a sleek pre-chat form capturing the user's Name, Email, and Phone Number before initiating the chat.
* **API Failover System:** Configure up to 5 separate API keys. If one hits a rate limit or fails, the system automatically falls back to the next available key without interrupting the user experience.
* **Strict AI Guardrails:** Dedicated settings to define what the AI *cannot* do (e.g., "Do not provide code," "Do not offer discounts"), ensuring the bot strictly adheres to your brand guidelines.
* **Dynamic Customization:** Choose from 5 elegant color themes, set custom widget dimensions, define screen positioning, and upload a custom chat icon directly from the WordPress dashboard.
* **Contextual Memory:** The bot remembers the last 6 interactions within a session, providing fluid, conversational, and context-aware support.
* **Automated Email Alerts:** Receive instant notifications when a new lead initiates a conversation (rate-limited to 1 per hour per user to prevent spam).
* **Lead Inbox & History:** A comprehensive admin dashboard to view captured leads, read full conversation transcripts, and manage data.

## 📁 Architecture & File Structure

This plugin is built using a professional MVC-style file structure for maximum security, maintainability, and performance:

```text
nexus-ai/
├── nexus-ai.php                 # Core plugin file and initializer
├── README.md                    # Plugin documentation
├── includes/
│   └── class-nexus-db.php       # Database table creation and schema
├── admin/
│   └── class-nexus-admin.php    # Admin dashboard, settings, and lead inbox
├── public/
│   └── class-nexus-public.php   # Frontend widget rendering and AJAX logic
└── assets/
    ├── css/
    │   └── nexus-chat.css       # Dynamic frontend styling
    ├── js/
    │   └── nexus-chat.js        # Lead capture and chat interaction logic
    └── images/
        └── default-icon.png     # Default floating widget icon