# import streamlit as st
# import requests
# import io
# import pandas as pd
# import plotly.graph_objects as go
# from gptray import analyze_chart, get_company_info_for_streamlit, get_company_info_finnhub

# st.set_page_config(page_title="Analisis Saham Otomatis", layout="wide")
# st.title(":bar_chart: Analisis Teknikal Saham Multi-Timeframe")
# st.write("Upload 6 gambar grafik saham dari TradingView dengan timeframe berikut: 1m, 3m, 5m, 15m, 1h, 1d (pastikan urut).")
# uploaded_files = st.file_uploader(":outbox_tray: Upload 6 gambar chart (max 6)", type=["png", "jpg", "jpeg"], accept_multiple_files=True)

# def draw_rating_gauge(score, label):
#     fig = go.Figure(go.Indicator(
#         mode="gauge+number",
#         value=score,
#         number={'suffix': " / 4"},
#         title={'text': label},
#         gauge={
#             'axis': {
#                 'range': [0, 4],
#                 'tickvals': [0, 1, 2, 3, 4],
#                 'ticktext': ['Strong Sell', 'Sell', 'Hold', 'Buy', 'Strong Buy']
#             },
#             'bar': {'color': "black"},
#             'steps': [
#                 {'range': [0.0, 0.5], 'color': "#D73027"},
#                 {'range': [0.5, 1.0], 'color': "#F46D43"},
#                 {'range': [1.0, 1.5], 'color': "#FDAE61"},
#                 {'range': [1.5, 2.0], 'color': "#FEE08B"},
#                 {'range': [2.0, 2.5], 'color': "#D9EF8B"},
#                 {'range': [2.5, 3.0], 'color': "#A6D96A"},
#                 {'range': [3.0, 3.5], 'color': "#66BD63"},
#                 {'range': [3.5, 4.0], 'color': "#1A9850"},
#             ]
#         }
#     ))
#     fig.update_layout(height=280, margin=dict(t=30, b=10, l=10, r=10))
#     st.plotly_chart(fig, use_container_width=True)

# @st.cache_data(ttl=86400)
# def get_halal_stocks():
#     spus = pd.read_csv(
#         io.BytesIO(requests.get("https://www.sp-funds.com/data/TidalETF_Services.40ZZ.UP_Holdings_SPUS.csv",
#         headers={"User-Agent": "Mozilla/5.0"}).content)
#     )["StockTicker"].dropna().str.upper().tolist()
#     hlal = pd.read_csv("https://docs.google.com/spreadsheets/d/1UC1Bk67bGuYsos_i8y_HQpNoHpVHAvqf71MbgrafJOQ/export?format=csv")["StockTicker"].dropna().str.upper().tolist()
#     des_df = pd.read_excel("/Users/diajeng/Downloads/penambahan-konstituen-indeks-saham-syariah-indonesia-issi/Index Member ISSI_DKHH.xlsx", skiprows=5)
#     des = des_df["Kode"].dropna().astype(str).str.upper().tolist()
#     return list(set(spus + hlal + des))

# ticker = st.text_input("📊 Masukkan Kode Ticker untuk Analisis Saham:").strip().upper()

# if ticker:
#     with st.spinner("Mengambil data perusahaan..."):
#         company_info = get_company_info_for_streamlit(ticker)
#         finnhub_data = get_company_info_finnhub(ticker)
#         company_name = company_info.get("name", "").upper()

#     # # Cek Halal
#     # halal_list = get_halal_stocks()

#     # if company_name:
#     #     matches = [name for name in halal_list if company_name in name]
#     #     if matches:
#     #         st.success(f":white_check_mark: Saham '{company_name}' ditemukan dalam ETF Syariah.")
#     #     else:
#     #         st.error(f":x: Saham '{company_name}' tidak ditemukan dalam ETF Syariah.")
#     # else:
#     #     st.warning(":warning: Nama perusahaan tidak ditemukan.")

