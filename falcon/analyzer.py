import yfinance as yf
import ta
from yahooquery import Screener
from yahooquery import Ticker
import pandas as pd
import re
import openai
import requests
import time
from datetime import datetime, timedelta

client = openai.OpenAI(api_key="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")
API_KEYAlpha = "18G3FKSI7UZWQ2Y"

def get_vix_level():
    try:
        vix = yf.Ticker("^VIX").history(period="1d", interval="1m")
        if vix.empty:
            return None
        return round(vix['Close'].iloc[-1], 2)
    except Exception as e:
        print(f"⚠️ Gagal ambil VIX: {e}")
        return None

def rephrase_with_gpt(prompt, context="general"):
    system_message = {
        "general": "Kamu adalah asisten pintar untuk edukasi saham dan analisis pasar. Jawablah dengan bahasa sederhana.",
        "scalping": "Kamu adalah analis teknikal profesional. Jelaskan apakah saham-saham ini layak untuk scalping.",
        "income": "Kamu adalah penasihat keuangan. Berikan rekomendasi saham dengan dividend yield tinggi dan volatilitas rendah untuk investor konservatif yang fokus pada pendapatan."
    }[context]

    response = client.chat.completions.create(
        model="gpt-4o",
        messages=[
            {"role": "system", "content": system_message},
            {"role": "user", "content": prompt}
        ],
        temperature=0.7,
        max_tokens=500
    )

    return response.choices[0].message.content.strip()

def get_price(ticker):
    try:
        ticker = ticker.upper()
        stock = yf.Ticker(ticker)
        hist = stock.history(period="1d")
        if hist.empty:
            return f"Harga untuk {ticker} tidak ditemukan."

        last_price = hist["Close"].iloc[-1]
        return f"Harga terakhir saham {ticker} adalah ${round(last_price, 2)}"
    except Exception as e:
        return f"Gagal mengambil harga {ticker}: {e}"

def extract_ticker(text):
    tickers = re.findall(r"\b[A-Z]{1,5}\b", text.upper())
    common = {"HARGA", "SAHAM", "BERAPA"}
    valid = [t for t in tickers if t not in common]
    return valid[0] if valid else None

def get_top_gainers():
    s = Screener()
    gainers = s.get_screeners('day_gainers', count=50)
    tickers = [stock['symbol'] for stock in gainers['day_gainers']['quotes']]
    return tickers

def get_top_options_quick_profit(min_volume=5000, top_n=10):
    # Ambil ticker dari top gainers
    tickers = get_top_gainers()
    
    all_options = []

    # Loop setiap ticker & ambil option chain expiry terdekat
    for t in tickers:
        try:
            tk = Ticker(t)
            
            # Cek apakah ticker punya options
            if not hasattr(tk, "options") or not tk.options:
                print(f"⏭️ Skip {t}, tidak ada options")
                continue
            
            expiries = tk.options
            nearest_expiry = expiries[0]  # expiry paling dekat
            
            chain = tk.option_chain(nearest_expiry)
            
            # Gabungkan calls & puts
            options_data = chain.calls.to_dict('records') + chain.puts.to_dict('records')
            
            # Filter hanya volume > min_volume
            for opt in options_data:
                if opt['volume'] and opt['volume'] > min_volume:
                    all_options.append({
                        "symbol": t,
                        "contractSymbol": opt['contractSymbol'],
                        "type": "Call" if "C" in opt['contractSymbol'] else "Put",
                        "strike": opt['strike'],
                        "lastPrice": opt['lastPrice'],
                        "volume": opt['volume'],
                        "openInterest": opt['openInterest'],
                        "impliedVolatility": opt['impliedVolatility']
                    })
        
        except Exception as e:
            print(f"⚠️ Error fetching {t}: {e}")
    
    # Sort by volume descending & ambil top N
    top_options = sorted(all_options, key=lambda x: x['volume'], reverse=True)[:top_n]
    
    return top_options

