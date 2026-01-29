# import base64
# import fitz
# import re
# import openai
# import requests
# import finnhub
# import yfinance as yf
# import time
# import os
# from playwright.sync_api import sync_playwright
# from selenium import webdriver
# from selenium.webdriver.chrome.options import Options
    
# # def check_zoya_api(ticker):
# #     base_url = "https://sandbox-api.zoya.finance/graphql"
# #     api_key = "sandbox-65def12f-9184-4344-bcae-e6753fef12a3"
# #     headers = {
# #         "Authorization": f"Bearer {api_key}",
# #         "Content-Type": "application/json"
# #     }

# #     query = {
# #         "query": """
# #             query getReport($symbol: String!) {
# #               basicCompliance {
# #                 report(symbol: $symbol) {
# #                   name
# #                   status
# #                   symbol
# #                   reportDate
# #                   exchange
# #                 }
# #               }
# #             }
# #         """,
# #         "variables": {
# #             "symbol": ticker.upper()
# #         }
# #     }

# #     response = requests.post(base_url, headers=headers, json=query)

# #     print("Status code:", response.status_code)
# #     print("Response JSON:", response.text)
    
# #     try:
# #         data = response.json()
# #         report = data["data"]["basicCompliance"]["report"]
# #         status = report["status"]

# #         if status == "COMPLIANT":
# #             return f"✅ Saham {report['name']} ({ticker.upper()}) HALAL menurut Zoya Finance."
# #         elif status == "NON_COMPLIANT":
# #             return f"❌ Saham {report['name']} ({ticker.upper()}) TIDAK HALAL menurut Zoya Finance."
# #         else:
# #             return f"⚠️ Status tidak diketahui: {status}"
# #     except Exception as e:
# #         return f"⚠️ Data saham {ticker.upper()} tidak ditemukan di Zoya Finance."
    
# finnhub_client = finnhub.Client(api_key="d1eb2mhr01qjssrj0ahgd1eb2mhr01qjssrj0ai0")

# def get_tradingview_full_data(ticker):
#     def get_keystats_value(page):
#         try:
#             info_map = {}

#             # Ambil container khusus company info
#             company_section = page.locator('div[data-an-widget-id="key-stats-id"]')
#             blocks = company_section.locator('div[class^="blockContent-"]')
#             count = blocks.count()

#             # Label urutan yang benar (sesuai HTML-nya)
#             label_map = {
#                 0: "Market capitalization",
#                 1: "Dividend yield (indicated)",
#                 2: "Price to earning Ratio (TTM)",
#                 3: "Basic EPS (TTM)",
#                 4: "Net Income (FY)",
#                 5: "Revenue (FY)",
#                 6: "Shares float",
#                 7: "Beta (1Y)"
#             }

#             for i in range(count):
#                 try:
#                     block = blocks.nth(i)
#                     value_node = block.locator('div[class^="apply-overflow-tooltip value-"]').first
#                     value = value_node.inner_text().strip()
#                     label = label_map.get(i, f"Unknown_{i}")
#                     info_map[label] = value
#                 except:
#                     continue

#             return info_map
#         except Exception as e:
#             print(f"⚠️ Gagal ambil info:", e)
#             return {}
        
#     def get_employees_value(page):
#         try:
#             company_section = page.locator('div[data-an-widget-id="employees-section"]')
#             blocks = company_section.locator('div[class^="blockContent-"]')
#             value_node = blocks.nth(0).locator('div[class^="apply-overflow-tooltip value-"]').first
#             return value_node.inner_text().strip()
#         except Exception as e:
#             print(f"⚠️ Gagal ambil employees info: {e}")
#             return "N/A"

