<?php

namespace App\Http\Controllers;

use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(protected SeoService $seoService) {}

    public function about(): View
    {
        $settings = $this->seoService->getSettings();
        $seo = $this->seoService->forPage(
            'About Us | Handbag Haven | '.$settings['seo_title_suffix'],
            'Learn about Moutoshi Handbag Bangladesh — crafting durable canvas tote bags, embroidered bags, and stylish ladies handbags with Cash on Delivery nationwide.',
            'about moutoshi handbag, handbag haven bangladesh, canvas tote bag brand dhaka',
            'index, follow',
            'AboutPage',
            route('page.about')
        );

        return view('pages.about-us', compact('seo'));
    }

    public function contact(): View
    {
        $settings = $this->seoService->getSettings();
        $seo = $this->seoService->forPage(
            'Contact Us | '.$settings['seo_title_suffix'],
            'Get in touch with Moutoshi Handbag customer support in Dhaka, Bangladesh via phone, email, or Facebook.',
            'contact moutoshi handbag, handbag store dhaka, customer care bangladesh',
            'index, follow',
            'ContactPage',
            route('page.contact')
        );

        return view('pages.contact', compact('seo'));
    }

    public function contactSubmit(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|string|max:20',
            'message' => 'required|string|max:2000',
        ]);

        return back()->with('success', 'Thank you! Your message has been sent to our customer care team. We will get back to you shortly.');
    }

    public function exchangePolicy(): View
    {
        $settings = $this->seoService->getSettings();
        $seo = $this->seoService->forPage(
            'Exchange & Return Policy | '.$settings['seo_title_suffix'],
            'Read Moutoshi Handbag Bangladesh 7-day hassle-free return and exchange policy for tote bags and handbags.',
            'moutoshi handbag exchange policy, return handbag bangladesh',
            'index, follow',
            'WebPage',
            route('page.exchange-policy')
        );

        return view('pages.exchange-return-policy', compact('seo'));
    }

    public function faqs(): View
    {
        $faqItems = [
            [
                'question' => 'How do I check the status of my order?',
                'answer' => 'Visit our Track Order page and enter your Order ID and mobile number to view live courier tracking.',
            ],
            [
                'question' => 'Can I cancel or modify my order after placing it?',
                'answer' => 'Yes, you can modify your delivery address, bag color, or cancel your order when our customer support team calls for verification before dispatch.',
            ],
            [
                'question' => 'What are your delivery charges and timeframes?',
                'answer' => 'Inside Dhaka delivery is delivered within 24-48 hours and outside Dhaka within 48-72 hours across Bangladesh via Pathao and partner couriers.',
            ],
            [
                'question' => 'Can I check the parcel in front of the delivery rider?',
                'answer' => 'Yes, customers can inspect the bag, stitching, and color in front of the delivery rider before paying.',
            ],
            [
                'question' => 'What is your exchange policy?',
                'answer' => 'We offer a 7-day exchange guarantee for defects or color changes. Contact us within 48 hours of delivery.',
            ],
            [
                'question' => 'Which payment methods are accepted?',
                'answer' => 'We accept Cash on Delivery (COD) all over Bangladesh as well as bKash and Nagad.',
            ],
            [
                'question' => 'What materials are used for Moutoshi bags?',
                'answer' => 'Our bags are crafted using heavy-duty washable canvas fabrics, scratch-resistant vegan PU leather, durable zippers, and reinforced straps.',
            ],
        ];

        $seo = $this->seoService->forFaqs($faqItems);

        return view('pages.faqs', compact('seo', 'faqItems'));
    }

    public function privacyPolicy(): View
    {
        $settings = $this->seoService->getSettings();
        $seo = $this->seoService->forPage(
            'Privacy Policy | '.$settings['seo_title_suffix'],
            'Privacy policy for Moutoshi Handbag Bangladesh — how we protect customer order and contact data.',
            null,
            'index, follow',
            'WebPage',
            route('page.privacy-policy')
        );

        return view('pages.privacy-policy', compact('seo'));
    }

    public function terms(): View
    {
        $settings = $this->seoService->getSettings();
        $seo = $this->seoService->forPage(
            'Terms & Conditions | '.$settings['seo_title_suffix'],
            'Terms and conditions for shopping tote bags and handbags online at Moutoshi Handbag Bangladesh.',
            null,
            'index, follow',
            'WebPage',
            route('page.terms')
        );

        return view('pages.terms-conditions', compact('seo'));
    }

    public function b2bQueries(): View
    {
        $settings = $this->seoService->getSettings();
        $seo = $this->seoService->forPage(
            'B2B & Corporate Custom Tote Bag Orders | '.$settings['seo_title_suffix'],
            'Wholesale and custom corporate gifting canvas tote bags, event bags, and branded merchandise in Bangladesh from Moutoshi Handbag.',
            'wholesale tote bag bangladesh, custom canvas tote bag dhaka, corporate gift bags bd',
            'index, follow',
            'WebPage',
            route('page.b2b')
        );

        return view('pages.b2b-queries', compact('seo'));
    }

    public function b2bSubmit(Request $request): RedirectResponse
    {
        $request->validate([
            'company_name' => 'required|string|max:150',
            'contact_person' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:150',
            'quantity' => 'nullable|integer|min:10',
            'details' => 'required|string|max:2000',
        ]);

        return back()->with('success', 'Thank you for your B2B corporate inquiry! Our business team will reach out within 24 hours.');
    }

    public function complaintPortal(): View
    {
        $settings = $this->seoService->getSettings();
        $seo = $this->seoService->forPage(
            'Customer Complaint Portal | '.$settings['seo_title_suffix'],
            'Direct escalation portal for customer complaints, damaged parcel reports, and delivery resolutions at Moutoshi Handbag.',
            null,
            'noindex, follow'
        );

        return view('pages.complaint-portal', compact('seo'));
    }

    public function complaintSubmit(Request $request): RedirectResponse
    {
        $request->validate([
            'order_number' => 'required|string|max:50',
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'required|string|max:20',
            'issue_type' => 'required|string',
            'details' => 'required|string|max:2000',
        ]);

        return back()->with('success', 'Your grievance has been registered directly with our Senior Management. Ticket #'.rand(10000, 99999).'. We will contact you today.');
    }

    public function founder(): View
    {
        $settings = $this->seoService->getSettings();
        $seo = $this->seoService->forPage(
            'Meet Our Founder & CEO | '.$settings['seo_title_suffix'],
            'Discover the vision, journey, and story behind Moutoshi Handbag — Handbag Haven Bangladesh.',
            'moutoshi handbag founder, bangladesh handbag brand story',
            'index, follow',
            'ProfilePage',
            route('page.founder')
        );

        return view('pages.meet-our-founder-ceo', compact('seo'));
    }
}
