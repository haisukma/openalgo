import pandas as pd
import requests
import io

url = "https://www.sp-funds.com/data/TidalETF_Services.40ZZ.UP_Holdings_SPUS.csv"

headers = {
    "User-Agent": "Mozilla/5.0"
}

try:
    response = requests.get(url, headers=headers)
    response.raise_for_status() 
    df = pd.read_csv(io.BytesIO(response.content))
    print("✅ File berhasil dibaca.")
    print(df.head())
except Exception as e:
    print("❌ Gagal baca CSV:", e)