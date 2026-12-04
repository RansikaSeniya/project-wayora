# Wayora Pet Nutrition — Full-Stack Project

Full-stack pet nutrition web platform split into a **Next.js Frontend** and a **Laravel + MySQL Backend**.

## Folder Structure

- `frontend/` — Next.js 16 (App Router, TypeScript, Tailwind CSS v4, Framer Motion)
- `backend/` — Laravel 13 + Laravel Sanctum REST API configured for MySQL (`wayora_db`)

---

## 1. Backend Setup (`backend/` — Laravel + MySQL)

1. Start **MySQL** (e.g., via Laragon / XAMPP on `127.0.0.1:3306`) and ensure a database named `wayora_db` exists (Laravel will prompt to create it on first migration, or create `wayora_db` in MySQL).
2. Check `backend/.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=wayora_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Run migrations & seed the demo account:
   ```powershell
   cd backend
   php artisan migrate --seed
   php artisan serve --host=127.0.0.1 --port=8000
   ```

### Auth API Endpoints (`http://127.0.0.1:8000/api`)
- `POST /api/register` — Create Pet Parent account (`name`, `email`, `password`, `pet_name`, `pet_type`)
- `POST /api/login` — Authenticate and issue Sanctum Bearer token (`email`, `password`)
- `GET /api/user` — Fetch authenticated user (`Authorization: Bearer <token>`)
- `POST /api/logout` — Revoke current Sanctum token

Demo Account (after `php artisan db:seed`):
- **Email**: `amara@wayorapets.com`
- **Password**: `password123`

---

## 2. Frontend Setup (`frontend/` — Next.js)

1. Check `frontend/.env.local`:
   ```env
   NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api
   ```
2. Start the Next.js development server:
   ```powershell
   cd frontend
   npm run dev
   ```
3. Open `http://localhost:3000/login` or `http://localhost:3000/register`.
