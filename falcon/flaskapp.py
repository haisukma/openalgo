from fastapi import FastAPI, HTTPException, Request
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from typing import List
from gptray import (
    take_tradingview_screenshots,
    analyze_chart,
    get_tradingview_full_data,
    utc_timestamp
)

app = FastAPI()

# CORS setup (default ke semua origin)
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"], 
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Pydantic model untuk input
class AnalyzeRequest(BaseModel):
    tickers: List[str]

@app.post("/analyze")
def analyze(req: AnalyzeRequest):
    results = []
    intervals = ["1", "3", "5", "15", "60", "D"]

    for ticker in req.tickers:
        screenshots   = take_tradingview_screenshots(ticker, intervals)
        info          = get_tradingview_full_data(ticker)
        company_info  = info.get("company_info", {})
        analysis_text = analyze_chart(screenshots, ticker, company_info)
        timestamp     = utc_timestamp()

        results.append({
            "ticker": ticker,
            "timestamp": timestamp,
            "analysis": analysis_text,
            "company_info": company_info
        })

    return {"results": results}