#     def extract_company_info(page):
#         try:
#             company_section = page.locator('div[data-an-widget-id="company-info-id"]')
#             blocks = company_section.locator('div[class^="blockContent-"]')
#             info_map = {}
#             label_map = {
#                 0: "Sector",
#                 1: "Industry"
#             }
#             for i in range(2):
#                 block = blocks.nth(i)
#                 value_node = block.locator('div[class^="apply-overflow-tooltip value-"]').first
#                 value = value_node.inner_text().strip()
#                 label = label_map.get(i)
#                 if label:
#                     info_map[label] = value
#             return info_map
#         except Exception as e:
#             print(f"⚠️ Gagal ambil company info: {e}")
#             return {"Sector": "N/A", "Industry": "N/A"}

#     def get_description(page):
#         try:
#             page.mouse.wheel(0, 2000)
#             time.sleep(2)
#             desc_div = page.locator('div[class*="truncatedBlockText"]').first
#             return desc_div.inner_text().strip()
#         except Exception as e:
#             print(f"⚠️ Gagal ambil deskripsi: {e}")
#             return "N/A"

#     with sync_playwright() as p:
#         browser = p.chromium.launch(headless=True)
#         page = browser.new_page()
#         url = f"https://www.tradingview.com/symbols/{ticker}/"
#         print(f"🔍 Mengunjungi: {url}")
#         page.goto(url, timeout=60000)
#         time.sleep(3)

#         description = get_description(page)
#         company_info = extract_company_info(page)
#         sector = company_info.get("Sector", "N/A")
#         industry = company_info.get("Industry", "N/A")
#         employees = get_employees_value(page)
#         key_stats_info = get_keystats_value(page)
#         market_capitalization = key_stats_info.get("Market capitalization", "N/A")
#         dividend_yield = key_stats_info.get("Dividend yield (indicated)", "N/A")
#         price_earning = key_stats_info.get("Price to earning Ratio (TTM)", "N/A")
#         basic_EPS = key_stats_info.get("Basic EPS (TTM)", "N/A")
#         net_income = key_stats_info.get("Net Income (FY)", "N/A")
#         revenue = key_stats_info.get("Revenue (FY)", "N/A")
#         shares_float = key_stats_info.get("Shares float", "N/A")
#         beta = key_stats_info.get("Beta (1Y)", "N/A")

#         browser.close()

#         return {
#             "ticker": ticker,
#             "company_info": {
#                 "description": description,
#                 "sector": sector,
#                 "industry": industry,
#                 "employees": employees,
#                 "market_capitalization": market_capitalization,
#                 "dividend_yield": dividend_yield,
#                 "price_earning": price_earning,
#                 "basic_EPS": basic_EPS,
#                 "net_income": net_income,
#                 "revenue": revenue,
#                 "shares_float": shares_float,
#                 "beta": beta
#             }
#         }
    
# def get_company_info_for_streamlit(ticker):
#     data = get_tradingview_full_data(ticker)
#     company_info = data.get("company_info", {})
#     return {
#         "about": company_info.get("description", "-"),
#         "employees": company_info.get("employees", "-"),
#         "sector": company_info.get("sector", "-"),
#         "industry": company_info.get("industry", "-"),
#         "market_capitalization": company_info.get("market_capitalization", "-"),
#         "dividend_yield": company_info.get("dividend_yield", "-"),
#         "price_earning": company_info.get("price_earning", "-"),
#         "basic_EPS": company_info.get("basic_EPS", "-"),
#         "net_income": company_info.get("net_income", "-"),
#         "revenue": company_info.get("revenue", "-"),
#         "shares_float": company_info.get("shares_float", "-"),
#         "beta": company_info.get("beta", "-")
#     }


# # def get_company_info_yfinance(ticker):
# #     try:
# #         stock = yf.Ticker(ticker)
# #         print(f":inbox_tray: Mengambil data untuk ticker: {ticker}")
# #         info = stock.info
# #         company_info = {
# #             "about": info.get("longBusinessSummary", "Tidak tersedia"),
# #             "employees": info.get("fullTimeEmployees", "Tidak tersedia"),
# #             "sector": info.get("sector", "Tidak tersedia"),
# #             "eps_trailing": info.get("trailingEps", "Tidak tersedia")
# #         }
# #         return company_info
    