def run_stock_analysis():
    s = Screener()
    gainers = s.get_screeners('day_gainers', count=50)
    tickers = [stock['symbol'] for stock in gainers['day_gainers']['quotes']]
    print(f"✅ Top Gainers Today: {tickers}")

    results = []
    oversold_candidates = []

    for ticker in tickers:
        try:
            data = yf.download(ticker, period="5d", interval="5m", progress=False, auto_adjust=False)
            if data.empty:
                continue
            data = data.dropna()

            close_series = pd.Series(data['Close'].to_numpy().flatten(), index=data.index)
            high_series  = pd.Series(data['High'].to_numpy().flatten(), index=data.index)
            low_series   = pd.Series(data['Low'].to_numpy().flatten(), index=data.index)

            data['rsi'] = ta.momentum.RSIIndicator(close_series, window=14).rsi()
            macd = ta.trend.MACD(close_series)
            data['macd'] = macd.macd()
            data['atr'] = ta.volatility.AverageTrueRange(high=high_series, low=low_series, close=close_series, window=14).average_true_range()

            data = data.dropna()
            if data.empty:
                continue

            last_row = data.iloc[-1]
            first_price = float(data['Close'].iloc[0].item())

            try:
                price = float(last_row['Close'].item())
            except:
                print(f"⚠️ {ticker} harga tidak valid: {last_row['Close']}")
                continue

            percent_change = round(((price - first_price) / first_price) * 100, 2)

            if price <= 0:
                print(f"⚠️ {ticker} harga tidak valid (<=0): {price}")
                continue

            rsi_val = round(float(last_row['rsi'].item()), 2)
            macd_val = round(float(last_row['macd'].item()), 2)
            atr_val = round(float(last_row['atr'].item()), 2)

            info = yf.Ticker(ticker).info
            market_cap = info.get("marketCap", "N/A")
            div_yield = round(info.get("dividendYield", 0) * 100, 2)
            beta = round(info.get("beta", 1), 2)

            if rsi_val < 30:
                oversold_candidates.append({
                    'symbol': ticker,
                    'price': price,
                    'rsi': rsi_val,
                    'percent_change': percent_change
                })

            score = 0
            if rsi_val < 30:
                score += 3
            elif rsi_val > 70:
                score -= 2
            else:
                score += 1

            if macd_val > 0:
                score += 2
            else:
                score -= 1

            if percent_change > 5:
                score += 2
            elif percent_change > 0:
                score += 1
            else:
                score -= 1

            if atr_val > 1:
                score -= 1
            else:
                score += 1

            if div_yield < 3 or beta > 1:
                continue

            results.append({
                'symbol': ticker,
                'price': price,
                'rsi': rsi_val,
                'macd': macd_val,
                'atr': atr_val,
                'market_cap': market_cap,
                'percent_change': percent_change,
                'dividend_yield': div_yield,
                'beta': beta,
                'score': score
            })

        except Exception as e:
            print(f"⚠️ Error {ticker}: {e}")

    if oversold_candidates:
        print("\n Saham Oversold (RSI < 30) → potensi rebound:")
        for stock in oversold_candidates:
            print(f" {stock['symbol']} - Price: ${stock['price']} | RSI: {stock['rsi']} | Change: {stock['percent_change']}%")
    else:
        print("\n Tidak ada saham oversold hari ini.")

    # Pilih top 5 saham terbaik
    top_5 = sorted(results, key=lambda x: x['score'], reverse=True)[:5]

    stock_summary = "\n".join([
        f"{stock['symbol']}: Price ${stock['price']}, RSI {stock['rsi']}, MACD {stock['macd']}, ATR ${stock['atr']}, Change {stock['percent_change']}%, Market Cap ${stock['market_cap']}, Dividend Yield {stock['dividend_yield']}%, Score {stock['score']}"
        for stock in top_5
    ])

    return top_5, stock_summary, oversold_candidates