#     # Profil Perusahaan
#     st.subheader(":office: Profil Perusahaan")
#     st.write(f"{company_info.get('about', '-')}")
#     col1, col2 = st.columns(2)
#     with col1:
#         st.write(f"**Industry:** {company_info.get('industry', '-')}")
#         st.write(f"**Employees:** {company_info.get('employees', '-')}")
#         st.write(f"**market Capitalization:** {company_info.get('market_capitalization', '-')}")
#         st.write(f"**Dividend Yield:** {company_info.get('dividend_yield', '-')}")
#         st.write(f"**Price Earning:** {company_info.get('price_earning', '-')}")
#         st.write(f"**Beta:** {company_info.get('beta', '-')}")
#     with col2:
#         st.write(f"**Sector:** {company_info.get('sector', '-')}")
#         # st.write(f"**EPS (Trailing):** {company_info.get('eps_trailing', '-')}")
#         st.write(f"**Basic EPS:** {company_info.get('basic_EPS', '-')}")
#         st.write(f"**Net Income:** {company_info.get('net_income', '-')}")
#         st.write(f"**Revenue:** {company_info.get('revenue', '-')}")
#         st.write(f"**Shares Float:** {company_info.get('shares_float', '-')}")
#     # st.write(f"**Tanggal Didirikan:** {finnhub_data.get('ipo', '-')}")
#     # st.write(f"**Employeer:** {company_info.get('employees', '-')}")
#     # st.write(f"**Sector:** {company_info.get('sector', '-')}")
#     # st.write(f"**EPS (Trailing):** {company_info.get('eps_trailing', '-')}")
#     # st.write(f"**Negara:** {finnhub_data.get('country', '-')}")

#     # halal_ticker = st.text_input("🕌 Masukkan Ticker untuk Cek Syariah:").strip().upper()

#     if ticker:
#         with st.spinner("Memeriksa daftar saham Syariah..."):
#             halal_list = get_halal_stocks()
#             found = [name for name in halal_list if ticker in name or name in ticker]

#         # st.subheader("🕌 Hasil Pengecekan Syariah")
#         if found:
#             st.success(f":white_check_mark: Saham `{ticker}` ditemukan dalam ETF Syariah.")
#             # st.write(f"• Ditemukan sebagai: **{found[0]}**")
#         else:
#             st.error(f":x: Saham `{ticker}` tidak ditemukan dalam ETF Syariah.")

#     rating = finnhub_data.get("rating_consensus", {})
#     if rating:
#         st.markdown("Rating Connsensus")
#         def get_dominant_rating(rating_dict):
#             if not rating_dict:
#                 return "-", {}
#             counts = {
#                 "Strong Buy": rating_dict.get("strongBuy", 0),
#                 "Buy": rating_dict.get("buy", 0),
#                 "Hold": rating_dict.get("hold", 0),
#                 "Sell": rating_dict.get("sell", 0),
#                 "Strong Sell": rating_dict.get("strongSell", 0),
#             }
#             dominant = max(counts, key=counts.get)
#             return dominant, counts
        
#         dominant_rating, counts = get_dominant_rating(rating)
#         label_to_score = {
#             "Strong Sell": 0,
#             "Sell": 1,
#             "Hold": 2,
#             "Buy": 3,
#             "Strong Buy": 4
#         }
#         score = label_to_score.get(dominant_rating, 2)
#         draw_rating_gauge(score, f"Analyst Rating: {dominant_rating}")
        
#     if st.button(":mag: Analisis Saham"):
#         if not uploaded_files or len(uploaded_files) != 6:
#             st.error(":warning: Harap unggah tepat 6 gambar chart sesuai urutan time frame.")
#         else:
#             with st.spinner(":brain: Menganalisis grafik..."):
#                 image_bytes_list = [img.read() for img in uploaded_files]
#                 result = analyze_chart(image_bytes_list, ticker, company_info)
#             # st.subheader(":bookmark_tabs: Hasil Analisis")
#             st.markdown(result)

