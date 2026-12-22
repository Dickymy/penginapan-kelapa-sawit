<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PolicyVersion;
use App\Models\Room;
use App\Models\Setting;
use App\Support\StayTimes;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        $content = Setting::get('general', 'about_content', '');
        $propertyName = Setting::get('general', 'property_name', 'Penginapan Kelapa Sawit');
        $activeRoomCount = Room::where('is_active', true)->count();

        return view('public.about', compact('content', 'propertyName', 'activeRoomCount'));
    }

    public function location(): View
    {
        $address = Setting::get('contact', 'address', '');
        $mapUrl = Setting::get('contact', 'map_url', '');
        $mapEmbedUrl = Setting::get('contact', 'map_embed_url', '');
        $mapLink = Setting::get('contact', 'map_link', '');
        $whatsapp = Setting::get('contact', 'whatsapp', '');
        $email = Setting::get('contact', 'email', '');

        return view('public.location', compact('address', 'mapUrl', 'mapEmbedUrl', 'mapLink', 'whatsapp', 'email'));
    }

    public function policy(): View
    {
        $policy = PolicyVersion::current()->first();
        $sections = $policy ? \App\Support\PolicyFormatter::parse($policy->content) : [];
        $whatsapp = Setting::get('contact', 'whatsapp', '');
        $checkInTime = StayTimes::checkInTime();
        $checkOutTime = StayTimes::checkOutTime();

        return view('public.policy', compact('policy', 'sections', 'whatsapp', 'checkInTime', 'checkOutTime'));
    }
}
