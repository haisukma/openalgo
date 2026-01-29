import yfinance as yf
import ta
import pandas as pd
import numpy as np
import requests
import openai
import io
import sys
import fitz
import re

# === Konfigurasi API ===
NEWSAPI_KEY = '82729f6513bb4edc8ec221983d75e7e3'
client = openai.OpenAI(api_key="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")

def analyze_stock(symbol):
    print(f"\n🔍 Analyzing {symbol}...")

    df = yf.download(symbol, period="60d", interval="1h", progress=False, auto_adjust=True)
    required_cols = ['Close', 'High', 'Low', 'Volume']
    if df.empty or not all(col in df.columns for col in required_cols):
        print(f"❌ {symbol}: Data tidak tersedia atau kolom tidak lengkap.")
        return

    def get_single_column(s, symbol):
        if isinstance(s, pd.DataFrame):
            if symbol in s.columns:
                return s[symbol]
            else:
                print(f"❌ {symbol}: Kolom tidak ditemukan di DataFrame multi-level.")
                return None
        return s

    close_series = get_single_column(df['Close'], symbol)
    high_series = get_single_column(df['High'], symbol)
    low_series = get_single_column(df['Low'], symbol)
    volume_series = get_single_column(df['Volume'], symbol)

    if close_series is None or high_series is None or low_series is None or volume_series is None:
        print(f"❌ {symbol}: Data kolom tidak lengkap untuk analisis.")
        return

    close_series = pd.to_numeric(close_series, errors='coerce')
    high_series = pd.to_numeric(high_series, errors='coerce')
    low_series = pd.to_numeric(low_series, errors='coerce')
    volume_series = pd.to_numeric(volume_series, errors='coerce')

    if close_series.isnull().all():
        print(f"❌ {symbol}: Semua data 'Close' kosong.")
        return

    try:
        df['rsi'] = ta.momentum.RSIIndicator(close=close_series, fillna=True).rsi()
        
        macd = ta.trend.MACD(close=close_series, fillna=True)
        df['macd'] = macd.macd()
        df['macd_signal'] = macd.macd_signal()

        bb = ta.volatility.BollingerBands(close=close_series, fillna=True)
        df['bb_upper'] = bb.bollinger_hband()
        df['bb_lower'] = bb.bollinger_lband()
        
        df['ema50'] = ta.trend.EMAIndicator(close=close_series, window=50,fillna=True).ema_indicator()
        df['ema200'] = ta.trend.EMAIndicator(close=close_series, window=200, fillna=True).ema_indicator()

        df['volume_ma20'] = volume_series.rolling(window=20, min_periods=1).mean()

        adx = ta.trend.ADXIndicator(high=high_series, low=low_series, close=close_series, fillna=True)
        df['adx'] = adx.adx()

        stoch = ta.momentum.StochasticOscillator(high=high_series, low=low_series, close=close_series, fillna=True)
        df['stoch_k'] = stoch.stoch()
        df['stoch_d'] = stoch.stoch_signal()

        df['support'] = low_series.rolling(window=20, min_periods=1, ).min()

        df['resistance'] = high_series.rolling(window=20, min_periods=1).max()

        indicator_cols = [
            'rsi', 'macd', 'macd_signal', 'bb_upper', 'bb_lower',
            'ema50', 'ema200', 'volume_ma20', 'adx',
            'stoch_k', 'stoch_d', 'support', 'resistance'
        ]

        if df[indicator_cols].isnull().any().any():
            print(f"⚠️ {symbol}: Ada nilai NaN setelah perhitungan indikator, lanjutkan analisis dengan NaN.")

        df_clean = df

        if df_clean.empty:
            print(f"⚠️ {symbol}: Data setelah dropna kosong")
            return

        latest = df_clean.iloc[-1]

        def safe_item(val):
            if isinstance(val, (pd.Series, pd.DataFrame)):
                if val.size == 1:
                    return val.item()
                else:
                    return val.iloc[0] if hasattr(val, 'iloc') else np.nan
            return val

        close_val        = safe_item(latest['Close'])
        rsi_val          = safe_item(latest['rsi'])
        macd_val         = safe_item(latest['macd'])
        macd_signal_val  = safe_item(latest['macd_signal'])
        bb_upper         = safe_item(latest['bb_upper'])
        bb_lower         = safe_item(latest['bb_lower'])
        ema50_val        = safe_item(latest['ema50'])
        ema200_val       = safe_item(latest['ema200'])
        volume_now       = safe_item(latest['Volume'])
        volume_ma        = safe_item(latest['volume_ma20'])
        adx_val          = safe_item(latest['adx'])
        stoch_k          = safe_item(latest['stoch_k'])
        stoch_d          = safe_item(latest['stoch_d'])
        support          = safe_item(latest['support'])
        resistance       = safe_item(latest['resistance'])

        signal = "HOLD"
        reasons = []

        if pd.isna(rsi_val) or pd.isna(macd_val) or pd.isna(macd_signal_val):
            reasons.append("Data indikator tidak lengkap untuk sinyal pasti")
        else:
            if rsi_val < 30 and macd_val > macd_signal_val:
                signal = "BUY"
                reasons.append("RSI oversold + MACD crossover naik")
            elif rsi_val > 70 and macd_val < macd_signal_val:
                signal = "SELL"
                reasons.append("RSI overbought + MACD crossover turun")
            else:
                if not pd.isna(close_val) and not pd.isna(ema50_val) and close_val < ema50_val:
                    reasons.append("Harga di bawah EMA50 → downtrend jangka pendek")
                if not pd.isna(close_val) and not pd.isna(ema200_val):
                    if close_val < ema200_val:
                        reasons.append("Harga di bawah EMA200 → potensi tren jangka panjang turun")
                    elif close_val > ema200_val:
                        reasons.append("Harga di atas EMA200 → tren jangka panjang naik")
                if not pd.isna(close_val) and not pd.isna(bb_upper) and close_val >= bb_upper:
                    reasons.append("Harga di atas Bollinger Band → overbought")
                if not pd.isna(close_val) and not pd.isna(bb_lower) and close_val <= bb_lower:
                    reasons.append("Harga di bawah Bollinger Band → oversold")

        if not pd.isna(adx_val):
            if adx_val > 20:
                reasons.append(f"ADX {adx_val:.2f} → tren cukup kuat")
            else:
                reasons.append(f"ADX {adx_val:.2f} → tren lemah")

        if not pd.isna(stoch_k):
            if stoch_k > 80:
                reasons.append("Stochastic Oscillator menunjukkan overbought")
            elif stoch_k < 20:
                reasons.append("Stochastic Oscillator menunjukkan oversold")

        if not pd.isna(volume_now) and not pd.isna(volume_ma):
            if volume_now > volume_ma:
                reasons.append("Volume saat ini di atas rata-rata → minat pasar tinggi")
            else:
                reasons.append("Volume di bawah rata-rata")

        if not pd.isna(close_val) and not pd.isna(support) and close_val <= support:
            reasons.append("Dekat dengan level support → potensi pantulan")
        elif not pd.isna(close_val) and not pd.isna(resistance) and close_val >= resistance:
            reasons.append("Dekat dengan level resistance → potensi koreksi")

        print(f"Harga: {close_val:.2f}" if not pd.isna(close_val) else "Harga: NaN")
        print(f"RSI: {rsi_val:.2f}" if not pd.isna(rsi_val) else "RSI: NaN")
        print(f"MACD: {macd_val:.2f}" if not pd.isna(macd_val) else "MACD: NaN")
        print(f"Stochastic %K: {stoch_k:.2f}, %D: {stoch_d:.2f}" if not pd.isna(stoch_k) and not pd.isna(stoch_d) else "Stochastic: NaN")
        print(f"ADX: {adx_val:.2f}" if not pd.isna(adx_val) else "ADX: NaN")
        print(f"Bollinger Bands: {bb_lower:.2f} - {bb_upper:.2f}" if not pd.isna(bb_lower) and not pd.isna(bb_upper) else "Bollinger Bands: NaN")
        print(f"EMA50: {ema50_val:.2f}" if not pd.isna(ema50_val) else "EMA50: NaN")
        print(f"EMA200: {ema200_val:.2f}" if not pd.isna(ema200_val) else "EMA200: NaN")
        print(f"Volume: {volume_now:.0f} (MA20: {volume_ma:.0f})" if not pd.isna(volume_now) and not pd.isna(volume_ma) else "Volume: NaN")
        print(f"Support: {support:.2f}, Resistance: {resistance:.2f}" if not pd.isna(support) and not pd.isna(resistance) else "Support/Resistance: NaN")
        print(f"Sinyal: {signal}")
        print("📌 Alasan:", "; ".join(reasons))

        return signal, "; ".join(reasons), df_clean, latest

    except Exception as e:
        print(f"⚠️ Error memproses {symbol}: {e}")
        return None, None, None, None

