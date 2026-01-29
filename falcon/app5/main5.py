import os
import json
import asyncio
import random
import logging
from datetime import datetime, timedelta
from typing import Optional, Dict, Any, List

from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse

import httpx
import redis.asyncio as aioredis
from dotenv import load_dotenv

# ---------------- CONFIG ----------------
load_dotenv()
ALPHA_KEY = os.getenv("ALPHA_KEY")
REDIS_HOST = os.getenv("REDIS_HOST", "localhost")
REDIS_PORT = int(os.getenv("REDIS_PORT", 6379))

MAX_CONCURRENT_REQUESTS = int(os.getenv("MAX_CONCURRENT_REQUESTS", 6))
REQUEST_DELAY = float(os.getenv("REQUEST_DELAY", 0.05))
OSC_DELAY_MIN = float(os.getenv("OSC_DELAY_MIN", 0.5))
OSC_DELAY_MAX = float(os.getenv("OSC_DELAY_MAX", 1.0))

MAX_SYMBOLS_REQUEST = int(os.getenv("MAX_SYMBOLS_REQUEST", 500))
MAX_OUTPUT_SYMBOLS = int(os.getenv("MAX_OUTPUT_SYMBOLS", 100))

logger = logging.getLogger("main5_fixed")
logging.basicConfig(level=logging.INFO)

# ---------------- REDIS ----------------
redis_client = aioredis.Redis(host=REDIS_HOST, port=REDIS_PORT, db=0, decode_responses=True)

async def redis_get(key: str):
    """Asynchronously gets a value from Redis and decodes it from JSON."""
    try:
        v = await redis_client.get(key)
        return json.loads(v) if v else None
    except Exception as e:
        logger.warning("Redis GET error for %s: %s", key, e)
        return None

async def redis_set(key: str, value, ttl: Optional[int] = None):
    """Asynchronously sets a value in Redis, serializing it to JSON."""
    try:
        data = json.dumps(value)
        if ttl:
            await redis_client.set(key, data, ex=int(ttl))
        else:
            await redis_client.set(key, data)
    except Exception as e:
        logger.warning("Redis SET error for %s: %s", key, e)

# ---------------- FASTAPI & HTTP client ----------------
app = FastAPI()
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

http_client = httpx.AsyncClient(timeout=30.0)
semaphore = asyncio.Semaphore(MAX_CONCURRENT_REQUESTS)
AV_BASE = "https://www.alphavantage.co/query"


async def guarded_get(url: str, params: Optional[Dict[str, Any]] = None) -> Optional[httpx.Response]:
    """Makes a rate-limited, semaphore-guarded HTTP GET request."""
    async with semaphore:
        try:
            resp = await http_client.get(url, params=params)
            await asyncio.sleep(REQUEST_DELAY)
            return resp
        except Exception as e:
            logger.warning("HTTP request failed for %s - %s", url, e)
            return None

# ---------------- Listing Symbols ----------------
async def get_listing_symbols(limit: int = MAX_SYMBOLS_REQUEST) -> List[str]:
    """Fetches a list of stock symbols, with caching."""
    cache_key = f"symbols:{limit}"
    cached = await redis_get(cache_key)
    if cached:
        return cached
    params = {"function": "LISTING_STATUS", "apikey": ALPHA_KEY}
    r = await guarded_get(AV_BASE, params=params)
    if not r or r.status_code != 200:
        return []
    try:
        lines = r.text.splitlines()
        symbols = [line.split(",")[0] for line in lines[1:] if line.strip()]
        result = symbols[:limit]
        await redis_set(cache_key, result, ttl=30 * 24 * 3600)
        return result
    except Exception as e:
        logger.warning("Failed parsing listing_status: %s", e)
        return []

# ---------------- Overview ----------------
async def get_overview(symbol: str) -> Dict[str, Any]:
    """Fetches company overview data for a symbol, with caching."""
    cache_key = f"overview:{symbol}"
    cached = await redis_get(cache_key)
    if cached:
        return cached
    params = {"function": "OVERVIEW", "symbol": symbol, "apikey": ALPHA_KEY}
    r = await guarded_get(AV_BASE, params=params)
    if r and r.status_code == 200:
        try:
            data = r.json()
            if data and "Name" in data: # Basic validation
                await redis_set(cache_key, data, ttl=24 * 3600)
                return data
        except Exception as e:
            logger.warning("Overview parse error %s: %s", symbol, e)
    return {}

