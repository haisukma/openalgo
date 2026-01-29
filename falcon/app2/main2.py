import os
import json
import base64
import requests
import traceback
from typing import Optional

from fastapi import FastAPI, HTTPException, Request
from pydantic import BaseModel
from dotenv import load_dotenv
import plotly.graph_objects as go

from gptray4 import (
    check_halal_stock,
    utc_timestamp,
    get_company_info_finnhub,
    run_analysis
)

# === Load environment ===
load_dotenv()

# Debug key
if not os.getenv("OPENAI_API_KEY"):
    print("❌ WARNING: OPENAI_API_KEY not loaded. Pastikan .env tersedia dan dikonfigurasi.")

# Inisialisasi FastAPI
app = FastAPI()

# Path penyimpanan sentimen
DATA_DIR = os.path.join(os.getcwd(), "storage", "app", "public", "FINVIZ")

# Pydantic request
class SymbolRequest(BaseModel):
    symbol: str
    intervals: Optional[dict] = None

# Deteksi bahasa dari header
def get_language(request: Request) -> str:
    lang = request.headers.get("accept-language", "id").lower()
    mapping = {
        "id": "indonesian", "en": "english", "ar": "arabic", "da": "danish",
        "nl": "dutch", "de": "german", "it": "italian", "ja": "japanese",
        "pl": "polish", "pt": "portuguese", "fr": "french", "ru": "russian",
        "es": "spanish"
    }
    for code, lang_name in mapping.items():
        if code in lang:
            return lang_name
    return "english"

# === Fungsi Donut Chart ===
def create_rating_donut(rating_data: dict, lang: str = "english") -> Optional[str]:
    try:
        strong_buy = int(rating_data.get("strongBuy", 0))
        buy = int(rating_data.get("buy", 0))
        hold = int(rating_data.get("hold", 0))
        sell = int(rating_data.get("sell", 0))
        strong_sell = int(rating_data.get("strongSell", 0))

        total = strong_buy + buy + hold + sell + strong_sell
        if total == 0:
            return None

        label_map = {
            "english": {"Buy": "Buy", "Hold": "Hold", "Sell": "Sell"},
            "indonesian": {"Buy": "Beli", "Hold": "Tahan", "Sell": "Jual"},
            "dutch": {"Buy": "Kopen", "Hold": "Vasthouden", "Sell": "Verkopen"},
            "arabic": {"Buy": "شراء", "Hold": "احتفاظ", "Sell": "بيع"},
            "french": {"Buy": "Acheter", "Hold": "Conserver", "Sell": "Vendre"},
            "german": {"Buy": "Kaufen", "Hold": "Halten", "Sell": "Verkaufen"},
            "spanish": {"Buy": "Comprar", "Hold": "Mantener", "Sell": "Vender"},
            "russian": {"Buy": "Покупать", "Hold": "Удерживать", "Sell": "Продавать"},
            "italian": {"Buy": "Acquistare", "Hold": "Mantenere", "Sell": "Vendere"},
            "danish": {"Buy": "Køb", "Hold": "Behold", "Sell": "Sælg"},
            "portuguese": {"Buy": "Comprar", "Hold": "Manter", "Sell": "Vender"},
            "japanese": {"Buy": "買い", "Hold": "保有", "Sell": "売り"},
            "polish": {"Buy": "Kup", "Hold": "Trzymaj", "Sell": "Sprzedaj"}
        }
        labels_dict = label_map.get(lang.lower(), label_map["english"])

        labels = [labels_dict["Buy"], labels_dict["Hold"], labels_dict["Sell"]]
        values = [strong_buy + buy, hold, sell + strong_sell]
        colors = ["#2ECC71", "#95A5A6", "#E74C3C"]

        fig = go.Figure(data=[go.Pie(
            labels=labels,
            values=values,
            hole=0.6,
            marker=dict(colors=colors),
            textinfo="label+percent"
        )])
        fig.update_layout(height=400, width=400, margin=dict(t=10, b=10, l=10, r=10))

        # Konversi ke base64
        img_bytes = fig.to_image(format="png", engine="kaleido")
        return f"data:image/png;base64,{base64.b64encode(img_bytes).decode('utf-8')}"
    except Exception as e:
        print("⚠️ Error saat membuat rating donut:", e)
        return None

# === ENDPOINT UTAMA ===
@app.post("/analyze")
def analyze(req: SymbolRequest, request: Request):
    symbol = req.symbol.strip()
    lang = get_language(request)

    if ":" not in symbol:
        raise HTTPException(
            status_code=400,
            detail="Format simbol salah. Gunakan format 'EXCHANGE:SYMBOL', contoh 'NASDAQ:TSLA'."
        )

    try:
        print(f"🔍 Menganalisis simbol: {symbol} | Bahasa: {lang}")
        raw_symbol = symbol.split(":")[-1]

        analysis = run_analysis(raw_symbol, intervals=req.intervals, lang=lang)
        is_halal = check_halal_stock(raw_symbol)
        timestamp = utc_timestamp()

        finnhub_info = get_company_info_finnhub(raw_symbol)
        rating_chart = create_rating_donut(finnhub_info.get("rating_consensus", {}), lang=lang)

        return {
            "result": analysis,
            "timestamp": timestamp,
            "is_halal": is_halal,
            "rating_consensus_graph_url": rating_chart
        }

    except Exception as e:
        traceback.print_exc()
        raise HTTPException(
            status_code=500,
            detail=f"❌ Gagal menganalisis simbol '{symbol}': {str(e)}"
        )

# === SENTIMEN ===
@app.get("/sentiment/{ticker}")
def get_sentiment_from_alpha(ticker: str):
    try:
        apikey = os.getenv("ALPHA_VANTAGE_KEY")
        if not apikey:
            raise HTTPException(status_code=500, detail="API key Alpha Vantage tidak tersedia.")

        # Panggil API Alpha Vantage
        url = f"https://www.alphavantage.co/query?function=NEWS_SENTIMENT&tickers={ticker}&limit=10&sort=LATEST&apikey={apikey}"
        response = requests.get(url)
        data = response.json()

        # Cek apakah API mengembalikan error
        if "Error Message" in data:
            raise HTTPException(status_code=400, detail=f"Alpha Vantage Error: {data['Error Message']}")
        if "feed" not in data:
            raise HTTPException(status_code=404, detail="Data 'feed' tidak ditemukan di response API.")

        return {
            "ticker": ticker,
            "articles": data["feed"],
            "sentiment_summary": {
                "total_articles": len(data["feed"]),
                "overall_sentiment": data.get("overall_sentiment_score", "unknown")
            },
            "source": "AlphaVantage"
        }

    except Exception as e:
        traceback.print_exc()
        raise HTTPException(status_code=500, detail=f"Gagal mengambil data sentimen: {str(e)}")

        
# === RATING CHART SAJA ===
@app.get("/rating-chart")
def get_rating_chart(symbol: str, request: Request):
    try:
        lang = get_language(request)
        raw_symbol = symbol.split(":")[-1]

        finnhub_info = get_company_info_finnhub(raw_symbol)
        rating = finnhub_info.get("rating_consensus", {})

        base64_url = create_rating_donut(rating, lang=lang)
        if not base64_url:
            raise HTTPException(status_code=404, detail="Rating data tidak tersedia.")

        return {"symbol": symbol, "chart_url": base64_url}

    except Exception as e:
        traceback.print_exc()
        raise HTTPException(status_code=500, detail=f"Gagal membuat grafik: {str(e)}")
