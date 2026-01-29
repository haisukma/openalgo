# import yfinance as yf

# ticker = yf.Ticker("NVDA")
# info = ticker.info

# print("📌 Company:", info.get("shortName"))
# print("🧑‍💼 Employees:", info.get("fullTimeEmployees"))
# print("🏭 Sector:", info.get("sector"))
# print("🔧 Industry:", info.get("industry"))
# print("💵 EPS (Trailing):", info.get("trailingEps"))
# print("💵 EPS (Forward):", info.get("forwardEps"))
# print("Earnings Quarterly:", info.get("earningsQuarterlyGrowth"))
# print("Dividend Rate:", info.get("dividendRate"))
# print("Diluted EPS (ttm):", info.get("dilutedEps"))
# print("PE Ratio (ttm):", info.get("trailingPE"))
# print("📝 Summary:\n", info.get("longBusinessSummary"))

import finnhub

api_key = "d1eb2mhr01qjssrj0ahgd1eb2mhr01qjssrj0ai0"

finnhub_client = finnhub.Client(api_key=api_key)

symbol = "TSLA"

# Get company profile
profile = finnhub_client.company_profile2(symbol=symbol)
metrics = finnhub_client.company_basic_financials(symbol, 'all')
recommendation = finnhub_client.recommendation_trends(symbol=symbol)

if recommendation and isinstance(recommendation, list):
    latest_recommendation = recommendation[0]
    strong_buy = latest_recommendation.get('strongBuy', 'Not available')
    strong_sell = latest_recommendation.get('strongSell', 'Not available')
    buy = latest_recommendation.get('buy', 'Not available')
    sell = latest_recommendation.get('sell', 'Not available')
    hold = latest_recommendation.get('hold', 'Not available')
else:
    strong_buy = strong_sell = 'Not available'

print(f"📌 Company: {profile.get('name', '-')}")
print(f"🏭 Sector: {profile.get('finnhubIndustry', '-')}")
print(f"👥 Employees: {profile.get('employeeTotal', '-')}")
print(f"📍 Country: {profile.get('country', '-')}")
print(f"🗓️ IPO Date: {profile.get('ipo', '-')}")
print(f"💵 EPS (TTM): {metrics['metric'].get('epsTTM', '-')}")
print(f"📈 P/E Ratio (TTM): {metrics['metric'].get('peTTM', '-')}")
print(f"📄 About: {profile.get('description', 'Not available')}")
print(f"💬 Strong Buy: {strong_buy}")
print(f"Buy: {buy}")
print(f"Hold: {hold}")
print(f"💬 Strong Sell: {strong_sell}")
print(f"Sell: {sell}")