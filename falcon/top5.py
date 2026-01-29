# import yfinance as yf
# import ta
# from yahooquery import Screener

# # 1️⃣ Ambil Top Gainers Otomatis
# def get_top_gainers():
#     s = Screener()
#     gainers = s.get_screeners('day_gainers', count=10)
#     tickers = [stock['symbol'] for stock in gainers['day_gainers']['quotes']]
#     return tickers

# tickers = get_top_gainers()
# print(f"✅ Top Gainers Today: {tickers}")

# results = []

# # 2️⃣ Loop Saham & Hitung RSI + MACD
# for ticker in tickers:
#     try:
#         data = yf.download(ticker, period="5d", interval="5m", progress=False, auto_adjust=False)

#         if data.empty:
#             print(f"⚠️ {ticker} data kosong")
#             continue

#         data = data.dropna()
#         close_prices = data['Close'].squeeze()

#         data['rsi'] = ta.momentum.RSIIndicator(close_prices, window=14).rsi()
#         macd = ta.trend.MACD(close_prices)
#         data['macd'] = macd.macd()

#         data = data.dropna()
#         if data.empty:
#             print(f"⚠️ {ticker} data indikator kosong")
#             continue

#         last_row = data.iloc[-1]

#         rsi_val = round(last_row['rsi'].item(), 2)
#         macd_val = round(last_row['macd'].item(), 2)
#         price = round(last_row['Close'].item(), 2)

#         score = 0
#         if rsi_val < 30:
#             score += 2
#         if macd_val > 0:
#             score += 2

#         results.append({
#             'symbol': ticker,
#             'price': price,
#             'rsi': rsi_val,
#             'macd': macd_val,
#             'score': score
#         })

#     except Exception as e:
#         print(f"⚠️ Error {ticker}: {e}")

# # 3️⃣ Ambil Top 5 Berdasarkan Skor
# top_5 = sorted(results, key=lambda x: x['score'], reverse=True)[:5]

# print("\n📈 Top 5 Stocks for Intraday Quick Returns (YahooQuery + YFinance):")
# for stock in top_5:
#     print(f"{stock['symbol']} | Price: ${stock['price']} | RSI: {stock['rsi']} | MACD: {stock['macd']} | Score: {stock['score']}")

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

import yfinance as yf
import ta
import time

# 🔧 Setup Chrome Headless
chrome_options = Options()
chrome_options.add_argument(r'--user-data-dir="/Users/diajeng/Library/Application Support/Google/Chrome"')
chrome_options.add_argument('--profile-directory=Default')
chrome_options.add_argument("--start-maximized")
driver = webdriver.Chrome(options=chrome_options)

# 1️⃣ Scrape Top Gainers dari TradingView
url = "https://www.tradingview.com/markets/stocks-usa/market-movers-gainers/"
driver.get(url)

try:
    WebDriverWait(driver, 15).until(
        EC.presence_of_all_elements_located((By.CSS_SELECTOR, "a[class*='tv-screener__symbol']")
    )
    )
    time.sleep(3)  # Tunggu ekstra (kadang lambat)

    elements = driver.find_elements(By.CSS_SELECTOR, "a[class*='tv-screener__symbol']")
    tickers = list({el.text.strip() for el in elements if el.text.strip() != ""})[:10]

finally:
    driver.quit()

print(f"✅ Top Gainers (TradingView): {tickers}")

# 2️⃣ Loop Data YFinance & Hitung RSI MACD
results = []

for ticker in tickers:
    try:
        df = yf.download(ticker, period="5d", interval="5m", progress=False, auto_adjust=False)
        if df.empty:
            continue

        df.dropna(inplace=True)

        close = df['Close']
        df['rsi'] = ta.momentum.RSIIndicator(close, window=14).rsi()
        macd = ta.trend.MACD(close)
        df['macd'] = macd.macd()

        df.dropna(inplace=True)
        last = df.iloc[-1]

        rsi_val = round(last['rsi'], 2)
        macd_val = round(last['macd'], 2)
        price = round(last['Close'], 2)

        score = 0
        if rsi_val < 30:
            score += 2
        if macd_val > 0:
            score += 2

        results.append({
            'symbol': ticker,
            'price': price,
            'rsi': rsi_val,
            'macd': macd_val,
            'score': score
        })

    except Exception as e:
        print(f"⚠️ Error {ticker}: {e}")

# 3️⃣ Top 5 Saham
top5 = sorted(results, key=lambda x: x['score'], reverse=True)[:5]

print("\n📈 Top 5 Saham Layak Buy Hari Ini:")
for stock in top5:
    print(f"{stock['symbol']} | Price: ${stock['price']} | RSI: {stock['rsi']} | MACD: {stock['macd']} | Score: {stock['score']}")