<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Support\AnalystScoring;

class CompanyOverviewApiResource extends JsonResource
{
    public function toArray($request): array
    {
        $d = $this->resource;
        return [
            'Symbol'                       => $d['Symbol']                       ?? null,
            'AssetType'                    => $d['AssetType']                    ?? null,
            'Name'                         => $d['Name']                         ?? null,
            'Description'                  => $d['Description']                  ?? null,
            'CIK'                          => $d['CIK']                          ?? null,
            'Exchange'                     => $d['Exchange']                     ?? null,
            'Currency'                     => $d['Currency']                     ?? null,
            'Country'                      => $d['Country']                      ?? null,
            'Sector'                       => $d['Sector']                       ?? null,
            'Industry'                     => $d['Industry']                     ?? null,
            'Address'                      => $d['Address']                      ?? null,
            'OfficialSite'                 => $d['OfficialSite']                 ?? null,
            'FiscalYearEnd'                => $d['FiscalYearEnd']                ?? null,
            'LatestQuarter'                => $d['LatestQuarter']                ?? null,
            'MarketCapitalization'         => $d['MarketCapitalization']         ?? null,
            'EBITDA'                       => $d['EBITDA']                       ?? null,
            'PERatio'                      => $d['PERatio']                      ?? null,
            'PEGRatio'                     => $d['PEGRatio']                     ?? null,
            'BookValue'                    => $d['BookValue']                    ?? null,
            'DividendPerShare'             => $d['DividendPerShare']             ?? null,
            'DividendYield'                => $d['DividendYield']                ?? null,
            'EPS'                          => $d['EPS']                          ?? null,
            'RevenuePerShareTTM'           => $d['RevenuePerShareTTM']           ?? null,
            'ProfitMargin'                 => $d['ProfitMargin']                 ?? null,
            'OperatingMarginTTM'           => $d['OperatingMarginTTM']           ?? null,
            'ReturnOnAssetsTTM'            => $d['ReturnOnAssetsTTM']            ?? null,
            'ReturnOnEquityTTM'            => $d['ReturnOnEquityTTM']            ?? null,
            'RevenueTTM'                   => $d['RevenueTTM']                   ?? null,
            'GrossProfitTTM'               => $d['GrossProfitTTM']               ?? null,
            'DilutedEPSTTM'                => $d['DilutedEPSTTM']                ?? null,
            'QuarterlyEarningsGrowthYOY'   => $d['QuarterlyEarningsGrowthYOY']   ?? null,
            'QuarterlyRevenueGrowthYOY'    => $d['QuarterlyRevenueGrowthYOY']    ?? null,
            'AnalystTargetPrice'           => $d['AnalystTargetPrice']           ?? null,
            'AnalystRatingStrongBuy'       => $d['AnalystRatingStrongBuy']       ?? null,
            'AnalystRatingBuy'             => $d['AnalystRatingBuy']             ?? null,
            'AnalystRatingHold'            => $d['AnalystRatingHold']            ?? null,
            'AnalystRatingSell'            => $d['AnalystRatingSell']            ?? null,
            'AnalystRatingStrongSell'      => $d['AnalystRatingStrongSell']      ?? null,
            'TrailingPE'                   => $d['TrailingPE']                   ?? null,
            'ForwardPE'                    => $d['ForwardPE']                    ?? null,
            'PriceToSalesRatioTTM'         => $d['PriceToSalesRatioTTM']         ?? null,
            'PriceToBookRatio'             => $d['PriceToBookRatio']             ?? null,
            'EVToRevenue'                  => $d['EVToRevenue']                  ?? null,
            'EVToEBITDA'                   => $d['EVToEBITDA']                   ?? null,
            'Beta'                         => $d['Beta']                         ?? null,
            '52WeekHigh'                   => $d['52WeekHigh']                   ?? null,
            '52WeekLow'                    => $d['52WeekLow']                    ?? null,
            '50DayMovingAverage'           => $d['50DayMovingAverage']           ?? null,
            '200DayMovingAverage'          => $d['200DayMovingAverage']          ?? null,
            'SharesOutstanding'            => $d['SharesOutstanding']            ?? null,
            'SharesFloat'                  => $d['SharesFloat']                  ?? null,
            'PercentInsiders'              => $d['PercentInsiders']              ?? null,
            'PercentInstitutions'          => $d['PercentInstitutions']          ?? null,
            'DividendDate'                 => $d['DividendDate']                 ?? null,
            'ExDividendDate'               => $d['ExDividendDate']               ?? null,
            'analyst_consensus' => AnalystScoring::computeConsensus($this->resource),
            'smart_score'       => AnalystScoring::computeSmartScore($this->resource),
        ];
    }
}