def get_news(query, page_size=3):
    url = 'https://newsapi.org/v2/everything'
    params = {
        'q': query,
        'language': 'en',
        'pageSize': page_size,
        'apiKey': NEWSAPI_KEY
    }
    response = requests.get(url, params=params)
    data = response.json()
    if data['status'] != 'ok':
        print("Error fetching news:", data.get('message'))
        return []
    return data['articles']

def analyze_with_ai(technical_summary, news_summary):
    prompt = f"""
Berikut data teknikal saham dan sinyal investasi:
{technical_summary}

Berikut ringkasan berita terbaru yang relevan:
{news_summary}

Buatkan analisis dan rekomendasi investasi (BUY/HOLD/SELL) dengan alasan berdasarkan data teknikal dan berita tersebut.
"""
    response = client.chat.completions.create(
        model="gpt-4o-mini",
        messages=[{"role": "user", "content": prompt}],
        max_tokens=350,
        temperature=0.7,
    )
    return response.choices[0].message.content

def format_output(technical_summary, news_list, final_call, notes):
    print("\n" + "="*28)
    print("📈 Analisis Teknikal (AI)")
    print("="*28)
    print(f"⬆️ {technical_summary}\n")

    print("="*28)
    print("📰 Ringkasan Berita")
    print("="*28)
    for item in news_list:
        print(f"- {item}")
    print()

    print("="*28)
    print("🎯 Kesimpulan & Rekomendasi")
    print("="*28)
    print(f"- {final_call}")
    print(f"- Catatan: {notes}\n")