# #     except Exception as e:
# #         print(f":x: Gagal mengambil data untuk {ticker}: {e}")
# #         return {
# #             "about": "",
# #             "employees": "",
# #             "sector": "",
# #             "eps_trailing": ""
# #         }
    
# def get_company_info_finnhub(symbol):
#     try:
#         profile = finnhub_client.company_profile2(symbol=symbol)
#         metrics = finnhub_client.company_basic_financials(symbol=symbol, metric='all')
#         recommendation = finnhub_client.recommendation_trends(symbol=symbol)
#         if recommendation and isinstance(recommendation, list):
#             latest = recommendation[0]
#         else:
#             latest = {}
#         return {
#             "ipo": profile.get("ipo", "-"),
#             "country": profile.get("country", "-"),
#             "rating_consensus": {
#                 "strongBuy": latest.get("strongBuy", "-"),
#                 "buy": latest.get("buy", "-"),
#                 "hold": latest.get("hold", "-"),
#                 "sell": latest.get("sell", "-"),
#                 "strongSell": latest.get("strongSell", "-"),
#                 "period": latest.get("period", "-"),
#             }
#         }
    
#     except Exception as e:
#         print(f":x: Error Finnhub: {e}")
#         return {
#             "ipo": "-",
#             "country": "-",
#             "rating_consensus": {}
#         }
    
# client = openai.OpenAI(api_key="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")

# def analyze_chart(image_bytes_list, ticker, company_info):
#     # zoya_info = check_zoya_api(ticker)

#     full_prompt = f"""
#     Anda adalah seorang analis teknikal saham profesional.

#     ---

#     Saya akan mengunggah 6 gambar grafik saham {ticker} dari TradingView dengan berbagai time frame:

#     1. Gambar 1 = Timeframe 1 menit (1m)
#     2. Gambar 2 = Timeframe 3 menit (3m)
#     3. Gambar 3 = Timeframe 5 menit (5m)
#     4. Gambar 4 = Timeframe 15 menit (15m)
#     5. Gambar 5 = Timeframe 1 jam (1h)
#     6. Gambar 6 = Timeframe 1 hari (1d)

#     Setiap gambar berisi indikator teknikal seperti RSI, MACD, Volume, pola candlestick, dan support/resistance.

#     ---

#     Tugas Anda:

#     Berdasarkan pengamatan terhadap seluruh gambar, berikan **analisis menyeluruh dan ringkasan akhir saja** tanpa membahas setiap timeframe satu per satu.

#     Berikan aksi Buy atau Sell jika ada indikasi arah yang dominan.  
#     Gunakan “Hold” **hanya jika benar-benar tidak ada sinyal teknikal yang mendukung arah tertentu**, dan entry dianggap terlalu berisiko atau tidak jelas.

#     Berikan kesimpulan analisis teknikal dalam format berikut:

#     - Aksi: (Buy / Sell / Hold)
#     - Timeframe Entry: (timeframe paling optimal untuk entry saat ini)
#     - Buy Zone: (zona harga entry ideal)
#     - Target Profit: (target realistis berdasarkan analisis teknikal)
#     - Stop Loss: (level cut-loss berdasarkan support teknikal)
#     - Smart Score: (penilaian peluang dari skala 1-10)
#     - Strategi: (jelaskan pendekatan seperti buy on breakout, buy on pullback, scalping, dll)

#     Gunakan gaya penulisan profesional dan ringkas, seperti seorang analis teknikal yang berpengalaman.
#     """

#     messages = [
#         {"role": "user", "content": [{"type": "text", "text": full_prompt}]}
#     ]

#     for img_bytes in image_bytes_list:
#         base64_img = base64.b64encode(img_bytes).decode()
#         messages[0]["content"].append({
#             "type": "image_url",
#             "image_url": {
#                 "url": f"data:image/png;base64,{base64_img}"
#             }
#         })

