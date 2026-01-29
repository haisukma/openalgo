<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\EconomicCalendarServiceInterface;

class EconomiCalendarController extends Controller
{
    protected $calendarService;

    public function __construct(EconomicCalendarServiceInterface $calendarService)
    {
        $this->calendarService = $calendarService;
    }

   public function index()
    {
        $data = $this->calendarService->getCalendarData();
        return view('economic.index', compact('data'));
    }
}