def load_shariah_from_pdf(pdf_path):
    doc = fitz.open(pdf_path)
    symbols = set()
    for page in doc:
        text = page.get_text().split('\n')
        for line in text:
            parts = line.strip().split()
            for token in parts:
                cleaned = re.sub(r'[^A-Z]', '', token.upper())
                if 2 <= len(cleaned) <= 5:
                    symbols.add(cleaned)
    return symbols

SHARIAH_SET = load_shariah_from_pdf("des_output_ocr.txt")

def is_syariah(symbol):
    base = symbol.upper().replace(".JK", "")
    return base in SHARIAH_SET

def full_analysis(symbol, use_news=True):
    buffer = io.StringIO()
    sys.stdout = buffer

    signal, reasons, df_clean, latest = analyze_stock(symbol)

    sys.stdout = sys.__stdout__
    # technical_output = buffer.getvalue()

    if signal is None:
        print(f"❌ Analisis teknikal gagal untuk {symbol}")
        return

    # Ambil berita jika diperlukan
    news_titles = []
    news_summary = ""
    if use_news:
        news_articles = get_news(f"{symbol} OR {symbol} stock")
        news_titles = [a['title'] for a in news_articles[:5]]
        news_summary = "\n".join([f"- {title}" for title in news_titles])
    
    # Gunakan AI hanya jika ada berita
    if use_news and news_titles:
        ai_result = analyze_with_ai(reasons, news_summary)

        # Pisahkan hasil dari AI
        ai_lines = ai_result.strip().splitlines()
        final_call = ""
        notes = ""

        for line in ai_lines:
            if any(x in line.upper() for x in ["BUY", "HOLD", "SELL"]):
                final_call = line.strip()
            else:
                notes += line.strip() + " "

        format_output(reasons, news_titles, final_call, notes.strip())
    else:
        # Jika tidak menggunakan berita
        format_output(reasons, news_titles, f"{signal}: Berdasarkan indikator teknikal", "Berita tidak tersedia atau tidak digunakan.")

    print("\n" + "="*28)
    print("🕌 Status Syariah")
    print("="*28)
    if is_syariah(symbol):
        print("✅ Halal (masuk Daftar Efek Syariah)")
    else:
        print("❌ Tidak Halal (tidak ada di DES)")


