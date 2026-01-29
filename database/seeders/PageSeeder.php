<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('pages')->insert([
            [
                'id' => '06e281f2-1dcc-4327-8ad1-c84e272348ab',
                'title' => 'Privacy Policy',
                'slug' => 'privacy-policy',
                'content' => '<p>1. Introduction</p><p>Welcome to the Privacy Policy for AI Agent Trading. This document serves as a legally binding agreement between you, the user, and Bali Project US LLC, the entity responsible for the operation and administration of AI Agent Trading. This Privacy Policy outlines the way we collect, utilize, disclose, and safeguard your information when you engage with our chatbot. By accessing or using AI Agent Trading, you expressly consent to the terms set forth herein.</p><p><br>2. Scope and Applicability</p><p>This Privacy Policy applies to personal information we collect through AI Agent Trading. It also applies to information shared with us by third parties when you authorize them to do so.</p><p>We primarily operate in the U.S.. If you use AI Agent Trading’s services from outside the U.S., please note that your data may be transferred to and stored on servers within the U.S., and your information will be handled according to this Privacy Policy and U.S. law.</p><p><br>3. Information We Collect</p><p>We may collect both “voluntarily provided” and “automatically collected” information:</p><p>A. Voluntarily Provided Information</p><p>Some voluntarily provided information that we collect includes:</p><p>Account Registration: When you create an account or contact us, we may request your name, email, phone number, mailing address, and/or other relevant details.</p><p>Financial Information: If you choose to link external financial accounts (e.g., bank or brokerage accounts), you may provide us with access to account balances, transaction data, and related financial details.</p><p>User-Generated Content: Any text, images, videos, or other materials that you upload into our chatbot.</p><p>Customer Support Communications: Information you choose to share when contacting our support team.</p><p><br>B. Automatically Collected Information</p><p>Some automatically collected information that we collect includes:</p><p>Log Data: We may automatically collect IP addresses, browser types, device types, pages visited, date/time stamps, and time spent on each page.</p><p>Device Data: We may collect information about your device’s operating system, geo-location (where applicable), unique device identifiers, and crash data.</p><p>Error &amp; Diagnostic Information: If errors occur, we may collect data about the issue, your device specifications, and other related technical information.</p><p><br>4. Cookies and Other Tracking Technologies</p><p>We use cookies, web beacons, and similar technologies to improve your experience, analyze website usage, and tailor content to user preferences. Most web browsers automatically accept cookies; however, you can modify your browser settings to decline cookies if you prefer. Note that disabling cookies may affect the functionality of our Services.</p><p>Those providers may also employ cookies or similar technologies if you use third-party integrations or links (e.g., payment processors and analytics services). We encourage you to review their respective privacy notices.</p><p><br>5. How We Use Your Information</p><p>We use the information we collect for various purposes, including but not limited to:</p><p>Providing Services: We create and manage your account, deliver core features (such as personalized financial alerts), and process transactions.</p><p>Customization: Personalize your user experience and improve our websites, applications, and communication strategies.</p><p>Customer Support: Responding to inquiries, resolving technical issues, and addressing feedback.</p><p>Analytics &amp; Research: We analyze usage trends, diagnose technical problems, and enhance our Services based on aggregated insights.</p><p>Marketing &amp; Communication: We will send promotional materials, updates, and offers, subject to your marketing preferences.</p><p>Legal Compliance &amp; Enforcement: Complying with applicable laws, regulations, or other legal obligations, and enforcing our Terms of Use.</p><p><br>6. How We Share and Disclose Information</p><p>We do not rent or sell your personal information. However, we may share data under the following circumstances:</p><p>Within Our Corporate Group: We may share information with our subsidiaries, affiliates, or parent company for operational or administrative purposes.</p><p>Service Providers &amp; Partners: We engage reputable third-party vendors (e.g., payment processors, hosting providers, analytics tools) to perform services on our behalf. These entities are contractually obligated to protect your data.</p><p>Legal or Regulatory Requirements: We may disclose information to courts, law enforcement, or regulatory agencies if required by law, subpoena, or other legal process.</p><p>Protecting Rights &amp; Safety: We may disclose information if we believe it is necessary to protect our rights, property, safety, or that of our users or others.</p><p>With Your Consent: We will share information in any other way you direct or consent to at the time of collection or sharing.</p><p><br>7. Data Security</p><p>We maintain administrative, technical, and physical safeguards designed to protect your personal information against accidental, unlawful, or unauthorized access, use, alteration, or disclosure.</p>',
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-01 07:25:54',
                'updated_at' => '2025-10-02 08:47:56',
            ],
            [
                'id' => '1fa5b531-2987-4acd-8a4c-3f229f345fb4',
                'title' => 'Terms & Conditions',
                'slug' => 'terms_&_conditions',
                'content' => '<p>1. Introduction</p><p><br>Welcome to Bali Project LLC., where innovation meets interaction. These Terms of Service govern your use of our cutting-edge chatbot, AIAget Trading, providing you with a unique and dynamic conversational experience.</p>',
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-01 07:25:54',
                'updated_at' => '2025-07-09 02:48:03',
            ],
        ]);
    }
}