# ---------------- Time Series ----------------
async def get_time_series(symbol: str) -> Optional[Dict[str, Any]]:
    """Fetches daily adjusted time series data, with caching."""
    cache_key = f"ts:{symbol}"
    cached = await redis_get(cache_key)
    if cached:
        return cached
    params = {"function": "TIME_SERIES_DAILY_ADJUSTED", "symbol": symbol, "apikey": ALPHA_KEY}
    r = await guarded_get(AV_BASE, params=params)
    if r and r.status_code == 200:
        try:
            data = r.json()
            if "Time Series (Daily)" in data: # Basic validation
                await redis_set(cache_key, data, ttl=60 * 60)
                return data
        except Exception as e:
            logger.warning("TS parse error %s: %s", symbol, e)
    return None

# ---------------- NEWS SENTIMENT & INSIDER ----------------
async def get_news_sentiment(symbol: str) -> List[Dict[str, Any]]:
    """Fetches news sentiment data, with caching."""
    cache_key = f"news:{symbol}"
    cached = await redis_get(cache_key)
    if cached is not None:
        return cached
    params = {"function": "NEWS_SENTIMENT", "tickers": symbol, "apikey": ALPHA_KEY}
    r = await guarded_get(AV_BASE, params=params)
    if r and r.status_code == 200:
        try:
            data = r.json()
            feed = data.get("feed", [])
            await redis_set(cache_key, feed, ttl=60 * 60)
            return feed
        except Exception as e:
            logger.warning("News parse error %s: %s", symbol, e)
    return []

async def get_insider_transactions(symbol: str) -> List[Dict[str, Any]]:
    """Fetches insider transaction data, with caching."""
    cache_key = f"insider:{symbol}"
    cached = await redis_get(cache_key)
    if cached is not None:
        return cached
    params = {"function": "INSIDER_TRANSACTIONS", "symbol": symbol, "apikey": ALPHA_KEY}
    r = await guarded_get(AV_BASE, params=params)
    if r and r.status_code == 200:
        try:
            # The API returns a CSV, not JSON
            lines = r.text.strip().splitlines()
            if len(lines) < 2:
                return []
            header = [h.strip() for h in lines[0].split(',')]
            transactions = []
            for row in lines[1:]:
                values = row.split(',')
                transactions.append(dict(zip(header, values)))
            
            await redis_set(cache_key, transactions, ttl=24 * 3600)
            return transactions
        except Exception as e:
            logger.warning("Insider parse error %s: %s", symbol, e)
    return []

# ---------------- Oscillators ----------------
async def get_latest_value_osc(symbol: str, function: str, key_name: str, time_period: Optional[int] = None, retries: int = 2) -> Optional[float]:
    """Fetches the latest value from a technical oscillator indicator."""
    cache_key = f"osc:{symbol}:{function}"
    cached = await redis_get(cache_key)
    if cached is not None:
        return cached

    params = {"function": function, "symbol": symbol, "apikey": ALPHA_KEY, "interval": "daily", "series_type": "close"}
    if time_period:
        params["time_period"] = time_period

    for attempt in range(retries):
        r = await guarded_get(AV_BASE, params=params)
        if r and r.status_code == 200:
            try:
                data = r.json()
                ta_key = next((k for k in data if "Technical Analysis" in k), None)
                if ta_key and data[ta_key]:
                    technicals = data[ta_key]
                    latest_date = sorted(technicals.keys())[-1]
                    val_str = technicals[latest_date].get(key_name)
                    if val_str is not None:
                        fval = float(val_str)
                        await redis_set(cache_key, fval, ttl=86400)
                        return fval
            except (ValueError, KeyError, IndexError, Exception) as e:
                logger.debug("Osc parse error %s %s attempt %d: %s", symbol, function, attempt, e)
        await asyncio.sleep(random.uniform(OSC_DELAY_MIN, OSC_DELAY_MAX))

    await redis_set(cache_key, None, ttl=300) # Cache failure
    return None