#     response = client.chat.completions.create(
#         model="gpt-4o",
#         messages=messages,
#         max_tokens=1000,
#         temperature=0
#     )

#     return response.choices[0].message.content

import base64
import fitz
import re
import openai
import requests
import finnhub
import yfinance as yf
import time
import os
from playwright.sync_api import sync_playwright
from selenium import webdriver
from selenium.webdriver.chrome.options import Options
from datetime import datetime, timezone
    
client = openai.OpenAI(api_key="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")
finnhub_client = finnhub.Client(api_key="d1eb2mhr01qjssrj0ahgd1eb2mhr01qjssrj0ai0")

def take_tradingview_screenshots(symbol, intervals):
    chrome_options = Options()
    chrome_options.add_argument(r'--user-data-dir="/Users/diajeng/Library/Application Support/Google/Chrome"')
    chrome_options.add_argument('--profile-directory=Default')
    chrome_options.add_argument("--start-maximized")
    driver = webdriver.Chrome(options=chrome_options)

    image_bytes_list = []

    try:
        for interval in intervals:
            driver.get(f"https://www.tradingview.com/chart/?symbol={symbol}&interval={interval}")
            time.sleep(8)
            image_bytes_list.append(driver.get_screenshot_as_png())
            print(f"📸 Screenshot {symbol} {interval} diambil (RAM)")
    finally:
        driver.quit()

    return image_bytes_list

# def load_screenshots(folder_path):
#     image_paths = sorted([
#         os.path.join(folder_path, fname)
#         for fname in os.listdir(folder_path)
#         if fname.endswith(".png")
#     ])
#     image_bytes_list = []
#     for path in image_paths:
#         with open(path, "rb") as f:
#             image_bytes_list.append(f.read())
#     return image_bytes_list

def utc_timestamp():
    utc_now = datetime.now(timezone.utc)
    return {
        "date": utc_now.strftime("%Y-%m-%d"),
        "time": utc_now.strftime("%H:%M UTC"),
    }

