import io
import os
import asyncio
import requests
import yfinance as yf
import matplotlib.pyplot as plt
import pandas as pd

from fastapi import FastAPI, HTTPException, Query, Body
from fastapi.responses import StreamingResponse
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from langdetect import detect

# -----------------------------
# App & CORS
# -----------------------------
app = FastAPI()
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# -----------------------------
# Config
# -----------------------------
OPENROUTER_API_KEY = os.getenv("OPENROUTER_API_KEY", "REPLACE_ME")  # <-- set via env
OPENROUTER_MODEL = "mistralai/mistral-7b-instruct"

LIBRETRANSLATE_URL = os.getenv("LIBRETRANSLATE_URL", "http://host.docker.internal:5000/translate")

SUPPORTED_LANGUAGES = {"en", "id", "ar", "da", "nl", "de", "it", "ja", "pl", "pt", "fr", "ru", "es"}

LANG_MAP = {
    "en": "English",
    "id": "Indonesian",
    "fr": "French",
    "de": "German",
    "es": "Spanish",
    "it": "Italian",
    "pt": "Portuguese",
    "ru": "Russian",
    "ja": "Japanese",
    "ar": "Arabic",
    "nl": "Dutch",
    "da": "Danish",
    "pl": "Polish",
}

# -----------------------------
# Helpers: language & translate
# -----------------------------
def safe_detect(text: str, default: str = "en") -> str:
    try:
        return detect(text)
    except Exception:
        return default

def get_target_lang(requested_lang: str, question: str) -> str:
    """
    Rules:
      - If requested_lang is a supported ISO code -> use it.
      - If requested_lang == 'auto' -> detect from question (fallback 'en').
      - Otherwise -> default 'en'.
    """
    if requested_lang:
        rl = requested_lang.lower()
        if rl == "auto":
            dl = safe_detect(question, "en")
            return dl if dl in SUPPORTED_LANGUAGES else "en"
        if rl in SUPPORTED_LANGUAGES:
            return rl
    return "en"

def translate_text(text: str, source: str, target: str) -> str:
    """
    No-op if text is empty, or target is same as source, or target == 'en' and we already want English.
    """
    if not text or not text.strip() or source == target or target == "en":
        return text
    try:
        payload = {"q": text, "source": source, "target": target, "format": "text"}
        headers = {"Content-Type": "application/json"}
        resp = requests.post(LIBRETRANSLATE_URL, json=payload, headers=headers, timeout=120)
        resp.raise_for_status()
        return resp.json().get("translatedText", text)
    except Exception:
        # On any translation failure, return original text
        return text

def normalize_to_language(info: dict, target_lang: str) -> dict:
    """
    Keep English as the base. Only translate to non-English if requested.
    """
    if not isinstance(info, dict):
        return info

    # Normalize some fields
    if "recommendationKey" in info and info["recommendationKey"] is not None:
        info["recommendationKey"] = str(info["recommendationKey"]).capitalize()

    # Long business summary: translate only if target != 'en'
    if target_lang != "en" and "longBusinessSummary" in info and info["longBusinessSummary"]:
        info["longBusinessSummary"] = translate_text(
            str(info["longBusinessSummary"]),
            source="auto",
            target=target_lang
        )

    return info

def is_english(text: str) -> bool:
    return safe_detect(text) == "en"