async def get_oscillators(symbol: str) -> Dict[str, Optional[float]]:
    """Fetches a dictionary of common oscillator values."""
    tasks = {
        "rsi": asyncio.create_task(get_latest_value_osc(symbol, "RSI", "RSI", time_period=14)),
        "stoch": asyncio.create_task(get_latest_value_osc(symbol, "STOCH", "SlowD")),
        "williams": asyncio.create_task(get_latest_value_osc(symbol, "WILLR", "WILLR", time_period=14)),
        "cci": asyncio.create_task(get_latest_value_osc(symbol, "CCI", "CCI", time_period=20)),
    }
    results = await asyncio.gather(*tasks.values())
    return dict(zip(tasks.keys(), results))

# ---------------- Technicals (MACD, BBANDS, OBV) ----------------
async def get_technical_latest_row(function: str, symbol: str, extra_params: Optional[Dict[str, Any]] = None, retries: int = 2, cache_ttl: int = 86400) -> Optional[Dict[str, Any]]:
    """Fetches the entire latest row from a technical indicator."""
    cache_key = f"tech_row:{function}:{symbol}"
    cached = await redis_get(cache_key)
    if cached is not None:
        return cached

    params = {"function": function, "symbol": symbol, "interval": "daily", "apikey": ALPHA_KEY}
    if extra_params:
        params.update(extra_params)

    for attempt in range(retries):
        r = await guarded_get(AV_BASE, params=params)
        if r and r.status_code == 200:
            try:
                data = r.json()
                ta_key = next((k for k in data.keys() if "technical analysis" in k.lower()), None)
                if ta_key and data[ta_key]:
                    ta = data[ta_key]
                    latest_date = sorted(ta.keys())[-1]
                    latest_row = ta[latest_date]
                    await redis_set(cache_key, latest_row, ttl=cache_ttl)
                    return latest_row
            except (ValueError, KeyError, IndexError, Exception) as e:
                logger.debug("Technical parse error %s %s: %s", function, symbol, e)
        await asyncio.sleep(0.5)
    return None

# ---------------- Analysis helpers ----------------
def get_moving_avg_score(price, ma50, ma200) -> str:
    """Calculates a score based on price vs. moving averages."""
    try:
        price, ma50, ma200 = float(price), float(ma50), float(ma200)
        if price > ma50 and price > ma200: return "Strong Buy"
        if price > ma50: return "Buy" # price < ma200
        if price < ma200: return "Sell" # price < ma50
        return "Neutral" # price < ma50 and price > ma200
    except (ValueError, TypeError):
        return "❓"

def market_cap(value) -> str:
    """Formats a market cap value into a human-readable string."""
    try:
        val = float(value)
        if val >= 1e9: return f"${val/1e9:.2f}B"
        if val >= 1e6: return f"${val/1e6:.2f}M"
        if val >= 1e3: return f"${val/1e3:.2f}K"
        return f"${val:.0f}"
    except (ValueError, TypeError):
        return ""

def get_oscillator_score(latest: Dict[str, Optional[float]]) -> str:
    """Calculates a consensus score from multiple oscillators."""
    score, total = 0, 0
    if latest.get('rsi') is not None:
        total += 1
        if latest['rsi'] < 30: score += 1
        elif latest['rsi'] > 70: score -= 1
    if latest.get('stoch') is not None:
        total += 1
        if latest['stoch'] < 20: score += 1
        elif latest['stoch'] > 80: score -= 1
    if latest.get('williams') is not None:
        total += 1
        if latest['williams'] < -80: score += 1
        elif latest['williams'] > -20: score -= 1
    if latest.get('cci') is not None:
        total += 1
        if latest['cci'] < -100: score += 1
        elif latest['cci'] > 100: score -= 1
    if total == 0: return "❓"
    if score == total: return "Strong Buy"
    if score > 0: return "Buy"
    if score == -total: return "Strong Sell"
    if score < 0: return "Sell"
    return "Neutral"

