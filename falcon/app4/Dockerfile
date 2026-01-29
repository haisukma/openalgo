# Gunakan base image Python 3.9 slim
FROM python:3.9-slim-bullseye

# Hindari prompt interaktif saat install package
ENV DEBIAN_FRONTEND=noninteractive

# Install OS dependencies (matplotlib dan yfinance butuh ini)
RUN apt-get update && apt-get install -y --no-install-recommends \
    build-essential \
    libfreetype6-dev \
    libpng-dev \
    libopenblas-dev \
    liblapack-dev \
    pkg-config \
    git \
    curl \
    && rm -rf /var/lib/apt/lists/*

# Set working directory
WORKDIR /app

# Salin dan install dependencies Python
COPY requirements.txt .
RUN pip install --upgrade pip && pip install --no-cache-dir -r requirements.txt

# Salin semua source code
COPY . .

# Expose port untuk FastAPI
EXPOSE 8000

# Jalankan FastAPI pakai uvicorn
CMD ["uvicorn", "fastapi4:app", "--host", "0.0.0.0", "--port", "8000"]