import streamlit as st
import io
import pandas as pd
import os
import requests
from gptray import (
    take_tradingview_screenshots,
    analyze_chart,
    get_tradingview_full_data,
    get_company_info_finnhub,
    utc_timestamp
)
import plotly.graph_objects as go

st.set_page_config(page_title="Analisis Saham Otomatis", layout="wide")
st.title("📸 Analisis Saham Otomatis dari TradingView Chart")

# Input ticker
ticker = st.text_input("📊 Masukkan Ticker Saham (contoh: NASDAQ-AAPL, IDX-ANTM)").strip().upper()

# Interval TradingView yang digunakan
intervals = ["1", "3", "5", "15", "60", "D"]  # 1m, 3m, 5m, 15m, 1h, 1d

@st.cache_data(ttl=86400)
def get_halal_stocks():
    spus = pd.read_csv(
        io.BytesIO(requests.get("https://www.sp-funds.com/data/TidalETF_Services.40ZZ.UP_Holdings_SPUS.csv",
        headers={"User-Agent": "Mozilla/5.0"}).content)
    )["StockTicker"].dropna().str.upper().tolist()
    hlal = pd.read_csv("https://docs.google.com/spreadsheets/d/1UC1Bk67bGuYsos_i8y_HQpNoHpVHAvqf71MbgrafJOQ/export?format=csv")["StockTicker"].dropna().str.upper().tolist()
    des_df = pd.read_excel("/Users/diajeng/Downloads/penambahan-konstituen-indeks-saham-syariah-indonesia-issi/Index Member ISSI_DKHH.xlsx", skiprows=5)
    des = des_df["Kode"].dropna().astype(str).str.upper().tolist()
    return list(set(spus + hlal + des))

if ticker:
    with st.spinner("Memeriksa daftar saham Syariah..."):
        halal_list = get_halal_stocks()
        found = [name for name in halal_list if ticker in name or name in ticker]

    # st.subheader("🕌 Hasil Pengecekan Syariah")
    if found:
        st.success(f":white_check_mark: Saham `{ticker}` ditemukan dalam ETF Syariah.")
        # st.write(f"• Ditemukan sebagai: **{found[0]}**")
    else:
        st.error(f":x: Saham `{ticker}` tidak ditemukan dalam ETF Syariah.")

def draw_rating_gauge(score, label):
    fig = go.Figure(go.Indicator(
        mode="gauge+number",
        value=score,
        number={'suffix': " / 4"},
        title={'text': label},
        gauge={
            'axis': {
                'range': [0, 4],
                'tickvals': [0, 1, 2, 3, 4],
                'ticktext': ['Strong Sell', 'Sell', 'Hold', 'Buy', 'Strong Buy']
            },
            'bar': {'color': "black"},
            'steps': [
                {'range': [0.0, 0.5], 'color': "#D73027"},
                {'range': [0.5, 1.0], 'color': "#F46D43"},
                {'range': [1.0, 1.5], 'color': "#FDAE61"},
                {'range': [1.5, 2.0], 'color': "#FEE08B"},
                {'range': [2.0, 2.5], 'color': "#D9EF8B"},
                {'range': [2.5, 3.0], 'color': "#A6D96A"},
                {'range': [3.0, 3.5], 'color': "#66BD63"},
                {'range': [3.5, 4.0], 'color': "#1A9850"},
            ]
        }
    ))
    fig.update_layout(height=280, margin=dict(t=30, b=10, l=10, r=10))
    st.plotly_chart(fig, use_container_width=True)

