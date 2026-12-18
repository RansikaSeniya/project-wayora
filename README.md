# Wayora Pet Nutrition

**Wayora Pet Nutrition** is a full-stack pet nutrition e-commerce web application built with **Next.js (TypeScript, Tailwind CSS, Framer Motion)** and a **Laravel + MySQL** REST API. It enables pet parents to explore human-grade steamed recipes for cats and dogs, build custom meal plans, manage pet profiles and deliveries via a Sanctum-authenticated Pet Portal, publish reviews, and place orders.

---

## Tech Stack

- **Frontend (`frontend/`)**: Next.js 16 (App Router), React 19, TypeScript, Tailwind CSS v4, Framer Motion, Lucide Icons
- **Backend (`backend/`)**: Laravel 13, Laravel Sanctum (Bearer Token Auth), MySQL

---

## Key Features

- **Pet Parent Authentication**: Register, Login, Logout, and authenticated profile management via Laravel Sanctum.
- **Dynamic Recipes Catalog**: Browse and filter cat, dog, and kitten/puppy recipes loaded from MySQL, with interactive Bowl (cart) management.
- **Custom Meal Plan Builder**: 4-step interactive quiz calculating daily calories and portions, saved to MySQL.
- **Pet Portal Dashboard**: Switch between pets, pause/resume meal boxes, swap flavors, and view past orders and support notes.
- **Checkout & Orders**: Streamlined delivery checkout (`Card` / `Cash on Delivery`) with server-side totals and order confirmation.
- **Verified Pet Reviews & Support Tickets**: Publish star-rated pet reviews and send kitchen support inquiries directly to MySQL.
- **Centralized Error Handling**: Consistent, sanitized JSON API error responses (never exposing raw SQL or stack traces).

---

## Project Structure

```text
project-wayora/
├── frontend/   # Next.js 16 frontend application
└── backend/    # Laravel 13 + Sanctum + MySQL REST API
```

---
