# Warehouse Inventory Web App

A simple Flask + SQLite web app to manage multiple warehouse locations, product catalog (Name, SKU), per-location inventory, terms & conditions with e-signature, and admin totals. Includes CSV exports and Excel import for products.

## Features
- Locations: add, delete, search; CSV export
- Products: add/delete; Excel import (.xlsx with columns Name, SKU); CSV export
- Inventory: manage per location; global CSV export
- Terms & Conditions: checkbox + signer name + e-sign pad (SignaturePad)
- Admin: totals across all warehouses; export links

## Quickstart (Local)
1. Python 3.11 recommended.
2. Create venv and install:
   ```
   python -m venv .venv
   source .venv/bin/activate   # Windows: .venv\Scripts\activate
   pip install -r requirements.txt
   ```
3. Run:
   ```
   python app.py
   ```
   Open http://localhost:5000

## Configuration
Environment variables:
- `SECRET_KEY`: session key (default dev-secret)
- `DATABASE_URL`: SQLAlchemy URL (default sqlite:///warehouse.db)

Copy `.env.example` to `.env` to set local values.

## CSV/Excel
- Product import: Excel (.xlsx) with columns: `Name`, `SKU`
- Exports:
  - Products: `/products/export.csv`
  - Locations: `/locations/export.csv`
  - Inventory: `/inventory/export.csv`

## Production (Docker)
Build and run:
```
docker build -t warehouse-web .
docker run -p 8000:8000 --env SECRET_KEY=prod-secret warehouse-web
```
Open http://localhost:8000

Compose:
```
docker-compose up --build
```

## Production (Gunicorn + Nginx)
- Use `gunicorn app:create_app()` as the WSGI entrypoint.
- Behind Nginx, reverse proxy to `127.0.0.1:8000`.
- Persist database by using Postgres or mounting the SQLite file.

Example Nginx server block:
```
server {
    listen 80;
    server_name example.com;

    location / {
        proxy_pass http://127.0.0.1:8000;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    }
}
```

## Deploy to Heroku/Render
- Heroku: uses `Procfile` -> `web: gunicorn app:create_app()`
- Render: create a web service, start command `gunicorn app:create_app()`

## Notes
- Signature images are stored as data URLs in the database.
- If needed, PostgreSQL URL format: `postgresql+psycopg2://user:pass@host:5432/db`
- To handle >1000 locations, server-side search is implemented. For advanced autocomplete, add an API endpoint and JS typeahead.