def get_tradingview_full_data(ticker):
    def get_keystats_value(page):
        try:
            info_map = {}

            # Ambil container khusus company info
            company_section = page.locator('div[data-an-widget-id="key-stats-id"]')
            blocks = company_section.locator('div[class^="blockContent-"]')
            count = blocks.count()

            # Label urutan yang benar (sesuai HTML-nya)
            label_map = {
                0: "Market capitalization",
                1: "Dividend yield (indicated)",
                2: "Price to earning Ratio (TTM)",
                3: "Basic EPS (TTM)",
                4: "Net Income (FY)",
                5: "Revenue (FY)",
                6: "Shares float",
                7: "Beta (1Y)"
            }

            for i in range(count):
                try:
                    block = blocks.nth(i)
                    value_node = block.locator('div[class^="apply-overflow-tooltip value-"]').first
                    value = value_node.inner_text().strip()
                    label = label_map.get(i, f"Unknown_{i}")
                    info_map[label] = value
                except:
                    continue

            return info_map
        except Exception as e:
            print(f"⚠️ Gagal ambil info:", e)
            return {}
        
    def get_employees_value(page):
        try:
            company_section = page.locator('div[data-an-widget-id="employees-section"]')
            blocks = company_section.locator('div[class^="blockContent-"]')
            value_node = blocks.nth(0).locator('div[class^="apply-overflow-tooltip value-"]').first
            return value_node.inner_text().strip()
        except Exception as e:
            print(f"⚠️ Gagal ambil employees info: {e}")
            return "N/A"

    def extract_company_info(page):
        try:
            company_section = page.locator('div[data-an-widget-id="company-info-id"]')
            blocks = company_section.locator('div[class^="blockContent-"]')
            info_map = {}
            label_map = {
                0: "Sector",
                1: "Industry"
            }
            for i in range(2):
                block = blocks.nth(i)
                value_node = block.locator('div[class^="apply-overflow-tooltip value-"]').first
                value = value_node.inner_text().strip()
                label = label_map.get(i)
                if label:
                    info_map[label] = value
            return info_map
        except Exception as e:
            print(f"⚠️ Gagal ambil company info: {e}")
            return {"Sector": "N/A", "Industry": "N/A"}

    def get_description(page):
        try:
            # scroll agar tombol tampak
            page.mouse.wheel(0, 2000)
            time.sleep(1)

            # klik tombol Show more jika ada
            show_more = page.locator('//button[contains(@class,"toggleDescriptionButton-")]')
            
            if show_more.count():
                show_more.first.click()
                time.sleep(1)

            desc = page.locator('div[class*="truncatedBlockText"]').first.inner_text().strip()
            return desc
        except Exception as e:
            print(f"⚠️  Gagal ambil deskripsi: {e}")
            return "N/A"

    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        page = browser.new_page()
        url = f"https://www.tradingview.com/symbols/{ticker}/"
        print(f"🔍 Mengunjungi: {url}")
        page.goto(url, timeout=60000)
        time.sleep(3)

        description = get_description(page)
        company_info = extract_company_info(page)
        sector = company_info.get("Sector", "N/A")
        industry = company_info.get("Industry", "N/A")
        employees = get_employees_value(page)
        key_stats_info = get_keystats_value(page)
        market_capitalization = key_stats_info.get("Market capitalization", "N/A")
        dividend_yield = key_stats_info.get("Dividend yield (indicated)", "N/A")
        price_earning = key_stats_info.get("Price to earning Ratio (TTM)", "N/A")
        basic_EPS = key_stats_info.get("Basic EPS (TTM)", "N/A")
        net_income = key_stats_info.get("Net Income (FY)", "N/A")
        revenue = key_stats_info.get("Revenue (FY)", "N/A")
        shares_float = key_stats_info.get("Shares float", "N/A")
        beta = key_stats_info.get("Beta (1Y)", "N/A")

        browser.close()

        return {
            "ticker": ticker,
            "company_info": {
                "description": description,
                "sector": sector,
                "industry": industry,
                "employees": employees,
                "market_capitalization": market_capitalization,
                "dividend_yield": dividend_yield,
                "price_earning": price_earning,
                "basic_EPS": basic_EPS,
                "net_income": net_income,
                "revenue": revenue,
                "shares_float": shares_float,
                "beta": beta
            }
        }
    
def get_company_info_for_streamlit(ticker):
    data = get_tradingview_full_data(ticker)
    company_info = data.get("company_info", {})
    return {
        "about": company_info.get("description", "-"),
        "employees": company_info.get("employees", "-"),
        "sector": company_info.get("sector", "-"),
        "industry": company_info.get("industry", "-"),
        "market_capitalization": company_info.get("market_capitalization", "-"),
        "dividend_yield": company_info.get("dividend_yield", "-"),
        "price_earning": company_info.get("price_earning", "-"),
        "basic_EPS": company_info.get("basic_EPS", "-"),
        "net_income": company_info.get("net_income", "-"),
        "revenue": company_info.get("revenue", "-"),
        "shares_float": company_info.get("shares_float", "-"),
        "beta": company_info.get("beta", "-")
    }


# def get_company_info_yfinance(ticker):
#     try:
#         stock = yf.Ticker(ticker)
#         print(f":inbox_tray: Mengambil data untuk ticker: {ticker}")
#         info = stock.info
#         company_info = {
#             "about": info.get("longBusinessSummary", "Tidak tersedia"),
#             "employees": info.get("fullTimeEmployees", "Tidak tersedia"),
#             "sector": info.get("sector", "Tidak tersedia"),
#             "eps_trailing": info.get("trailingEps", "Tidak tersedia")
#         }
#         return company_info
    
