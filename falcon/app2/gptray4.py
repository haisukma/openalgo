import requests
import json
import openai
import os
from dotenv import load_dotenv
from datetime import datetime, timezone
import pandas as pd
import io
import finnhub

# Load API keys
load_dotenv()
ALPHA_KEY = os.getenv("ALPHA_KEY")
OPENAI_API_KEY = os.getenv("OPENAI_API_KEY")
FINNHUB_API_KEY = os.getenv("FINNHUB_API_KEY")

client = openai.OpenAI(api_key=OPENAI_API_KEY)
finnhub_client = finnhub.Client(api_key=FINNHUB_API_KEY)

BASE_URL = "https://www.alphavantage.co/query"

DEFAULT_INTERVALS = {
    "15min": "15min",
    "30min": "30min",
    "1h": "60min",
    "1d": "daily"
}

def get_halal_stocks():
    try:
        spus_url = "https://www.sp-funds.com/data/TidalETF_Services.40ZZ.UP_Holdings_SPUS.csv"
        gsheet_url = "https://docs.google.com/spreadsheets/d/1UC1Bk67bGuYsos_i8y_HQpNoHpVHAvqf71MbgrafJOQ/export?format=csv"
        local_excel_path = "./files/Index Member ISSI_DKHH.xlsx"

        spus_df = pd.read_csv(
            io.BytesIO(requests.get(spus_url, headers={"User-Agent": "Mozilla/5.0"}).content)
        )
        spus = spus_df["StockTicker"].dropna().str.upper().tolist()

        hlal_df = pd.read_csv(gsheet_url)
        hlal = hlal_df["StockTicker"].dropna().str.upper().tolist()

        if os.path.exists(local_excel_path):
            des_df = pd.read_excel(local_excel_path, skiprows=5)
            des = des_df["Kode"].dropna().astype(str).str.upper().tolist()
        else:
            des = []

        return list(set(spus + hlal + des))

    except Exception as e:
        print(f"⚠️ Error loading halal stock data: {e}")
        return []

def check_halal_stock(ticker: str):
    halal_list = get_halal_stocks()
    ticker_upper = ticker.upper()

    found = [code for code in halal_list if ticker_upper in code or code in ticker_upper]

    return {
        "is_halal": bool(found),
        "matched_with": found
    }

def utc_timestamp():
    utc_now = datetime.now(timezone.utc)
    return {
        "date": utc_now.strftime("%Y-%m-%d"),
        "time": utc_now.strftime("%H:%M UTC"),
    }

def get_company_info_finnhub(symbol):
    try:
        profile = finnhub_client.company_profile2(symbol=symbol)
        metrics = finnhub_client.company_basic_financials(symbol=symbol, metric='all')
        recommendation = finnhub_client.recommendation_trends(symbol=symbol)
        if recommendation and isinstance(recommendation, list):
            latest = recommendation[0]
        else:
            latest = {}
        return {
            "ipo": profile.get("ipo", "0"),
            "country": profile.get("country", "-"),
            "rating_consensus": {
                "strongBuy": latest.get("strongBuy", "0"),
                "buy": latest.get("buy", "0"),
                "hold": latest.get("hold", "0"),
                "sell": latest.get("sell", "0"),
                "strongSell": latest.get("strongSell", "0"),
                "period": latest.get("period", "0"),
            }
        }

    except Exception as e:
        print(f"❌ Error Finnhub: {e}")
        return {
            "ipo": "-",
            "country": "-",
            "rating_consensus": {
                "strongBuy": 0,
                "buy": 0,
                "hold": 0,
                "sell": 0,
                "strongSell": 0,
                "period": "-"
            }
        }

def fetch_data(symbol, function, interval, extra_params=None):
    params = {
        "function": function,
        "symbol": symbol,
        "apikey": ALPHA_KEY,
    }
    if interval != "daily":
        params["interval"] = interval
    if extra_params:
        params.update(extra_params)

    response = requests.get(BASE_URL, params=params)
    return response.json()