if __name__ == "__main__":
    symbol = ["TSLA"]
    for s in symbol:
        full_analysis(s)

# import yfinance as yf
# import ta
# import pandas as pd
# import numpy as np
# import requests
# import openai
# import io
# import sys

# # === Konfigurasi API ===
# NEWSAPI_KEY = '82729f6513bb4edc8ec221983d75e7e3'
# client = openai.OpenAI(api_key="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")

# def analyze_stock(symbol):
#     print(f"\n🔍 Analyzing {symbol}...")

#     df = yf.download(symbol, period="60d", interval="1h", progress=False, auto_adjust=True)
#     required_cols = ['Close', 'High', 'Low', 'Volume']
#     if df.empty or not all(col in df.columns for col in required_cols):
#         print(f"❌ {symbol}: Data tidak tersedia atau kolom tidak lengkap.")
#         return

#     def get_single_column(s, symbol):
#         if isinstance(s, pd.DataFrame):
#             if symbol in s.columns:
#                 return s[symbol]
#             else:
#                 print(f"❌ {symbol}: Kolom tidak ditemukan di DataFrame multi-level.")
#                 return None
#         return s

#     close_series = get_single_column(df['Close'], symbol)
#     high_series = get_single_column(df['High'], symbol)
#     low_series = get_single_column(df['Low'], symbol)
#     volume_series = get_single_column(df['Volume'], symbol)

#     if close_series is None or high_series is None or low_series is None or volume_series is None:
#         print(f"❌ {symbol}: Data kolom tidak lengkap untuk analisis.")
#         return

#     close_series = pd.to_numeric(close_series, errors='coerce')
#     high_series = pd.to_numeric(high_series, errors='coerce')
#     low_series = pd.to_numeric(low_series, errors='coerce')
#     volume_series = pd.to_numeric(volume_series, errors='coerce')

#     if close_series.isnull().all():
#         print(f"❌ {symbol}: Semua data 'Close' kosong.")
#         return

#     try:
#         df['rsi'] = ta.momentum.RSIIndicator(close=close_series, fillna=True).rsi()
        
#         macd = ta.trend.MACD(close=close_series, fillna=True)
#         df['macd'] = macd.macd()
#         df['macd_signal'] = macd.macd_signal()

#         bb = ta.volatility.BollingerBands(close=close_series, fillna=True)
#         df['bb_upper'] = bb.bollinger_hband()
#         df['bb_lower'] = bb.bollinger_lband()
        
#         df['ema50'] = ta.trend.EMAIndicator(close=close_series, window=50,fillna=True).ema_indicator()
#         df['ema200'] = ta.trend.EMAIndicator(close=close_series, window=200, fillna=True).ema_indicator()

#         df['volume_ma20'] = volume_series.rolling(window=20, min_periods=1).mean()

#         adx = ta.trend.ADXIndicator(high=high_series, low=low_series, close=close_series, fillna=True)
#         df['adx'] = adx.adx()

#         stoch = ta.momentum.StochasticOscillator(high=high_series, low=low_series, close=close_series, fillna=True)
#         df['stoch_k'] = stoch.stoch()
#         df['stoch_d'] = stoch.stoch_signal()

#         df['support'] = low_series.rolling(window=20, min_periods=1, ).min()

#         df['resistance'] = high_series.rolling(window=20, min_periods=1).max()

