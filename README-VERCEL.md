# Coffee POS — Vercel deployment package (PHP + MySQL retained)

## Important architecture notes
- PHP is packaged with FrankenPHP in `Dockerfile.vercel` using Vercel's Container runtime.
- MySQL must be hosted outside the Vercel container and be reachable over the network.
- PHP sessions are stored in MySQL (`pos_sessions`) so sessions are shared across container instances.
- Realtime notifications remain a separate Node.js Socket.IO service in `realtime/`. Deploy it as a separate always-available service, then set `WS_URL`, `WS_PUBLIC`, and `WS_SECRET` in Vercel. Without those variables, POS core functions work but live kitchen notifications are disabled.
- Do not commit real passwords, API keys, `.env`, or database credentials.

## 1. Prepare the database
1. Create a MySQL 8 / MariaDB database on a provider reachable from Vercel.
2. Import `schema.sql` using phpMyAdmin or the provider's SQL console.
3. The database user needs SELECT, INSERT, UPDATE, DELETE, and CREATE privileges for the initial schema import. Runtime should use least-privilege CRUD access after import.
4. The app's first visit creates three accounts (`admin`, `staff`, `barista`) with one shared initial password. Set a strong password, then sign in and change credentials if/when user management is added.

## 2. Upload to GitHub
1. Create a private repository named `coffee-pos`.
2. Upload the CONTENTS of this folder to the repository root (not the parent folder).
3. Ensure `Dockerfile.vercel` is at repository root.

## 3. Import into Vercel
1. In Vercel, Add New → Project → Import the `coffee-pos` repository.
2. If Vercel does not automatically choose Container, set Framework Preset to `Container`.
3. Add environment variables from `.env.example` under Project Settings → Environment Variables. Select Production and Preview as appropriate.
4. Deploy.
5. Test `https://YOUR-DEPLOYMENT/health` (HTTP 200), then open `/`.

## 4. Realtime service
The POS's Socket.IO service is in `realtime/`. Deploy it as a separate Node.js service with a persistent URL (for example, a Node-capable host), set:
- `PORT` (provided by host)
- `WS_SECRET` (exact same random value in the PHP Vercel project)
- `ORIGIN` (the Vercel deployment origin, e.g. `https://coffee-pos.vercel.app`)

Then set on Vercel:
- `WS_URL`: server-to-server URL ending at the Node service origin (no `/emit` suffix)
- `WS_PUBLIC`: browser-accessible Node service URL
- `WS_SECRET`: same secret as Node service

Socket.IO notifications are not enabled until these values are configured. For multi-instance realtime fan-out, configure a shared Socket.IO adapter (Redis) or use a realtime provider; a single in-memory Socket.IO process does not broadcast between independent instances.

## 5. Operational cautions
- Vercel containers are stateless. Do not save uploaded files or persistent data to local disk; use object storage for future uploads.
- Keep the MySQL database publicly reachable only as needed and use TLS. Do not rely on Vercel container static outbound IP allowlisting.
- Back up the database regularly.