def get_technical_analysis_score(ta: Dict[str, Optional[float]]) -> Dict[str, Any]:
    """Calculates a summary score from various technical indicators."""
    score, reasons = 0, []
    # RSI
    if ta.get("rsi") is not None:
        if ta["rsi"] > 70: score -= 1; reasons.append("RSI: Overbought")
        elif ta["rsi"] < 30: score += 1; reasons.append("RSI: Oversold")
        else: reasons.append("RSI: Neutral")
    # MACD
    if ta.get("macd") is not None and ta.get("macd_signal") is not None:
        if ta["macd"] > ta["macd_signal"]: score += 1; reasons.append("MACD: Bullish")
        else: score -= 1; reasons.append("MACD: Bearish")
    # BBands
    if ta.get("close") is not None and ta.get("bb_lower") is not None and ta.get("bb_upper") is not None:
        if ta["close"] < ta["bb_lower"]: score += 1; reasons.append("BB: Oversold")
        elif ta["close"] > ta["bb_upper"]: score -= 1; reasons.append("BB: Overbought")
        else: reasons.append("BB: Neutral")
    # OBV
    if ta.get("obv") is not None: reasons.append("OBV: OK")

    if not reasons: return {"decision": "❓", "score": 0, "reasons": "No data"}
    
    if score >= 2: decision = "Strong Buy"
    elif score == 1: decision = "Buy"
    elif score == 0: decision = "Neutral"
    elif score == -1: decision = "Sell"
    else: decision = "Strong Sell"
    return {"decision": decision, "score": score, "reasons": " | ".join(reasons)}

def calculate_news_sentiment_score(news_feed: List[Dict[str, Any]], days: int = 7) -> float:
    """Calculates a normalized news sentiment score from recent news."""
    now = datetime.now()
    threshold = now - timedelta(days=days)
    scores: List[float] = []
    for item in news_feed:
        try:
            pub_str = item.get("time_published", "")
            pub = datetime.strptime(pub_str, "%Y%m%dT%H%M%S")
            if pub >= threshold:
                score_str = item.get("overall_sentiment_score")
                if score_str is not None:
                    scores.append(float(score_str))
        except (ValueError, TypeError):
            continue
    if not scores: return 0.5 # Neutral default
    avg = sum(scores) / len(scores)
    return round((avg + 1) / 2, 2) # Normalize from [-1, 1] to [0, 1]

def calculate_fundamental_score(data: Dict[str, Any]) -> int:
    """Calculates a score based on fundamental metrics."""
    score = 0
    def check(key, condition):
        nonlocal score
        try:
            val = float(data.get(key, 0))
            if condition(val):
                score += 1
        except (ValueError, TypeError): pass
    
    check("PERatio", lambda v: 10 <= v <= 25)
    check("PEGRatio", lambda v: 0 < v < 1)
    check("EPS", lambda v: v > 0)
    check("ProfitMargin", lambda v: v > 0.05)
    check("OperatingMarginTTM", lambda v: v > 0.05)
    check("ReturnOnAssetsTTM", lambda v: v > 0.03)
    check("ReturnOnEquityTTM", lambda v: v > 0.05)
    check("QuarterlyRevenueGrowthYOY", lambda v: v > 0)
    check("QuarterlyEarningsGrowthYOY", lambda v: v > 0)
    check("MarketCapitalization", lambda v: v > 2_000_000_000)
    return score

def calculate_analyst_consensus(overview: Dict[str, Any]) -> Optional[str]:
    """Calculates a consensus rating from analyst recommendations."""
    try:
        ratings = {
            "strong_buy": int(overview.get("AnalystRatingStrongBuy", 0)),
            "buy": int(overview.get("AnalystRatingBuy", 0)),
            "hold": int(overview.get("AnalystRatingHold", 0)),
            "sell": int(overview.get("AnalystRatingSell", 0)),
            "strong_sell": int(overview.get("AnalystRatingStrongSell", 0))
        }
        total = sum(ratings.values())
        if total == 0: return None
        
        score = (ratings["strong_buy"]*2 + ratings["buy"]*1 - ratings["sell"]*1 - ratings["strong_sell"]*2) / total
        
        if score >= 1.0: return "Strong Buy"
        if score >= 0.4: return "Buy"
        if score > -0.4: return "Hold"
        if score > -1.0: return "Sell"
        return "Strong Sell"
    except (ValueError, TypeError):
        return None

