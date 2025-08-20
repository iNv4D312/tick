# Tick - Daily Time Record (DTR)

Stack: React (Vite) + PHP (SQLite). Token auth, REST API, clock in/out, timesheet list.

## Quick start

Backend:
- Requires PHP 8.1+
- Run: `php -S 0.0.0.0:8080 -t backend/public`
- Default admin: email `admin@tick.local`, password `admin123`

Frontend:
- Requires Node 18+
- Install and run:
  - `cd frontend`
  - `npm install`
  - `npm run dev`

Open the app at `http://localhost:5173` (frontend), backend at `http://localhost:8080`.

## API endpoints
- POST `/api/auth/login` { email, password }
- POST `/api/auth/logout` (Bearer token)
- GET `/api/me` (Bearer token)
- POST `/api/time/clock-in` { notes? } (Bearer token)
- POST `/api/time/clock-out` (Bearer token)
- GET `/api/time` (Bearer token)
