<?php

namespace App\Http\Controllers;

use App\Support\IvData;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        return view('pages.home', [
            'pageTitle' => null,
            'plans' => IvData::plans(),
            'featureKeys' => IvData::featureKeys(),
            'featureIcons' => IvData::featureIcons(),
        ]);
    }

    public function features(): View
    {
        return view('pages.features', [
            'pageTitle' => 'Recursos',
            'featureKeys' => IvData::featureKeys(),
            'featureIcons' => IvData::featureIcons(),
        ]);
    }

    public function pricing(): View
    {
        return view('pages.pricing', [
            'pageTitle' => 'Preços',
            'plans' => IvData::plans(),
            'faqKeys' => IvData::faqKeys(),
        ]);
    }

    public function about(): View
    {
        return view('pages.about', [
            'pageTitle' => 'Sobre',
            'team' => IvData::team(),
            'timelineKeys' => IvData::timelineKeys(),
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact', [
            'pageTitle' => 'Contato',
            'company' => IvData::company(),
        ]);
    }
}