def calculate_smart_score(ma_score, oscillator_score, ta_decision, analyst_rating, insider_score, news_sentiment_score, fundamental_score) -> int:
    """Combines all sub-scores into a single 'Smart Score' from 1-10."""
    label_to_score = {"Strong Buy": 1.0, "Buy": 0.75, "Neutral": 0.5, "Sell": 0.25, "Strong Sell": 0.0, "❓": 0.5}
    
    weights = {
        "ma": 0.15, "osci": 0.15, "ta": 0.15, "analyst": 0.15,
        "insider": 0.1, "news": 0.1, "fundamental": 0.2
    }

    ma = label_to_score.get(ma_score, 0.5)
    osci = label_to_score.get(oscillator_score, 0.5)
    ta = label_to_score.get(ta_decision, 0.5)
    analyst = label_to_score.get(analyst_rating, 0.5)
    insider = insider_score if insider_score is not None else 0.5
    news = news_sentiment_score if news_sentiment_score is not None else 0.5
    fundamental = (fundamental_score if fundamental_score is not None else 5) / 10.0

    raw = (weights["ma"] * ma + weights["osci"] * osci + weights["ta"] * ta +
           weights["analyst"] * analyst + weights["insider"] * insider +
           weights["news"] * news + weights["fundamental"] * fundamental)
    
    return max(1, min(10, round(raw * 9 + 1)))

# ---------------- Per-symbol aggregation (main work) ----------------
async def process_symbol(symbol: str) -> Optional[Dict[str, Any]]:
    """
    Main processing function for a single symbol.
    It fetches all necessary data concurrently, calculates scores, and returns a result dict.
    Returns None if essential data is missing.
    """
    try:
        # --- 1. Concurrent Data Fetching ---
        tasks = {
            "overview": asyncio.create_task(get_overview(symbol)),
            "ts": asyncio.create_task(get_time_series(symbol)),
            "news": asyncio.create_task(get_news_sentiment(symbol)),
            "insider": asyncio.create_task(get_insider_transactions(symbol)),
            "oscillators": asyncio.create_task(get_oscillators(symbol)),
        }
        results = await asyncio.gather(*tasks.values())
        data = dict(zip(tasks.keys(), results))

        overview, ts_daily, news_feed, insider_tx, oscillators = (
            data["overview"], data["ts"], data["news"], data["insider"], data["oscillators"]
        )

        # --- 2. Validation and Early Exit ---
        if not overview or not overview.get("Name"):
            logger.debug(f"Skipping {symbol}: Missing or invalid overview data.")
            return None

        price = None
        try:
            if ts_daily and "Time Series (Daily)" in ts_daily:
                latest_day = sorted(ts_daily["Time Series (Daily)"].keys())[-1]
                price = float(ts_daily["Time Series (Daily)"][latest_day]["4. close"])
        except (KeyError, IndexError, ValueError, TypeError):
            pass
        
        if price is None:
            logger.debug(f"Skipping {symbol}: Could not determine latest price.")
            return None

        ma50 = overview.get("50DayMovingAverage")
        ma200 = overview.get("200DayMovingAverage")
        if not ma50 or not ma200:
            logger.debug(f"Skipping {symbol}: Missing moving average data.")
            return None

        # --- 3. Score Calculations ---
        ma_score = get_moving_avg_score(price, ma50, ma200)
        oscillator_score = get_oscillator_score(oscillators)
        
        # Fetch remaining technicals
        tech_tasks = {
            "macd": asyncio.create_task(get_technical_latest_row("MACD", symbol)),
            "bbands": asyncio.create_task(get_technical_latest_row("BBANDS", symbol, extra_params={"time_period": 20})),
            "obv": asyncio.create_task(get_technical_latest_row("OBV", symbol)),
        }
        tech_results = await asyncio.gather(*tech_tasks.values())
        tech_data = dict(zip(tech_tasks.keys(), tech_results))

        def get_val(row: Optional[Dict[str, Any]], *keys):
            if not row: return None
            for k in keys:
                if k in row and row[k] not in (None, ""):
                    try: return float(row[k])
                    except (ValueError, TypeError): continue
            return None

        ta_inputs = {
            "rsi": oscillators.get("rsi"),
            "macd": get_val(tech_data["macd"], "MACD"),
            "macd_signal": get_val(tech_data["macd"], "MACD_Signal"),
            "close": price,
            "bb_lower": get_val(tech_data["bbands"], "Real Lower Band"),
            "bb_upper": get_val(tech_data["bbands"], "Real Upper Band"),
            "obv": get_val(tech_data["obv"], "OBV")
        }
        ta_score = get_technical_analysis_score(ta_inputs)

        analyst_rating = calculate_analyst_consensus(overview)
        news_sentiment_score = calculate_news_sentiment_score(news_feed)
        fundamental_score = calculate_fundamental_score(overview)

        insider_score = 0.5
        try:
            now, threshold_date = datetime.now(), datetime.now() - timedelta(days=90)
            acq, disp = 0.0, 0.0
            for tx in insider_tx:
                try:
                    tx_date = datetime.strptime(tx.get("transactionDate", ""), "%Y-%m-%d")
                    if tx_date >= threshold_date:
                        action = tx.get("transactionCode") # 'P' for purchase, 'S' for sale
                        shares = float(tx.get("shares", 0))
                        if action == "P": acq += shares
                        elif action == "S": disp += shares
                except (ValueError, TypeError): continue
            
            if acq == 0 and disp == 0: insider_score = 0.5
            elif acq >= 2 * disp: insider_score = 1.0
            elif acq > disp: insider_score = 0.75
            elif disp > acq >= 0.5 * disp: insider_score = 0.25
            else: insider_score = 0.0
        except Exception: pass

        smart_val = calculate_smart_score(ma_score, oscillator_score, ta_score.get("decision"), analyst_rating, insider_score, news_sentiment_score, fundamental_score)

        # --- 4. Formatting Output ---
        analyst_label = "_"
        try:
            target = float(overview.get("AnalystTargetPrice"))
            analyst_diff = (target - price) / price * 100
            analyst_label = f"${target:.2f} ({analyst_diff:+.1f}%)"
        except (ValueError, TypeError, ZeroDivisionError, AttributeError): pass

        return {
            "Symbol": symbol,
            "Name": overview.get("Name", ""),
            "Price": f"${price:.2f}",
            "Moving Average Score": ma_score,
            "Technical Analysis Score": ta_score.get("decision"),
            "Oscillators Score": oscillator_score,
            "Analyst Price Target": analyst_label,
            "Smart Score": smart_val,
            "Analyst Consensus": analyst_rating,
            "Market Cap": market_cap(overview.get("MarketCapitalization", "")),
            "TA Reasons": ta_score.get("reasons")
        }

    except Exception as e:
        logger.exception("Unhandled error in process_symbol for %s: %s", symbol, e)
        return None