def get_top_gainers_list(limit=30):
    """Ambil daftar Top Gainers hari ini dari Yahoo Finance"""
    try:
        s = Screener()
        gainers = s.get_screeners('day_gainers', count=limit)
        tickers = [stock['symbol'] for stock in gainers['day_gainers']['quotes']]
        print(f" Ditemukan {len(tickers)} Top Gainers hari ini: {tickers}")
        return tickers
    except Exception as e:
        print(f"⚠️ Gagal ambil top gainers: {e}")
        return []

def bullish_crossover(lookback=300, check_days=10, limit=30):
    """
    Ambil top gainers hari ini -> cek apakah mengalami bullish crossover EMA50 > EMA200
    dalam X hari terakhir.
    """
    from yahooquery import Screener
    s = Screener()
    gainers = s.get_screeners('day_gainers', count=limit)
    tickers = [stock['symbol'] for stock in gainers['day_gainers']['quotes']]

    bullish_list = []

    for ticker in tickers:
        try:
            df = yf.download(
                ticker,
                period=f"{lookback}d",
                interval="1d",
                progress=False,
                auto_adjust=True
            )

            if df.empty:
                continue

            df["EMA50"] = df["Close"].ewm(span=50, adjust=False).mean()
            df["EMA200"] = df["Close"].ewm(span=200, adjust=False).mean()

            df["diff"] = df["EMA50"] - df["EMA200"]
            df["signal"] = df["diff"].apply(lambda x: 1 if x > 0 else -1)
            df["crossover"] = df["signal"].diff()

            golden_crosses = df[df["crossover"] == 2]

            if not golden_crosses.empty:
                last_cross_date = golden_crosses.index[-1].date()
                last_price = df["Close"].iloc[-1].item()

                if (df.index[-1].date() - last_cross_date).days <= check_days:
                    bullish_list.append({
                        "symbol": ticker,
                        "date": str(last_cross_date),
                        "price": round(last_price, 2)
                    })

        except Exception as e:
            print(f"⚠️ {ticker} error: {e}")
            continue

    return bullish_list

def get_energy_sector_tickers():
    url = "https://en.wikipedia.org/wiki/List_of_S%26P_500_companies"
    tables = pd.read_html(url)
    df = tables[0]
    return df[df['GICS Sector'] == 'Energy']['Symbol'].tolist()

def get_top_options_for_ticker(ticker):
    t = yf.Ticker(ticker)
    expirations = t.options
    if not expirations:
        return pd.DataFrame()
    
    expiry = expirations[0]  # expiry terdekat
    opt_chain = t.option_chain(expiry)
    
    # gabungkan calls & puts
    calls = opt_chain.calls.copy()
    puts = opt_chain.puts.copy()
    calls["type"] = "CALL"
    puts["type"] = "PUT"
    
    options = pd.concat([calls, puts])
    options["score"] = options["openInterest"] * options["volume"]
    return options.sort_values("score", ascending=False).head(3).assign(symbol=ticker)

def get_top_energy_options():
    energy_tickers = get_energy_sector_tickers()
    all_options = []

    for ticker in energy_tickers:
        try:
            df = get_top_options_for_ticker(ticker)
            if not df.empty:
                all_options.append(df)
        except Exception as e:
            print(f"⚠️ {ticker} gagal fetch options: {e}")

    if not all_options:
        return None

    combined = pd.concat(all_options)
    # Pilih 5 opsi terbaik di sektor energi
    top_5 = combined.sort_values("score", ascending=False).head(5)
    return top_5[["symbol", "type", "contractSymbol", "strike", "lastPrice", "volume", "openInterest", "impliedVolatility"]]

ev_auto_tickers = [
    "TSLA", "GM", "F", "STLA", "TM", "HMC", "LCID", "RIVN",
    "NIO", "LI", "XPEV",
    "CHPT", "BLNK", "EVGO"
]