if ticker:
    # output_folder = f"./screenshots/{ticker.replace(':','_')}"
    
    with st.spinner("🔍 Mengambil data perusahaan dari TradingView..."):
        company_data = get_tradingview_full_data(ticker)
        company_info = company_data.get("company_info", {})
    
    with st.spinner("🔍 Mengambil data tambahan dari Finnhub..."):
        finnhub_data = get_company_info_finnhub(ticker)

    st.subheader("🏢 Profil Perusahaan")
    st.write(company_info.get("description", "-"))

    col1, col2 = st.columns(2)
    with col1:
        st.write(f"**Industry:** {company_info.get('industry', '-')}")
        st.write(f"**Employees:** {company_info.get('employees', '-')}")
        st.write(f"**Market Cap:** {company_info.get('market_capitalization', '-')}")
        st.write(f"**Dividend Yield:** {company_info.get('dividend_yield', '-')}")
        st.write(f"**PE Ratio:** {company_info.get('price_earning', '-')}")
        st.write(f"**Beta:** {company_info.get('beta', '-')}")
    with col2:
        st.write(f"**Sector:** {company_info.get('sector', '-')}")
        st.write(f"**EPS:** {company_info.get('basic_EPS', '-')}")
        st.write(f"**Net Income:** {company_info.get('net_income', '-')}")
        st.write(f"**Revenue:** {company_info.get('revenue', '-')}")
        st.write(f"**Shares Float:** {company_info.get('shares_float', '-')}")
        st.write(f"**Negara:** {finnhub_data.get('country', '-')}")

    rating = finnhub_data.get("rating_consensus", {})
    if rating:
        st.subheader("📊 Analyst Rating")
        label_to_score = {
            "strongSell": 0,
            "sell": 1,
            "hold": 2,
            "buy": 3,
            "strongBuy": 4
        }
        dominant_label = max(rating, key=lambda k: rating[k] if isinstance(rating[k], int) else 0)
        score = label_to_score.get(dominant_label, 2)
        draw_rating_gauge(score, f"Rating: {dominant_label.title()}")

    if st.button("📸 Ambil Screenshot & Analisis"):
        # 1) ambil screenshot in-memory
        with st.spinner("📥 Mengambil chart & menambahkan indikator..."):
            images = take_tradingview_screenshots(ticker, intervals)

        # 2) (opsional) tampilkan thumbnails
        # cols = st.columns(len(images))
        # for i, img in enumerate(images):
        #     cols[i].image(img, width=140, caption=intervals[i])

        # 3) analisis GPT
        with st.spinner("🧠 Menganalisis dengan GPT..."):
            timestamp = utc_timestamp()
            result = analyze_chart(images, ticker, company_info)   # ✔️ benar

        # 4) tampilkan hasil
        st.subheader(f"📊 Analyst Insights - {ticker}")
        st.markdown(f"🕒 **{timestamp['date']} {timestamp['time']}** (UTC)")
        st.markdown(result)


# import streamlit as st
# import os
# from usetipranks import ( 
#     take_tipranks_screenshots,
#     analyze_chart,
#     get_tradingview_full_data,
#     get_company_info_finnhub,
#     load_screenshots
# )
# import plotly.graph_objects as go

# st.set_page_config(page_title="Analisis Saham TipRanks", layout="wide")
# st.title("📸 Analisis Saham Otomatis dari TipRanks Forecast")

# # ───────────────────────────────────────── ticker input
# ticker = st.text_input(
#     "📊 Masukkan Ticker Saham (contoh: TSLA, AAPL, NVDA)"
# ).strip().upper()

# # ───────────────────────────────────────── rating gauge helper
# def draw_rating_gauge(score, label):
#     fig = go.Figure(go.Indicator(
#         mode="gauge+number",
#         value=score,
#         number={'suffix': " / 4"},
#         title={'text': label},
#         gauge={
#             'axis': {'range': [0, 4],
#                      'tickvals': [0, 1, 2, 3, 4],
#                      'ticktext': ['Strong Sell', 'Sell', 'Hold', 'Buy', 'Strong Buy']},
#             'bar': {'color': "black"},
#             'steps': [
#                 {'range': [0.0, 0.5], 'color': "#D73027"},
#                 {'range': [0.5, 1.0], 'color': "#F46D43"},
#                 {'range': [1.0, 1.5], 'color': "#FDAE61"},
#                 {'range': [1.5, 2.0], 'color': "#FEE08B"},
#                 {'range': [2.0, 2.5], 'color': "#D9EF8B"},
#                 {'range': [2.5, 3.0], 'color': "#A6D96A"},
#                 {'range': [3.0, 3.5], 'color': "#66BD63"},
#                 {'range': [3.5, 4.0], 'color': "#1A9850"},
#             ]
#         }
#     ))
#     fig.update_layout(height=280, margin=dict(t=30, b=10, l=10, r=10))
#     st.plotly_chart(fig, use_container_width=True)

