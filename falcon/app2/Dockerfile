# Gunakan image Python ringan
FROM python:3.11-slim

# Non-interaktif agar build tidak terganggu
ENV DEBIAN_FRONTEND=noninteractive

# Install sistem dependencies yang diperlukan
RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    wget \
    gnupg \
    ca-certificates \
    build-essential \
    libffi-dev \
    libxml2-dev \
    libxslt1-dev \
    libjpeg-dev \
    libblas-dev \
    liblapack-dev \
    libatlas-base-dev \
    libgl1-mesa-glx \ 
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Upgrade pip dan tool builder
RUN pip install --upgrade pip setuptools wheel

# Buat folder kerja
WORKDIR /app

# Salin dan install dependencies
COPY requirements.txt ./
RUN pip install --no-cache-dir -r requirements.txt

# Salin seluruh source code
COPY . .

# Jalankan aplikasi FastAPI
CMD ["uvicorn", "main2:app", "--host", "0.0.0.0", "--port", "8000"]