def get_top_ev_automotive_options(min_volume=100, top_n=5):
    """
    Cari top Call/Put options sektor otomotif (EV-related) dari curated list ev_auto_tickers.
    ✅ Ambil max 3 expiry terdekat biar gak kosong
    ✅ Filter volume setelah semua expiry digabung
    """
    print(f"✅ Using curated EV & Automotive tickers: {len(ev_auto_tickers)} symbols")

    all_options = []

    for ticker in ev_auto_tickers:
        try:
            t = yf.Ticker(ticker)
            expirations = t.options[:3]  # Ambil max 3 expiry terdekat

            if not expirations:
                print(f"⏭️ Skip {ticker}, tidak ada expirations")
                continue

            opts_per_ticker = []

            for expiry in expirations:
                try:
                    chain = t.option_chain(expiry)
                    if not chain.calls.empty:
                        opts_per_ticker.append(chain.calls.assign(type="CALL", expiry=expiry))
                    if not chain.puts.empty:
                        opts_per_ticker.append(chain.puts.assign(type="PUT", expiry=expiry))
                except Exception as e:
                    print(f"⚠️ {ticker} expiry {expiry} error: {e}")

            if not opts_per_ticker:
                print(f"⏭️ Skip {ticker}, semua expiry kosong")
                continue

            # Gabungkan semua expiry untuk ticker ini
            merged_opts = pd.concat(opts_per_ticker)

            # Filter hanya opsi yang likuid
            merged_opts = merged_opts[merged_opts["volume"] > min_volume]
            if merged_opts.empty:
                print(f"⏭️ Skip {ticker}, tidak ada opsi likuid (vol > {min_volume})")
                continue

            # Tambahkan score untuk ranking
            merged_opts["score"] = merged_opts["volume"] * merged_opts["openInterest"]
            merged_opts["symbol"] = ticker

            all_options.append(merged_opts)

        except Exception as e:
            print(f"⚠️ Error fetching {ticker}: {e}")

    if not all_options:
        print("❌ Tidak ada opsi likuid di sektor otomotif/EV.")
        return None

    # Gabungkan semua ticker
    combined = pd.concat(all_options)

    # Sort berdasarkan likuiditas (volume * openInterest)
    top_ev_opts = combined.sort_values("score", ascending=False).head(top_n)

    # Return kolom penting saja
    return top_ev_opts[[
        "symbol", "expiry", "type", "contractSymbol",
        "strike", "lastPrice", "volume",
        "openInterest", "impliedVolatility"
    ]]

def get_nasdaq100_tickers():
    url = "https://en.wikipedia.org/wiki/Nasdaq-100"
    tables = pd.read_html(url)
    df = tables[4]
    return df['Ticker'].tolist()

def get_top_calls_for_ticker(ticker):
    t = yf.Ticker(ticker)
    expirations = t.options
    if not expirations:
        return pd.DataFrame()
    # ambil expiry terdekat
    opt_chain = t.option_chain(expirations[0])
    calls = opt_chain.calls.copy()
    calls["score"] = calls["openInterest"] * calls["volume"]
    return calls.sort_values("score", ascending=False).head(3).assign(symbol=ticker)

def get_top_5_ai_hardware():
    ai_tickers = get_nasdaq100_tickers()
    all_calls = []
    for ticker in ai_tickers:
        try:
            df = get_top_calls_for_ticker(ticker)
            if not df.empty:
                all_calls.append(df)
        except Exception as e:
            print(f"⚠️ {ticker} gagal fetch options: {e}")

    if not all_calls:
        return None

    combined = pd.concat(all_calls)
    top_5 = combined.sort_values("score", ascending=False).head(5)
    return top_5[["symbol", "contractSymbol", "strike", "lastPrice", "volume", "openInterest", "impliedVolatility"]]

def get_etf_tickers_from_wiki():
    url = "https://en.wikipedia.org/wiki/List_of_exchange-traded_funds"
    tables = pd.read_html(url)

    for df in tables:
        if "Ticker" in df.columns:
            return df["Ticker"].dropna().tolist()

    return []