#     except Exception as e:
#         print(f":x: Gagal mengambil data untuk {ticker}: {e}")
#         return {
#             "about": "",
#             "employees": "",
#             "sector": "",
#             "eps_trailing": ""
#         }
    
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
            "ipo": profile.get("ipo", "-"),
            "country": profile.get("country", "-"),
            "rating_consensus": {
                "strongBuy": latest.get("strongBuy", "-"),
                "buy": latest.get("buy", "-"),
                "hold": latest.get("hold", "-"),
                "sell": latest.get("sell", "-"),
                "strongSell": latest.get("strongSell", "-"),
                "period": latest.get("period", "-"),
            }
        }
    
    except Exception as e:
        print(f":x: Error Finnhub: {e}")
        return {
            "ipo": "-",
            "country": "-",
            "rating_consensus": {}
        }
    
def analyze_chart(image_bytes_list, ticker, company_info):
    # zoya_info = check_zoya_api(ticker)

    full_prompt = f"""
    Anda adalah seorang analis teknikal saham profesional.

    ---

    Saya akan mengunggah 6 gambar grafik saham {ticker} dari TradingView dengan berbagai time frame:

    1. Gambar 1 = Timeframe 1 menit (1m)
    2. Gambar 2 = Timeframe 3 menit (3m)
    3. Gambar 3 = Timeframe 5 menit (5m)
    4. Gambar 4 = Timeframe 15 menit (15m)
    5. Gambar 5 = Timeframe 1 jam (1h)
    6. Gambar 6 = Timeframe 1 hari (1d)

    Setiap gambar berisi indikator teknikal seperti RSI, MACD, Volume, pola candlestick, dan support/resistance.

    ---

    Tugas Anda:

    Berdasarkan pengamatan terhadap seluruh gambar, berikan **analisis menyeluruh dan ringkasan akhir saja** tanpa membahas setiap timeframe satu per satu.

    Berikan aksi Buy atau Sell jika ada indikasi arah yang dominan.  
    Gunakan “Hold” **hanya jika benar-benar tidak ada sinyal teknikal yang mendukung arah tertentu**, dan entry dianggap terlalu berisiko atau tidak jelas.

    Berikan kesimpulan analisis teknikal dalam format berikut:

    - Current Price: Harga saat ini
    - Action: (Buy / Sell / Hold)
    - Volume: Volume yang terlihat di chart
    - Timeframe Entry: (timeframe paling optimal untuk entry saat ini)
    - Buy Zone: (zona harga entry ideal)
    - Target Profit: (target realistis berdasarkan analisis teknikal)
    - Stop Loss: (level cut-loss berdasarkan support teknikal)
    - Smart Score: (penilaian peluang dari skala 1-10)
    - Strategy: (jelaskan pendekatan seperti buy on breakout, buy on pullback, scalping, dll)
    - Analyst Insights: Penjelasan singkat (1-2 paragraf) yang menyimpulkan analisis secara profesional dan ringkas

    Gunakan gaya penulisan profesional dan ringkas, seperti seorang analis teknikal yang berpengalaman.
    """

    messages = [
        {"role": "user", "content": [{"type": "text", "text": full_prompt}]}
    ]

    for img_bytes in image_bytes_list:
        base64_img = base64.b64encode(img_bytes).decode()
        messages[0]["content"].append({
            "type": "image_url",
            "image_url": {
                "url": f"data:image/png;base64,{base64_img}"
            }
        })

    response = client.chat.completions.create(
        model="gpt-4o",
        messages=messages,
        max_tokens=1000,
        temperature=0
    )

    return response.choices[0].message.content

if __name__ == "__main__":
    # pakai interval pendek dulu agar cepat
    intervals = ["15", "60", "D"]

    imgs   = take_tradingview_screenshots("NASDAQ:TSLA", intervals)
    info   = get_tradingview_full_data("NASDAQ:TSLA")
    result = analyze_chart(imgs, "NASDAQ:TSLA", info["company_info"])

    print("=== Analyst Insights ===")
    print(result)