# Realtime Messaging Platform (Laravel + Livewire + Reverb)
A modern real-time chat application built with Laravel 12, Livewire, Alpine.js, and Reverb.
It allows users to connect, chat instantly, and track message status with a smooth, responsive interface.

## Features

-   Real-time one-to-one messaging (WebSockets)
-   Message status system (Sent, Delivered, Seen)
-   Online/Offline presence detection
-   Last seen tracking
-   Friend-based chat system
-   Dynamic chat sidebar with latest messages
-   Infinite scroll (lazy loading chat history)
-   Profile management with avatar upload
-   Initial-based avatar fallback (e.g. DM)
-   Clean and responsive UI (Tailwind CSS)
---


## Installation

### 1. Clone the repository

```bash
git clone https://github.com/danish-manzoor/realtime-messaging-platform.git
cd realtime-messaging-platform
```

### 2. Install dependencies

```bash
composer install
npm install
```

### 3. Environment setup

Copy the .env.example file to .env:

```bash
cp .env.example .env
```

Then update your .env file with your database credentials.

### 4. Generate application key

```bash
php artisan key:generate
```

### 5. Run migrations & seed database

```bash
php artisan migrate --seed
```

### 6.  Start the development server

```bash
composer run dev
```

### 7. Run Realtime Server (Reverb)

```bash
php artisan reverb:start
```
### 7. Run Schedule

```bash
php artisan schedule:work
```
## Default Credentials

Email: admin@example.com
Password: password

## Requirements

PHP >= 8.2

Composer

Node.js & NPM

MySQL

## Tech Stack
-   Laravel 12
-   Livewire
-   Alpine.js
-   Laravel Reverb (WebSockets)
-   Tailwind CSS