# -----------------------------
# OpenRouter client (forced English)
# -----------------------------
def ask_openrouter(prompt: str, context: str = "") -> str:
    if not OPENROUTER_API_KEY or OPENROUTER_API_KEY == "REPLACE_ME":
        raise HTTPException(status_code=500, detail="OPENROUTER_API_KEY is not set.")

    url = "https://openrouter.ai/api/v1/chat/completions"
    headers = {
        "Authorization": f"Bearer {OPENROUTER_API_KEY}",
        "HTTP-Referer": "http://localhost",
        "X-Title": "StockApp",
        "Content-Type": "application/json",
    }

    system_msg = (
    f"You are a professional financial assistant. "
    f"Your task: ALWAYS answer fully in {lang_name}, "
    f"and never mix with other languages. "
    f"If input is in a different language, translate it before answering. "
    f"Use stock data context if provided."
)

    messages = [{"role": "system", "content": system_msg}]
    if context:
        messages.append({"role": "user", "content": f"Here is stock data:\n{context}"})
    messages.append({"role": "user", "content": prompt})

    resp = requests.post(url, headers=headers, json={"model": OPENROUTER_MODEL, "messages": messages}, timeout=120)
    if resp.status_code == 200:
        return resp.json()["choices"][0]["message"]["content"]
    raise HTTPException(status_code=502, detail=f"OpenRouter error: {resp.text}")

# -----------------------------
# Static universes
# -----------------------------
def djia():
    return ["AAPL", "MSFT", "V", "JNJ", "TSLA"]

def nasdaq100():
    return ["GOOGL", "AMZN", "NVDA", "META", "ADBE"]

def sp500():
    return ["NFLX", "DIS", "INTC", "KO", "PEP"]

# -----------------------------
# Data fetchers (async wrappers)
# -----------------------------
async def fetch_stock_info(ticker: str):
    return await asyncio.to_thread(lambda: yf.Ticker(ticker).info)

async def fetch_dividends(ticker: str):
    def _get_dividends():
        s = yf.Ticker(ticker).dividends
        if s is None or s.empty:
            return []
        return [{"date": str(idx.date()), "dividend": float(val)} for idx, val in s.items()]
    return await asyncio.to_thread(_get_dividends)

async def fetch_financials(ticker: str):
    def _get_financials():
        df = yf.Ticker(ticker).financials
        if df is None or df.empty:
            return {}
        return df.fillna(0).to_dict()
    return await asyncio.to_thread(_get_financials)

async def generate_stock_chart(ticker: str):
    def _plot():
        hist = yf.Ticker(ticker).history(period="6mo")
        if hist is None or hist.empty:
            raise ValueError("Empty price history")

        plt.figure(figsize=(10, 5))
        plt.plot(hist.index, hist["Close"], label="Close Price")
        plt.title(f"Stock Price History: {ticker}")
        plt.xlabel("Date")
        plt.ylabel("Price (USD)")
        plt.legend()
        plt.grid(True)

        buf = io.BytesIO()
        plt.savefig(buf, format="png", bbox_inches="tight")
        plt.close()
        buf.seek(0)
        return buf
    return await asyncio.to_thread(_plot)

# -----------------------------
# Schemas
# -----------------------------
class ChatRequest(BaseModel):
    question: str

# -----------------------------
# Endpoints
# -----------------------------
@app.get("/stocks/djia")
async def get_djia():
    return djia()

@app.get("/stocks/nasdaq100")
async def get_nasdaq100():
    return nasdaq100()

@app.get("/stocks/sp500")
async def get_sp500():
    return sp500()

@app.get("/stocks/search")
async def search_stock(query: str):
    all_stocks = {
        "AAPL": "Apple Inc.",
        "TSLA": "Tesla Inc.",
        "MSFT": "Microsoft Corporation",
        "GOOGL": "Alphabet Inc.",
        "AMZN": "Amazon.com Inc.",
        "NVDA": "NVIDIA Corporation",
        "META": "Meta Platforms Inc.",
        "NFLX": "Netflix Inc.",
        "INTC": "Intel Corporation",
        "PEP": "PepsiCo Inc.",
        "KO": "Coca-Cola Co.",
        "JNJ": "Johnson & Johnson",
        "V": "Visa Inc.",
        "DIS": "Walt Disney Co.",
        "ADBE": "Adobe Inc.",
        "META": "Meta Platforms Inc.",
    }
    q = (query or "").lower()
    results = [{"symbol": sym, "name": name}
               for sym, name in all_stocks.items()
               if q in sym.lower() or q in name.lower()]
    return {"query": query, "results": results}

