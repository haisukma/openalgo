<?php

namespace App\Http\Controllers;

use App\Models\FAQ;
use App\Models\HomePage;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPayment;
use App\Models\MembershipPlan;
use App\Models\Page;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class HomeController extends Controller
{
    public function index()
    {
        $result = [];
        $news = [];
        $articles = [];

        if (\Auth::check()) {
            $result['settings'] = settings();

            if (\Auth::user()->hasRole('root')) {
                $result['totalOrganization']    = User::where('type', 'member')->count();
                $result['totalSubscription']    = MembershipPlan::count();
                $result['totalTransaction']     = MembershipPayment::whereStatus('paid')->count();
                $result['totalIncome']          = floor(MembershipPayment::whereStatus('paid')->sum('amount'));

                $result['organizationByMonth']  = $this->organizationByMonth();
                $result['paymentByMonth']       = $this->paymentByMonth();
            }

            // ✅ Ambil berita saham dari Yahoo Finance
            try {
                $response = Http::withHeaders([
                    'X-RapidAPI-Key' => '89c29c243cmsh726485e5f986f67p1d49efjsnbc4e87397c09',
                    'X-RapidAPI-Host' => 'yahoo-finance166.p.rapidapi.com',
                ])->get('https://yahoo-finance166.p.rapidapi.com/api/news/list-by-symbol?s=AAPL%2CGOOGL%2CTSLA&region=US&snippetCount=6');

                if ($response->successful()) {
                    $data = $response->json();
                    $news = $data['data']['main']['stream'] ?? [];
                }
            } catch (\Exception $e) {
                \Log::error('Gagal mengambil berita saham Yahoo Finance: ' . $e->getMessage());
            }

            // ✅ Ambil berita dari Alpha Vantage NEWS_SENTIMENT
            try {
                $alphaResponse = Http::get('https://www.alphavantage.co/query', [
                    'function' => 'NEWS_SENTIMENT',
                    'tickers'=> 'AAPL',
                    'topics' => 'financial',
                    'apikey' => '8J2WBYP0GIONFZKY',
                    'limit' => 1,
                    'sort' => 'LATEST'
                ]);

                $alphaData = $alphaResponse->json();

                if (isset($alphaData['feed']) && is_array($alphaData['feed'])) {
                    foreach ($alphaData['feed'] as $item) {
                        $articles[] = [
                            'title' => $item['title'] ?? 'Untitled',
                            'url' => $item['url'] ?? '#',
                        ];
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Gagal mengambil berita Alpha Vantage: ' . $e->getMessage());
            }

            // Render view yang sesuai
            if (\Auth::user()->hasRole('root')) {
                return view('dashboard.super_admin', compact('result', 'news', 'articles'));
            } else {
                return view('dashboard.index', compact('result', 'news', 'articles'));
            }
        }

        // ✅ Jika belum login
        if (!file_exists(setup())) {
            header('location:install');
            exit;
        } else {
            return redirect()->route('website.home');
            
            $landingPage = getSettingsValByName('landing_page');
            if ($landingPage == 'on') {
                $menus          = Page::where('enabled', 1)->get();
                $FAQs           = FAQ::where('enabled', 1)->get();
                $plans          = MembershipPlan::whereHas('MembershipPlanDetail.features', function($q){
                                    $q->where('is_active', 1);
                                })
                                ->with(['MembershipPlanDetail.features' => function($q){
                                    $q->where('is_active', 1);
                                }])
                                ->orderBy('plan_order', 'asc')
                                ->latest()
                                ->get();
                    return view('layouts.landing', compact('menus', 'FAQs','plans'));
            } else {
                return redirect()->route('login');
            }
        }
    }

    public function organizationByMonth()
    {
        $start = strtotime(date('Y-01'));
        $end = strtotime(date('Y-12'));

        $currentdate = $start;
        $organization = [];

        while ($currentdate <= $end) {
            $month = date('m', $currentdate);
            $year = date('Y', $currentdate);

            $organization['label'][] = date('M-Y', $currentdate);
            $organization['data'][] = User::whereType('member')
                ->whereMonth('created_at', $month)
                ->whereYear('created_at', $year)
                ->count();

            $currentdate = strtotime('+1 month', $currentdate);
        }

        return $organization;
    }

    public function paymentByMonth()
    {
        $start = strtotime(date('Y-01'));
        $end = strtotime(date('Y-12'));

        $currentdate = $start;
        $payment = [];

        while ($currentdate <= $end) {
            $month = date('m', $currentdate);
            $year = date('Y', $currentdate);

            $payment['label'][] = date('M-Y', $currentdate);
            $payment['data'][] = floor(
                MembershipPayment::whereStatus('paid')
                    ->whereMonth('created_at', $month)
                    ->whereYear('created_at', $year)
                    ->sum('amount') ?? 0
            );

            $currentdate = strtotime('+1 month', $currentdate);
        }

        return $payment;
    }

    public function incomeByDay()
    {
        $start = strtotime('-15 days');
        $end = strtotime(today()->format('Y-m-d'));

        $currentdate = $start;
        $payment = [];

        while ($currentdate <= $end) {
            $date = date('Y-m-d', $currentdate);

            $payment['label'][] = date('d-M-Y', $currentdate);
            $payment['data'][]  = floor(
                                    MembershipPayment::whereStatus('paid')
                                        ->whereDate('payment_date', $date)
                                        ->sum('amount') ?? 0
                                    );

            $currentdate = strtotime('+1 day', $currentdate);
        }

        return $payment;
    }
}