#         indicator_cols = [
#             'rsi', 'macd', 'macd_signal', 'bb_upper', 'bb_lower',
#             'ema50', 'ema200', 'volume_ma20', 'adx',
#             'stoch_k', 'stoch_d', 'support', 'resistance'
#         ]

#         if df[indicator_cols].isnull().any().any():
#             print(f"⚠️ {symbol}: Ada nilai NaN setelah perhitungan indikator, lanjutkan analisis dengan NaN.")

#         df_clean = df

#         if df_clean.empty:
#             print(f"⚠️ {symbol}: Data setelah dropna kosong")
#             return

#         latest = df_clean.iloc[-1]

#         def safe_item(val):
#             if isinstance(val, (pd.Series, pd.DataFrame)):
#                 if val.size == 1:
#                     return val.item()
#                 else:
#                     return val.iloc[0] if hasattr(val, 'iloc') else np.nan
#             return val

#         close_val        = safe_item(latest['Close'])
#         rsi_val          = safe_item(latest['rsi'])
#         macd_val         = safe_item(latest['macd'])
#         macd_signal_val  = safe_item(latest['macd_signal'])
#         bb_upper         = safe_item(latest['bb_upper'])
#         bb_lower         = safe_item(latest['bb_lower'])
#         ema50_val        = safe_item(latest['ema50'])
#         ema200_val       = safe_item(latest['ema200'])
#         volume_now       = safe_item(latest['Volume'])
#         volume_ma        = safe_item(latest['volume_ma20'])
#         adx_val          = safe_item(latest['adx'])
#         stoch_k          = safe_item(latest['stoch_k'])
#         stoch_d          = safe_item(latest['stoch_d'])
#         support          = safe_item(latest['support'])
#         resistance       = safe_item(latest['resistance'])

#         signal = "HOLD"
#         reasons = []

#         if pd.isna(rsi_val) or pd.isna(macd_val) or pd.isna(macd_signal_val):
#             reasons.append("Data indikator tidak lengkap untuk sinyal pasti")
#         else:
#             if rsi_val < 30 and macd_val > macd_signal_val:
#                 signal = "BUY"
#                 reasons.append("RSI oversold + MACD crossover naik")
#             elif rsi_val > 70 and macd_val < macd_signal_val:
#                 signal = "SELL"
#                 reasons.append("RSI overbought + MACD crossover turun")
#             else:
#                 if not pd.isna(close_val) and not pd.isna(ema50_val) and close_val < ema50_val:
#                     reasons.append("Harga di bawah EMA50 → downtrend jangka pendek")
#                 if not pd.isna(close_val) and not pd.isna(ema200_val):
#                     if close_val < ema200_val:
#                         reasons.append("Harga di bawah EMA200 → potensi tren jangka panjang turun")
#                     elif close_val > ema200_val:
#                         reasons.append("Harga di atas EMA200 → tren jangka panjang naik")
#                 if not pd.isna(close_val) and not pd.isna(bb_upper) and close_val >= bb_upper:
#                     reasons.append("Harga di atas Bollinger Band → overbought")
#                 if not pd.isna(close_val) and not pd.isna(bb_lower) and close_val <= bb_lower:
#                     reasons.append("Harga di bawah Bollinger Band → oversold")

#         if not pd.isna(adx_val):
#             if adx_val > 20:
#                 reasons.append(f"ADX {adx_val:.2f} → tren cukup kuat")
#             else:
#                 reasons.append(f"ADX {adx_val:.2f} → tren lemah")

#         if not pd.isna(stoch_k):
#             if stoch_k > 80:
#                 reasons.append("Stochastic Oscillator menunjukkan overbought")
#             elif stoch_k < 20:
#                 reasons.append("Stochastic Oscillator menunjukkan oversold")

#         if not pd.isna(volume_now) and not pd.isna(volume_ma):
#             if volume_now > volume_ma:
#                 reasons.append("Volume saat ini di atas rata-rata → minat pasar tinggi")
#             else:
#                 reasons.append("Volume di bawah rata-rata")