def fetch_overview(symbol):
    params = {
        "function": "OVERVIEW",
        "symbol": symbol,
        "apikey": ALPHA_KEY
    }
    response = requests.get(BASE_URL, params=params)
    return response.json()

def extract_latest(data, key):
    if key not in data:
        return {}
    timestamps = sorted(data[key].keys(), reverse=True)
    return data[key][timestamps[0]] if timestamps else {}

def translate_prompt(prompt_text, lang):
    if lang.lower() in ["en", "english"]:
        return prompt_text

    translate_instruction = f"""
Please translate the following stock analysis prompt into {lang.title()}.
Use a formal tone suitable for financial professionals. Maintain bullet points and structure.
"""
    messages = [
        {"role": "system", "content": "You are a financial prompt translator."},
        {"role": "user", "content": translate_instruction + "\n\n" + prompt_text}
    ]

    response = client.chat.completions.create(
        model="gpt-4o",
        messages=messages,
        temperature=0,
        max_tokens=1500
    )
    return response.choices[0].message.content.strip()

def analyze_with_gpt(symbol, all_data, lang="english"):
    prompt = f"""
You are a professional stock analyst. Based on the following technical data for {symbol}, provide a comprehensive analysis. Use the following format:

- Current Price: $xxx.xx
- Action: Buy / Sell / Hold
- Volume: [volume analysis]
- Timeframe Entry: [15min / 30min / 1h / 1d]
- Buy Zone: [ideal buy price range]
- Target Profit: [target price]
- Stop Loss: [cut loss level]
- Smart Score: [score from 1-10]
- Strategy: [recommended strategy, e.g. breakout / pullback]

**Analyst Insights:**  
[A short (1–3 sentences) professional summary of the analysis]

Here is the data:
{json.dumps(all_data, indent=2)}
"""
    translated_prompt = translate_prompt(prompt, lang)

    response = client.chat.completions.create(
        model="gpt-4o",
        messages=[{"role": "user", "content": translated_prompt}],
        temperature=0.3,
        max_tokens=700
    )
    return response.choices[0].message.content.strip()

def run_analysis(symbol, intervals=None, lang="english"):
    INTERVALS = intervals or DEFAULT_INTERVALS
    result = {}

    overview = fetch_overview(symbol)
    result["analyst_rating"] = {
        "Strong Buy": overview.get("AnalystRatingStrongBuy"),
        "Buy": overview.get("AnalystRatingBuy"),
        "Hold": overview.get("AnalystRatingHold"),
        "Sell": overview.get("AnalystRatingSell"),
        "Strong Sell": overview.get("AnalystRatingStrongSell"),
    }

    result["technical"] = {}
    for label, interval in INTERVALS.items():
        result["technical"][label] = {}
        if interval == "daily":
            price_data = fetch_data(symbol, "TIME_SERIES_DAILY", interval)
            price_key = "Time Series (Daily)"
        else:
            price_data = fetch_data(symbol, "TIME_SERIES_INTRADAY", interval, {"outputsize": "compact"})
            price_key = f"Time Series ({interval})"

        result["technical"][label]["price_volume"] = extract_latest(price_data, price_key)
        result["technical"][label]["rsi"] = extract_latest(fetch_data(symbol, "RSI", interval, {"series_type": "close", "time_period": 14}), "Technical Analysis: RSI")
        result["technical"][label]["macd"] = extract_latest(fetch_data(symbol, "MACD", interval, {"series_type": "close"}), "Technical Analysis: MACD")
        result["technical"][label]["ema50"] = extract_latest(fetch_data(symbol, "EMA", interval, {"series_type": "close", "time_period": 50}), "Technical Analysis: EMA")
        result["technical"][label]["ema200"] = extract_latest(fetch_data(symbol, "EMA", interval, {"series_type": "close", "time_period": 200}), "Technical Analysis: EMA")

    result["gpt_analysis"] = analyze_with_gpt(symbol, result["technical"], lang)
    return result
