from tvDatafeed import TvDatafeed, Interval

tv = TvDatafeed()
df = tv.get_hist(symbol='AAPL', exchange='NASDAQ', interval=Interval.in_daily, n_bars=5)

print(df)