# ---------------- Screener endpoint ----------------
@app.get("/screener")
async def screener(limit: int = MAX_OUTPUT_SYMBOLS):
    """The main API endpoint to run the stock screener."""
    try:
        pool = await get_listing_symbols(limit=MAX_SYMBOLS_REQUEST)
        if not pool:
            return JSONResponse(status_code=503, content={"status": "error", "message": "Failed to load symbol list from provider"})

        tasks = [asyncio.create_task(process_symbol(s)) for s in pool]
        results = []
        for fut in asyncio.as_completed(tasks):
            res = await fut
            if res:
                results.append(res)
            if len(results) >= int(limit):
                # Cancel remaining tasks once we have enough results
                for task in tasks:
                    if not task.done():
                        task.cancel()
                break

        if not results:
            return JSONResponse(status_code=502, content={"status": "error", "message": "No data could be processed for any symbols."})

        # Sort results by Smart Score, descending
        results.sort(key=lambda x: x.get("Smart Score", 0), reverse=True)

        return {"status": "ok", "count": len(results), "data": results}

    except Exception as e:
        logger.exception("Fatal error in /screener endpoint: %s", e)
        return JSONResponse(status_code=500, content={"status": "error", "message": str(e)})

# ---------------- Shutdown ----------------
@app.on_event("shutdown")
async def shutdown_event():
    """Cleanly close HTTP and Redis connections on shutdown."""
    try:
        await http_client.aclose()
        await redis_client.close()
    except Exception as e:
        logger.warning("Error during shutdown: %s", e)