def get_top_weekly_options(ticker, top_n=3):
    today = datetime.today().date()
    t = yf.Ticker(ticker)
    expirations = t.options
    if not expirations:
        return pd.DataFrame()
    
    # Cari expiry ≤ 7 hari (weekly)
    weekly_expiry = [
        d for d in expirations 
        if datetime.strptime(d, "%Y-%m-%d").date() <= today + timedelta(days=7)
    ]
    
    expiry = weekly_expiry[0] if weekly_expiry else expirations[0]

    opt_chain = t.option_chain(expiry)
    
    calls = opt_chain.calls.copy()
    puts = opt_chain.puts.copy()
    calls["type"] = "CALL"
    puts["type"] = "PUT"
    
    df = pd.concat([calls, puts])
    df["score"] = df["openInterest"] * df["volume"]
    
    return df.sort_values("score", ascending=False).head(top_n).assign(symbol=ticker, expiry=expiry)

def get_roa_and_5y_sales_growth(symbol):
    """Ambil ROA & Sales Growth 5Y dari Alpha Vantage"""
    url_overview = f"https://www.alphavantage.co/query?function=OVERVIEW&symbol={symbol}&apikey={API_KEYAlpha}"
    url_income = f"https://www.alphavantage.co/query?function=INCOME_STATEMENT&symbol={symbol}&apikey={API_KEYAlpha}"

    overview_data = requests.get(url_overview).json()
    income_data = requests.get(url_income).json()

    roa_raw = overview_data.get("ReturnOnAssetsTTM", None)
    roa_percent = float(roa_raw) * 100 if roa_raw else None

    annual_reports = income_data.get("annualReports", [])
    sales_growth_5y_percent = None
    if len(annual_reports) >= 5:
        latest_revenue = float(annual_reports[0]["totalRevenue"])
        revenue_5y_ago = float(annual_reports[4]["totalRevenue"])
        if revenue_5y_ago != 0:
            sales_growth_5y_percent = ((latest_revenue - revenue_5y_ago) / revenue_5y_ago) * 100

    return roa_percent, sales_growth_5y_percent

def find_efficient_nasdaq100(limit=30):
    tickers = get_nasdaq100_tickers()
    print(f"✅ Total Nasdaq 100 tickers: {len(tickers)}")

    tickers = tickers[:limit]  # ambil sample biar gak lama
    efficient_candidates = []

    for ticker in tickers:
        try:
            time.sleep(12)
            
            roa, growth_5y = get_roa_and_5y_sales_growth(ticker)

            if roa is None or growth_5y is None:
                print(f"⚠️ {ticker} tidak ada data lengkap.")
                continue

            if roa > 5 and growth_5y > 0:
                efficient_candidates.append({
                    "symbol": ticker,
                    "roa_percent": round(roa, 2),
                    "sales_growth_5y_percent": round(growth_5y, 2)
                })
                print(f"✅ {ticker} ROA {roa:.2f}% | 5Y Sales Growth {growth_5y:.2f}%")

        except Exception as e:
            print(f"⚠️ Error {ticker}: {e}")

    # Ambil yang paling tinggi ROA & growth
    top_5 = sorted(efficient_candidates, key=lambda x: (x['roa_percent'], x['sales_growth_5y_percent']), reverse=True)[:5]

    summary = "\n".join([
        f"- {stock['symbol']}: ROA {stock['roa_percent']}% | 5Y Sales Growth {stock['sales_growth_5y_percent']}%"
        for stock in top_5
    ])

    return top_5, summary

if __name__ == "__main__":
    top_5, summary, oversold = run_stock_analysis()
    vix_level = get_vix_level()

    print("\n=== Analisis Saham Hari Ini ===")
    print(summary)

    if oversold:
        print("\n📉 Kandidat Oversold (RSI < 30) yang mungkin rebound:")
        for s in oversold:
            print(f"🔻 {s['symbol']} - Price ${s['price']} | RSI {s['rsi']} | Change {s['percent_change']}%")

    if vix_level is not None:
        if vix_level < 15:
            sentiment = "📈 Sentimen pasar: Bullish"
        elif vix_level < 20:
            sentiment = "😐 Sentimen pasar: Netral"
        else:
            sentiment = "📉 Sentimen pasar: Bearish"
        print(f"\n🌡️ VIX hari ini: {vix_level} → {sentiment}")
    else:
        print("\n⚠️ Gagal mengambil data VIX.")