@app.get("/stocks/{stock_symbol}")
async def get_stock_info(stock_symbol: str, language: str = Query("en")):
    stock_symbol = stock_symbol.upper()
    try:
        info = await fetch_stock_info(stock_symbol)
        info = normalize_to_language(info, get_target_lang(language, info.get("longBusinessSummary", "")))
        return {"symbol": stock_symbol, "data": info}
    except Exception as e:
        raise HTTPException(status_code=404, detail=f"{stock_symbol} not found or no data. {e}")

@app.get("/stocks/{stock_symbol}/chart")
async def stock_chart(stock_symbol: str):
    stock_symbol = stock_symbol.upper()
    try:
        img_buf = await generate_stock_chart(stock_symbol)
        return StreamingResponse(img_buf, media_type="image/png")
    except Exception as e:
        raise HTTPException(status_code=404, detail=f"Failed to build chart: {e}")

@app.get("/stocks/{stock_symbol}/dividends")
async def stock_dividends(stock_symbol: str):
    stock_symbol = stock_symbol.upper()
    try:
        dividends = await fetch_dividends(stock_symbol)
        return {"symbol": stock_symbol, "dividends": dividends}
    except Exception as e:
        raise HTTPException(status_code=404, detail=f"No dividend data. {e}")

@app.get("/stocks/{stock_symbol}/financials")
async def stock_financials(stock_symbol: str):
    stock_symbol = stock_symbol.upper()
    try:
        financials = await fetch_financials(stock_symbol)
        return {"symbol": stock_symbol, "financials": financials}
    except Exception as e:
        raise HTTPException(status_code=404, detail=f"No financial statements. {e}")

@app.post("/chat")
async def chat(
    symbols: str,
    language: str = Query("en"),
    payload: dict = Body(...)
):
    """
    - Forces OpenRouter to answer in English
    - Translates to `language` only if `language` != 'en' (or auto-detected non-en)
    """
    try:
        question = payload.get("question", "") if isinstance(payload, dict) else ""
        target_lang = get_target_lang(language, question)

        # Always ask in English
        answer_en = ask_openrouter(
            prompt=question,
            context=f"{symbols} stock info..."
        )

        # Translate if needed
        final_answer = answer_en if target_lang == "en" else translate_text(answer_en, source="en", target=target_lang)

        return {
            "question": question,
            "language": target_lang,
            "symbols": symbols,
            "context_data": f"{symbols} stock info...",
            "answer": final_answer
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

@app.get("/stocks/ai/top_market_cap")
async def ai_top_market_cap_chat(
    question: str = Query(..., description="Question about highest market cap stocks"),
    language: str = Query("en", description="Target language code (default English)"),
):
    try:
        lang = language.lower() if language else "en"
        if lang not in SUPPORTED_LANGUAGES:
            lang = "en"

        # Ensure OpenRouter prompt is English
        question_en = question if is_english(question) else translate_text(question, source="auto", target="en")

        tickers = djia() + nasdaq100() + sp500()
        caps = []
        for t in tickers:
            info = await fetch_stock_info(t)
            mc = info.get("marketCap", 0)
            if mc:
                caps.append({"Symbol": t, "Name": info.get("shortName", t), "Market Cap": mc})

        top_caps = sorted(caps, key=lambda x: x["Market Cap"], reverse=True)[:10]
        df = pd.DataFrame(top_caps)
        context_str = df.to_string(index=False)

        # Always ask English
        resp_en = ask_openrouter(prompt=question_en, context=context_str)

        # Translate back only if needed
        final_resp = resp_en if lang == "en" else translate_text(resp_en, source="en", target=lang)

        return {
            "question": question,
            "language": lang,
            "data_used": context_str,
            "answer": final_resp
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Failed to answer: {e}")