# # ───────────────────────────────────────── main logic
# if ticker:
#     output_folder = f"./screenshots/{ticker.lower()}"
    
#     # Info perusahaan (masih via TradingView + Finnhub)
#     with st.spinner("🔍 Mengambil data fundamental perusahaan…"):
#         company_data  = get_tradingview_full_data(ticker)
#         company_info  = company_data.get("company_info", {})
#         finnhub_data  = get_company_info_finnhub(ticker)

#     # ── tampil profil ──
#     st.subheader("🏢 Profil Perusahaan")
#     st.write(company_info.get("description", "-"))

#     col1, col2 = st.columns(2)
#     with col1:
#         st.write(f"**Industry:** {company_info.get('industry', '-')}")
#         st.write(f"**Employees:** {company_info.get('employees', '-')}")
#         st.write(f"**Market Cap:** {company_info.get('market_capitalization', '-')}")
#         st.write(f"**Dividend Yield:** {company_info.get('dividend_yield', '-')}")
#         st.write(f"**PE Ratio:** {company_info.get('price_earning', '-')}")
#         st.write(f"**Beta:** {company_info.get('beta', '-')}")
#     with col2:
#         st.write(f"**Sector:** {company_info.get('sector', '-')}")
#         st.write(f"**EPS:** {company_info.get('basic_EPS', '-')}")
#         st.write(f"**Net Income:** {company_info.get('net_income', '-')}")
#         st.write(f"**Revenue:** {company_info.get('revenue', '-')}")
#         st.write(f"**Shares Float:** {company_info.get('shares_float', '-')}")
#         st.write(f"**Negara:** {finnhub_data.get('country', '-')}")

#     # ── analyst rating gauge dari Finnhub ──
#     rating = finnhub_data.get("rating_consensus", {})
#     if rating:
#         st.subheader("📊 Analyst Rating (Finnhub)")
#         label_to_score = {
#             "strongSell": 0, "sell": 1, "hold": 2, "buy": 3, "strongBuy": 4
#         }
#         dominant_label = max(
#             rating, key=lambda k: rating[k] if isinstance(rating[k], int) else 0
#         )
#         score = label_to_score.get(dominant_label, 2)
#         draw_rating_gauge(score, f"Rating: {dominant_label.title()}")

#     # ── tombol eksekusi analisis TipRanks ──
#     if st.button("📸 Ambil Screenshot TipRanks & Analisis"):
#         with st.spinner("📥 Login TipRanks & mengambil Forecast + Overview…"):
#             take_tipranks_screenshots(ticker, output_folder=output_folder)

#         # tampilkan kedua gambar
#         img_f = os.path.join(output_folder, f"{ticker.lower()}_forecast.png")
#         img_o = os.path.join(output_folder, f"{ticker.lower()}_overview.png")
#         col_f, col_o = st.columns(2)
#         if os.path.exists(img_f): col_f.image(img_f, caption="Forecast", use_container_width=True)
#         if os.path.exists(img_o): col_o.image(img_o, caption="Overview", use_container_width=True)

#         with st.spinner("🧠 Menganalisis dengan GPT…"):
#             images  = load_screenshots(output_folder, ticker)
#             result  = analyze_chart(images, ticker, company_info)

#         st.subheader("📈 Hasil Analisis")
#         st.markdown(result)