import requests

API_KEY = "949e403e3b304907a0643c5eb6da4887"
INTERVAL = "1h"

def get_data(endpoint, params):
    url = f"https://api.twelvedata.com/{endpoint}"
    response = requests.get(url, params=params)
    return response.json()

def fetch_symbol_data(symbol):
    params = {
        "symbol": symbol,
        "interval": INTERVAL,
        "outputsize": 100,
        "apikey": API_KEY
    }

    price = get_data("time_series", params).get("values", [{}])[0]
    rsi = get_data("rsi", params).get("values", [{}])[0]
    macd = get_data("macd", params).get("values", [{}])[0]
    bbands = get_data("bbands", params).get("values", [{}])[0]
    ema = get_data("ema", {**params, "time_period": 50}).get("values", [{}])[0]

    return {
        "symbol": symbol,
        "price": price,
        "rsi": rsi,
        "macd": macd,
        "bbands": bbands,
        "ema": ema
    }

if __name__ == "__main__":
    symbols = ["AAPL", "TSLA", "NVDA", "GOOGL", "AMZN"]

    for symbol in symbols:
        print(f"\n🔍 {symbol}")
        try:
            result = fetch_symbol_data(symbol)

            price = result['price'].get('close', 'N/A')
            volume = result['price'].get('volume', 'N/A')
            rsi = result['rsi'].get('rsi', 'N/A')
            macd = result['macd'].get('macd', 'N/A')
            signal = result['macd'].get('macd_signal', 'N/A')
            upper_band = result['bbands'].get('upper_band', 'N/A')
            lower_band = result['bbands'].get('lower_band', 'N/A')
            ema50 = result['ema'].get('ema', 'N/A')

            try:
                rsi_f = float(rsi)
                macd_f = float(macd)
                signal_f = float(signal)
                price_f = float(price)
                upper_band_f = float(upper_band)
                lower_band_f = float(lower_band)
                ema_f = float(ema50)
            except:
                rsi_f = macd_f = signal_f = price_f = upper_band_f = lower_band_f = ema_f = None

            # 🔎 Interpretasi & Sinyal
            recommendation = "HOLD"
            reason = []

            if rsi_f is not None:
                if rsi_f < 30:
                    reason.append("RSI oversold → potensi naik")
                elif rsi_f > 70:
                    reason.append("RSI overbought → potensi turun")

            if macd_f is not None and signal_f is not None:
                if macd_f > signal_f:
                    reason.append("MACD crossover naik")
                elif macd_f < signal_f:
                    reason.append("MACD crossover turun")

            if price_f is not None and upper_band_f is not None and lower_band_f is not None:
                if price_f >= upper_band_f:
                    reason.append("Harga di upper BB → overbought")
                elif price_f <= lower_band_f:
                    reason.append("Harga di lower BB → oversold")

            if price_f is not None and ema_f is not None:
                if price_f > ema_f:
                    reason.append("Harga di atas EMA → uptrend")
                else:
                    reason.append("Harga di bawah EMA → downtrend")

            # Simple decision rule
            if any("oversold" in r for r in reason) and any("naik" in r or "uptrend" in r for r in reason):
                recommendation = "BUY"
            elif any("overbought" in r for r in reason) and any("turun" in r or "downtrend" in r for r in reason):
                recommendation = "SELL"

            # 🖨️ Output
            print(f"Harga: {price}")
            print(f"Volume: {volume}")
            print(f"RSI: {rsi}")
            print(f"MACD: {macd}")
            print(f"Bollinger Bands: {lower_band} - {upper_band}")
            print(f"EMA50: {ema50}")
            print(f"Sinyal: {recommendation}")
            print("📌 Alasan: ", "; ".join(reason) if reason else "Tidak cukup data.")

        except Exception as e:
            print(f"⚠️ Error processing {symbol}: {e}")
