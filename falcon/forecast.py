from bs4 import BeautifulSoup
import requests
import pandas as pd
from nltk.sentiment.vader import SentimentIntensityAnalyzer
from datetime import datetime

vader = SentimentIntensityAnalyzer()

def get_stock_sentiment(ticker: str):
    url = f'https://finviz.com/quote.ashx?t={ticker}'
    headers = {'User-Agent': 'Mozilla/5.0'}
    response = requests.get(url, headers=headers)
    
    soup = BeautifulSoup(response.content, 'html.parser')
    news_table = soup.find(id='news-table')
    if news_table is None:
        return {"error": "No news found or page blocked."}

    parsed_news = []
    for row in news_table.findAll('tr'):
        text = row.a.get_text()
        date_data = row.td.get_text().strip().split()
        date = date_data[0] if len(date_data) == 2 else datetime.now().strftime('%Y-%m-%d')
        time = date_data[-1]
        score = vader.polarity_scores(text)['compound']
        parsed_news.append([date, time, text, score])

    df = pd.DataFrame(parsed_news, columns=['date', 'time', 'headline', 'sentiment'])

    # Aggregasi per tanggal
    sentiment_summary = df.groupby('date')['sentiment'].mean().reset_index()

    return {
        "ticker": ticker,
        "articles": df.to_dict(orient='records'),
        "summary": sentiment_summary.to_dict(orient='records')
    }
