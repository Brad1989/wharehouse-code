# Simple production Dockerfile for the warehouse web app
FROM python:3.11-slim

ENV PYTHONDONTWRITEBYTECODE=1
ENV PYTHONUNBUFFERED=1

WORKDIR /app

# Install system deps (for pandas/openpyxl)
RUN apt-get update && apt-get install -y build-essential && rm -rf /var/lib/apt/lists/*

COPY requirements.txt /app/requirements.txt
RUN pip install --no-cache-dir -r requirements.txt

COPY . /app

# Expose port
EXPOSE 8000

# Default to SQLite in container unless overridden
ENV DATABASE_URL=sqlite:///warehouse.db
ENV SECRET_KEY=prod-secret

# Run with gunicorn
CMD ["gunicorn", "-w", "3", "-b", "0.0.0.0:8000", "app:create_app()"]