#         if not pd.isna(close_val) and not pd.isna(support) and close_val <= support:
#             reasons.append("Dekat dengan level support → potensi pantulan")
#         elif not pd.isna(close_val) and not pd.isna(resistance) and close_val >= resistance:
#             reasons.append("Dekat dengan level resistance → potensi koreksi")

#         print(f"Harga: {close_val:.2f}" if not pd.isna(close_val) else "Harga: NaN")
#         print(f"RSI: {rsi_val:.2f}" if not pd.isna(rsi_val) else "RSI: NaN")
#         print(f"MACD: {macd_val:.2f}" if not pd.isna(macd_val) else "MACD: NaN")
#         print(f"Stochastic %K: {stoch_k:.2f}, %D: {stoch_d:.2f}" if not pd.isna(stoch_k) and not pd.isna(stoch_d) else "Stochastic: NaN")
#         print(f"ADX: {adx_val:.2f}" if not pd.isna(adx_val) else "ADX: NaN")
#         print(f"Bollinger Bands: {bb_lower:.2f} - {bb_upper:.2f}" if not pd.isna(bb_lower) and not pd.isna(bb_upper) else "Bollinger Bands: NaN")
#         print(f"EMA50: {ema50_val:.2f}" if not pd.isna(ema50_val) else "EMA50: NaN")
#         print(f"EMA200: {ema200_val:.2f}" if not pd.isna(ema200_val) else "EMA200: NaN")
#         print(f"Volume: {volume_now:.0f} (MA20: {volume_ma:.0f})" if not pd.isna(volume_now) and not pd.isna(volume_ma) else "Volume: NaN")
#         print(f"Support: {support:.2f}, Resistance: {resistance:.2f}" if not pd.isna(support) and not pd.isna(resistance) else "Support/Resistance: NaN")
#         print(f"Sinyal: {signal}")
#         print("📌 Alasan:", "; ".join(reasons))

#         return signal, "; ".join(reasons), df_clean, latest

#     except Exception as e:
#         print(f"⚠️ Error memproses {symbol}: {e}")
#         return None, None, None, None

# def get_news(query, page_size=3):
#     url = 'https://newsapi.org/v2/everything'
#     params = {
#         'q': query,
#         'language': 'en',
#         'pageSize': page_size,
#         'apiKey': NEWSAPI_KEY
#     }
#     response = requests.get(url, params=params)
#     data = response.json()
#     if data['status'] != 'ok':
#         print("Error fetching news:", data.get('message'))
#         return []
#     return data['articles']

# def analyze_with_ai(technical_summary, news_summary):
#     prompt = f"""
# Berikut data teknikal saham dan sinyal investasi:
# {technical_summary}

# Berikut ringkasan berita terbaru yang relevan:
# {news_summary}

# Buatkan analisis dan rekomendasi investasi (BUY/HOLD/SELL) dengan alasan berdasarkan data teknikal dan berita tersebut.
# """
#     response = client.chat.completions.create(
#         model="gpt-4o-mini",
#         messages=[{"role": "user", "content": prompt}],
#         max_tokens=350,
#         temperature=0.7,
#     )
#     return response.choices[0].message.content

# def full_analysis(symbol):
#     buffer = io.StringIO()
#     sys.stdout = buffer

#     signal = analyze_stock(symbol)

#     sys.stdout = sys.__stdout__
#     technical_output = buffer.getvalue()

#     if signal is None:
#         print(f"❌ Analisis teknikal gagal untuk {symbol}")
#         return

#     # Ambil berita
#     news_articles = get_news(f"{symbol} OR {symbol} stock")
#     if not news_articles:
#         print("📰 Berita tidak ditemukan, menggunakan analisis teknikal saja.")
#         print(technical_output)
#         return

#     news_summary = "\n".join([f"- {a['title']}" for a in news_articles[:5]])

#     print(technical_output)
#     print(f"\n📰 Berita terkait {symbol}:")
#     print(news_summary)

#     print("\n🤖 Hasil analisis gabungan AI:")
#     ai_result = analyze_with_ai(technical_output, news_summary)
#     print(ai_result)

# if __name__ == "__main__":
#     symbols = ["TSLA"]
#     for s in symbols:
#         full_analysis(s)