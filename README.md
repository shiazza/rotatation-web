# Rotation Web 🔄 

**Premium Life Hub Ecosystem for Teens — Web Division**

Rotation Web is the central administrative and dashboard portal of the Rotation ecosystem. It serves as a high-performance web interface designed for teenagers to manage their productivity and mental health.

This repository contains the Backend API (built with **Laravel 11**) and the Adaptive Web Interface.

---

## Features 🚀

- **Command Center Dashboard**: Integrated overview of daily tasks, finances, and real-time social activity logs.
- **Productivity Folder System**: Organize **Tasks**, **Finance**, and **Notes** using a vertical list navigation inspired by iOS system apps.
- **Mental Health Hub**: Visualize emotional data with the **Mood Wave Timeline** and confide anonymously in the **Confession Room**.
- **Adaptive Hybrid Navigation**: A custom-built navigation system that morphs seamlessly from a **Liquid Glass Sidebar** (Desktop) into a **Floating Bottom Pill Bar** (Mobile/Tablet < 1090px).
- **Full Firebase Integration**: Utilizes Firebase for real-time Firestore database synchronization and secure Authentication.
- **Obsidians Glass UI**: Advanced CSS-based glass effects including Inner Shadows, Backdrop Blurs, and SVG Displacement Filters for a "liquid" feel.

---

## Technical Stack 🛠️

- **Backend**: Laravel 11 (PHP 8.2+)
- **Frontend**: Blade Templating
- **Database**: Full Firebase (Firestore) integration
- **Real-time**: Firebase Cloud Messaging (FCM)
- **Typography**: Plus Jakarta Sans

---

## Development Status ⚒️

Feature            | Status
------------------ | -------------
Adaptive Morphing UI (Sidebar/Bottom Bar) | ✅ Done
Frosted Glass & Liquid Filters | ✅ Done
User Authentication (Firebase Auth) | ✅ Done
Notes & Finance Management | ✅ Done
Mood Tracker & Wave Painter | ✅ Done
Community Feed & Nested Comments | ✅ Done
AI Sentiment Analysis for Moods | ⚒️ Planning

---

## Getting Started 💻

To run the web project locally, follow these steps:

### Prerequisites

- Install [PHP 8.2+](https://www.php.net/)
- Install [Composer](https://getcomposer.org/)
- Install [Node.js & NPM](https://nodejs.org/) (For Tailwind/Vite)

### Installation

1. **Clone the repository:**
   ```bash
   git clone https://github.com/shiazz/rotation-web.git
   cd rotation-web
   ```

2. **Install dependencies:**
   ```bash
   composer install
   npm install
   ```

3. **Configure Environment:**
   ```bash
   cp .env.example .env
   # Setup your Firebase credentials in config/firebase/credentials.json
   php artisan key:generate
   ```

4. **Run the development server:**
   ```bash
   php artisan serve
   # In another terminal
   npm run dev
   ```

---

## Folder Structure (Web) 📂

```plaintext
rotation-web/
├── app/Http/Controllers/   # Logic for Moods, Notes, & Social Hub
├── config/firebase/        # Firebase Admin SDK Credentials
├── resources/views/
│   ├── components/         # Liquid SVG Filters & Glass Components
│   ├── layouts/            # App Shell & Adaptive Sidebar/Navbar
│   ├── dashboard/          # Command Center UI
│   ├── mood/               # Mental Health & Wave Timeline
│   ├── notes/              # Tasks, Finance, & Folder UI
│   └── people/             # Community Feed & Interaction
└── routes/web.php          # Screen & API Routes
```

---

## Design Philosophy 🎨

The web interface implements **Frosted Glassmorphism** with a focus on tactile responsiveness. Every container is designed with **"Squishy Logic"**, meaning it subtly scales and reacts to hover/click interactions to mimic a high-end native mobile experience on the browser.

---

## Contact ✉️

If you have any questions about the system architecture or the Liquid Glass implementation, feel free to reach out via [Discord Server](https://discord.gg/VeWCudH82z).

Happy coding & keep rotating! 🔄✨