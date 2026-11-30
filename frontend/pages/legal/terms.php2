<?php
// =============================================
// TERMS & CONDITIONS PAGE - TECH PINIK (Bilingual ENG/BAN)
// (Stock, Order & Pricing)
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== LOAD CONFIG =====
$config_file = __DIR__ . '/../../../config/config.php';
if (file_exists($config_file)) {
    require_once $config_file;
}

// ===== DATABASE CONNECTION =====
if (!function_exists('getDB')) {
    die('getDB() function not found! Please check config.php');
}
$conn = getDB();

// ===== SITE_URL =====
if (!defined('SITE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    define('SITE_URL', $protocol . $host . '/');
}
$base_url = rtrim(SITE_URL, '/');

// ===== LANGUAGE SELECTION (ডিফল্ট বাংলা) =====
$lang = isset($_GET['lang']) ? $_GET['lang'] : 'bn';
if (!in_array($lang, ['en', 'bn'])) {
    $lang = 'bn';
}

// ===== PAGE TITLE =====
$page_title = $lang === 'bn' ? 'স্টক, অর্ডার ও মূল্য নীতি - টেকপিনিক' : 'Stock, Order &amp; Pricing - TechPinik';

// =============================================
// ===== INCLUDE HEADER & NAVBAR =====
// =============================================
include __DIR__ . '/../../includes/header-middle.php';
include __DIR__ . '/../../includes/navbar.php';

// =============================================
// ===== TRANSLATIONS =====
// =============================================

$translations = [
    'en' => [
        'page_title' => 'Stock, Order &amp; Pricing',
        'page_subtitle' => 'Understand our stock availability, ordering process, and pricing policies.',
        'last_updated' => 'Last Updated',
        'table_title' => 'Table of Contents',
        'intro' => '1. Introduction',
        'intro_text' => 'Welcome to TechPinik\'s Stock, Order &amp; Pricing Policy. This document outlines how we manage product availability, pricing, and the ordering process. Understanding these policies will help ensure a smooth shopping experience with us.',
        'intro_text2' => 'By placing an order with TechPinik, you agree to the terms and conditions outlined in this policy. We recommend reading this carefully before making a purchase.',
        'key_point' => 'Key Point: All prices are in BDT (Bangladeshi Taka) and include VAT unless otherwise stated.',
        'stock_availability' => '2. Stock Availability',
        'stock_availability_text' => 'We strive to maintain accurate stock information on our website. However, stock levels can change rapidly.',
        'real_time_stock' => 'Real-Time Stock',
        'real_time_stock_list' => 'Live Updates: Our inventory system updates in real-time. The stock status shown on the product page is the most current available.|High Demand: For high-demand products, we recommend ordering quickly as stock may sell out.|Backordered Items: If an item is out of stock, you may be able to place a backorder (see Section 3 for details).',
        'stock_discrepancies' => 'Stock Discrepancies',
        'stock_discrepancies_list' => 'Rare Occasions: In rare cases, a product may show as available but be out of stock due to system sync delays.|Notification: If this happens, we will contact you within 24 hours to discuss alternatives or refund.|Compensation: We may offer a small discount or store credit as compensation for any inconvenience.',
        'pre_order' => '3. Pre-Order Policy',
        'pre_order_text' => 'We offer pre-orders for upcoming products or items that are temporarily out of stock.',
        'pre_order_list' => 'Payment: Full payment is required at the time of pre-order.|Estimated Delivery: We provide an estimated delivery date for pre-ordered items.|Delays: If the estimated delivery date is delayed, we will notify you with a new expected date.|Cancellation: You may cancel a pre-order within 24 hours of placing it for a full refund.|After 24 Hours: Cancellations after 24 hours may be subject to a 5% processing fee.',
        'pre_order_note' => 'Note: Pre-order delivery dates are estimates and may change due to supplier delays or other unforeseen circumstances.',
        'pricing' => '4. Pricing Policy',
        'pricing_text' => 'Our pricing structure is designed to be competitive and transparent.',
        'price_display' => 'Price Display',
        'price_display_list' => 'Currency: All prices are in BDT (Bangladeshi Taka).|VAT: Prices include VAT unless stated otherwise.|Discounts: Any applicable discounts or promotional offers are applied at checkout.',
        'price_changes' => 'Price Changes',
        'price_changes_list' => 'Fluctuations: Prices may change based on market conditions, supplier costs, or promotional periods.|Order Confirmation: Once you place an order, the price is locked at the time of purchase.|Price Errors: In the case of a pricing error, we reserve the right to cancel or adjust the order.',
        'bulk_pricing' => 'Bulk Pricing',
        'bulk_pricing_list' => 'Wholesale: For bulk orders or wholesale inquiries, please contact us.|Discounts: Volume discounts may be available for large quantity purchases.',
        'order_process' => '5. Ordering Process',
        'order_process_text' => 'Placing an order with TechPinik is simple and straightforward.',
        'steps_to_order' => 'Steps to Order',
        'steps_to_order_list' => 'Step 1: Browse our products and add items to your cart.|Step 2: Review your cart and proceed to checkout.|Step 3: Provide shipping and payment information.|Step 4: Review your order and confirm.|Step 5: You will receive an order confirmation email with your order details.',
        'order_confirmation' => 'Order Confirmation',
        'order_confirmation_list' => 'Email: A confirmation email will be sent to your registered email address.|SMS: You may also receive an SMS confirmation for certain orders.|Order Number: Keep your order number for future reference.',
        'payment' => '6. Payment Methods',
        'payment_text' => 'We offer multiple payment options to make your shopping experience convenient.',
        'payment_list' => 'Cash on Delivery (COD): Pay when you receive your order.|Mobile Banking: bKash, Nagad, Rocket.|Online Payment: SSLCommerz, Stripe, PayPal (coming soon).|Bank Transfer: Direct bank transfers for bulk orders.|Security: All online payments are processed securely through our payment partners.',
        'payment_note' => 'Secure Payments: We use industry-standard encryption to protect your payment information. We never store your credit card details.',
        'delivery' => '7. Delivery &amp; Shipping',
        'delivery_text' => 'We aim to deliver your orders quickly and efficiently.',
        'delivery_time' => 'Delivery Time',
        'delivery_time_list' => 'Dhaka: 1-2 business days.|Outside Dhaka: 2-4 business days.|Remote Areas: 3-5 business days.|Note: Delivery times may vary during peak seasons or holidays.',
        'shipping_charges' => 'Shipping Charges',
        'shipping_charges_list' => 'Inside Dhaka: Tk. 60 (Free for orders over Tk. 3000).|Outside Dhaka: Tk. 120 (Free for orders over Tk. 5000).|Remote Areas: Actual shipping cost may apply.',
        'order_tracking' => 'Order Tracking',
        'order_tracking_list' => 'Tracking Number: You will receive a tracking number once your order is shipped.|Track Online: Use our order tracking page to check your delivery status.|Updates: We will keep you updated via email and SMS.',
        'order_modification' => '8. Order Modification',
        'order_modification_text' => 'If you need to modify your order, please contact us as soon as possible.',
        'order_modification_list' => 'Before Shipping: You can modify your order (change items, address, or payment method) before it is shipped.|After Shipping: Once the order has been shipped, modifications are not possible.|How to Modify: Contact our support team at info@techpinik.com or call +880 1815 115533.|Fees: There is no fee for modifying an order before shipping.',
        'cancellation' => '9. Cancellation Policy',
        'cancellation_text' => 'You can cancel your order under the following conditions:',
        'cancellation_list' => 'Within 1 Hour: Orders can be canceled within 1 hour of placing the order at no charge.|Before Shipping: Cancellations before shipping may be subject to a 5% processing fee.|After Shipping: Once shipped, orders cannot be canceled. Please refer to our Refund Policy.|How to Cancel: Contact us immediately at info@techpinik.com or call +880 1815 115533.',
        'contact' => '10. Contact Us',
        'contact_text' => 'If you have any questions, concerns, or need assistance with your order, please contact us:',
        'email' => 'Email',
        'phone' => 'Phone',
        'address' => 'Address',
        'support_hours' => 'Support Hours',
        'still_questions' => 'Still have questions? We\'re here to help!',
        'contact_us' => 'Contact Us',
        'call_us' => 'Call +880 1815 115533',
        'toc_intro' => 'Introduction',
        'toc_stock_availability' => 'Stock Availability',
        'toc_pre_order' => 'Pre-Order Policy',
        'toc_pricing' => 'Pricing Policy',
        'toc_order_process' => 'Ordering Process',
        'toc_payment' => 'Payment Methods',
        'toc_delivery' => 'Delivery & Shipping',
        'toc_order_modification' => 'Order Modification',
        'toc_cancellation' => 'Cancellation Policy',
        'toc_contact' => 'Contact Us',
        'or' => 'or'
    ],
    'bn' => [
        'page_title' => 'স্টক, অর্ডার ও মূল্য নীতি',
        'page_subtitle' => 'আমাদের স্টক প্রাপ্যতা, অর্ডার প্রক্রিয়া এবং মূল্য নীতি সম্পর্কে জানুন।',
        'last_updated' => 'সর্বশেষ আপডেট',
        'table_title' => 'সূচিপত্র',
        'intro' => '১. ভূমিকা',
        'intro_text' => 'টেকপিনিকের স্টক, অর্ডার ও মূল্য নীতিতে স্বাগতম। এই ডকুমেন্টটি বর্ণনা করে যে আমরা কীভাবে পণ্যের প্রাপ্যতা, মূল্য নির্ধারণ এবং অর্ডার প্রক্রিয়া পরিচালনা করি। এই নীতিগুলি বোঝা আমাদের সাথে একটি মসৃণ কেনাকাটার অভিজ্ঞতা নিশ্চিত করতে সাহায্য করবে।',
        'intro_text2' => 'টেকপিনিকে অর্ডার করার মাধ্যমে, আপনি এই নীতিতে বর্ণিত শর্তাবলী মেনে চলতে সম্মত হন। কেনাকাটা করার আগে আমরা এটি মনোযোগ সহকারে পড়ার পরামর্শ দিই।',
        'key_point' => 'মূল বিষয়: সমস্ত দাম বিডিটি (বাংলাদেশী টাকা) এবং অন্যথায় উল্লেখ না করা থাকলে ভ্যাট অন্তর্ভুক্ত।',
        'stock_availability' => '২. স্টক প্রাপ্যতা',
        'stock_availability_text' => 'আমরা আমাদের ওয়েবসাইটে সঠিক স্টক তথ্য বজায় রাখার চেষ্টা করি। তবে, স্টক স্তর দ্রুত পরিবর্তন হতে পারে।',
        'real_time_stock' => 'রিয়েল-টাইম স্টক',
        'real_time_stock_list' => 'লাইভ আপডেট: আমাদের ইনভেন্টরি সিস্টেম রিয়েল-টাইমে আপডেট হয়। পণ্য পৃষ্ঠায় দেখানো স্টক অবস্থা সবচেয়ে বর্তমান উপলব্ধ।|উচ্চ চাহিদা: উচ্চ-চাহিদাযুক্ত পণ্যের জন্য, আমরা দ্রুত অর্ডার করার পরামর্শ দিই কারণ স্টক শেষ হয়ে যেতে পারে।|ব্যাকঅর্ডার আইটেম: যদি কোনও আইটেম স্টকে না থাকে, আপনি একটি ব্যাকঅর্ডার দিতে পারেন (বিস্তারিতের জন্য বিভাগ ৩ দেখুন)।',
        'stock_discrepancies' => 'স্টক অসঙ্গতি',
        'stock_discrepancies_list' => 'বিরল সুযোগ: বিরল ক্ষেত্রে, একটি পণ্য উপলব্ধ দেখাতে পারে কিন্তু সিস্টেম সিঙ্ক বিলম্বের কারণে স্টকে নাও থাকতে পারে।|বিজ্ঞপ্তি: এটি ঘটলে, আমরা বিকল্প বা রিফান্ড নিয়ে আলোচনা করতে ২৪ ঘন্টার মধ্যে আপনার সাথে যোগাযোগ করব।|ক্ষতিপূরণ: আমরা কোনও অসুবিধার জন্য ক্ষতিপূরণ হিসাবে একটি ছোট ডিসকাউন্ট বা স্টোর ক্রেডিট অফার করতে পারি।',
        'pre_order' => '৩. প্রি-অর্ডার নীতি',
        'pre_order_text' => 'আমরা আসন্ন পণ্য বা সাময়িকভাবে স্টকের বাইরে থাকা আইটেমগুলির জন্য প্রি-অর্ডার অফার করি।',
        'pre_order_list' => 'পেমেন্ট: প্রি-অর্ডারের সময় সম্পূর্ণ পেমেন্ট প্রয়োজন।|আনুমানিক ডেলিভারি: আমরা প্রি-অর্ডার আইটেমগুলির জন্য একটি আনুমানিক ডেলিভারি তারিখ প্রদান করি।|বিলম্ব: আনুমানিক ডেলিভারি তারিখ বিলম্বিত হলে, আমরা আপনাকে একটি নতুন প্রত্যাশিত তারিখ সহ জানাব।|বাতিলকরণ: আপনি সম্পূর্ণ রিফান্ডের জন্য এটি দেওয়ার ২৪ ঘন্টার মধ্যে একটি প্রি-অর্ডার বাতিল করতে পারেন।|২৪ ঘন্টা পরে: ২৪ ঘন্টা পরে বাতিলকরণ ৫% প্রসেসিং ফি সাপেক্ষে হতে পারে।',
        'pre_order_note' => 'দ্রষ্টব্য: প্রি-অর্ডার ডেলিভারি তারিখগুলি অনুমান এবং সরবরাহকারী বিলম্ব বা অন্যান্য অপ্রত্যাশিত পরিস্থিতির কারণে পরিবর্তিত হতে পারে।',
        'pricing' => '৪. মূল্য নীতি',
        'pricing_text' => 'আমাদের মূল্য কাঠামো প্রতিযোগিতামূলক এবং স্বচ্ছ হওয়ার জন্য ডিজাইন করা হয়েছে।',
        'price_display' => 'মূল্য প্রদর্শন',
        'price_display_list' => 'মুদ্রা: সমস্ত দাম বিডিটি (বাংলাদেশী টাকা) তে।|ভ্যাট: অন্যথায় উল্লেখ না থাকলে দামের মধ্যে ভ্যাট অন্তর্ভুক্ত।|ডিসকাউন্ট: কোনও প্রযোজ্য ডিসকাউন্ট বা প্রচারমূলক অফার চেকআউটে প্রয়োগ করা হয়।',
        'price_changes' => 'মূল্য পরিবর্তন',
        'price_changes_list' => 'ওঠানামা: বাজারের অবস্থা, সরবরাহকারীর খরচ বা প্রচারমূলক সময়ের উপর ভিত্তি করে দাম পরিবর্তন হতে পারে।|অর্ডার নিশ্চিতকরণ: আপনি একবার অর্ডার দিলে, ক্রয়ের সময় দাম লক হয়ে যায়।|মূল্য ত্রুটি: মূল্য ত্রুটির ক্ষেত্রে, আমরা অর্ডার বাতিল বা সামঞ্জস্য করার অধিকার সংরক্ষণ করি।',
        'bulk_pricing' => 'বাল্ক মূল্য',
        'bulk_pricing_list' => 'পাইকারি: বাল্ক অর্ডার বা পাইকারি অনুসন্ধানের জন্য, দয়া করে আমাদের সাথে যোগাযোগ করুন।|ডিসকাউন্ট: বড় পরিমাণ ক্রয়ের জন্য ভলিউম ডিসকাউন্ট পাওয়া যেতে পারে।',
        'order_process' => '৫. অর্ডার প্রক্রিয়া',
        'order_process_text' => 'টেকপিনিকে অর্ডার দেওয়া সহজ এবং সরল।',
        'steps_to_order' => 'অর্ডার করার ধাপ',
        'steps_to_order_list' => 'ধাপ ১: আমাদের প্রোডাক্ট ব্রাউজ করুন এবং কার্টে আইটেম যোগ করুন।|ধাপ ২: আপনার কার্ট পর্যালোচনা করুন এবং চেকআউটে যান।|ধাপ ৩: শিপিং এবং পেমেন্ট তথ্য প্রদান করুন।|ধাপ ৪: আপনার অর্ডার পর্যালোচনা করুন এবং নিশ্চিত করুন।|ধাপ ৫: আপনি আপনার অর্ডারের বিবরণ সহ একটি অর্ডার নিশ্চিতকরণ ইমেইল পাবেন।',
        'order_confirmation' => 'অর্ডার নিশ্চিতকরণ',
        'order_confirmation_list' => 'ইমেইল: একটি নিশ্চিতকরণ ইমেইল আপনার নিবন্ধিত ইমেইল ঠিকানায় পাঠানো হবে।|এসএমএস: নির্দিষ্ট অর্ডারের জন্য আপনি একটি এসএমএস নিশ্চিতকরণও পেতে পারেন।|অর্ডার নম্বর: ভবিষ্যতের রেফারেন্সের জন্য আপনার অর্ডার নম্বর সংরক্ষণ করুন।',
        'payment' => '৬. পেমেন্ট পদ্ধতি',
        'payment_text' => 'আমরা আপনার কেনাকাটার অভিজ্ঞতা সুবিধাজনক করতে একাধিক পেমেন্ট বিকল্প অফার করি।',
        'payment_list' => 'ক্যাশ অন ডেলিভারি (সিওডি): আপনার অর্ডার গ্রহণের সময় অর্থ প্রদান করুন।|মোবাইল ব্যাংকিং: বিকাশ, নগদ, রকেট।|অনলাইন পেমেন্ট: এসএসএলকমার্জ, স্ট্রাইপ, পেপ্যাল (শীঘ্রই আসছে)।|ব্যাংক ট্রান্সফার: বাল্ক অর্ডারের জন্য সরাসরি ব্যাংক ট্রান্সফার।|নিরাপত্তা: সমস্ত অনলাইন পেমেন্ট আমাদের পেমেন্ট অংশীদারদের মাধ্যমে নিরাপদে প্রক্রিয়া করা হয়।',
        'payment_note' => 'নিরাপদ পেমেন্ট: আমরা আপনার পেমেন্ট তথ্য সুরক্ষিত করতে ইন্ডাস্ট্রি-স্ট্যান্ডার্ড এনক্রিপশন ব্যবহার করি। আমরা আপনার ক্রেডিট কার্ডের বিবরণ কখনই সংরক্ষণ করি না।',
        'delivery' => '৭. ডেলিভারি ও শিপিং',
        'delivery_text' => 'আমরা আপনার অর্ডার দ্রুত এবং দক্ষতার সাথে সরবরাহ করার লক্ষ্য রাখি।',
        'delivery_time' => 'ডেলিভারি সময়',
        'delivery_time_list' => 'ঢাকা: ১-২ কার্যদিবস।|ঢাকার বাইরে: ২-৪ কার্যদিবস।|প্রত্যন্ত অঞ্চল: ৩-৫ কার্যদিবস।|দ্রষ্টব্য: পিক সিজন বা ছুটির দিনে ডেলিভারি সময় পরিবর্তিত হতে পারে।',
        'shipping_charges' => 'শিপিং চার্জ',
        'shipping_charges_list' => 'ঢাকার ভিতরে: ৬০ টাকা (৩০০০ টাকার বেশি অর্ডারে ফ্রি)।|ঢাকার বাইরে: ১২০ টাকা (৫০০০ টাকার বেশি অর্ডারে ফ্রি)।|প্রত্যন্ত অঞ্চল: প্রকৃত শিপিং খরচ প্রযোজ্য হতে পারে।',
        'order_tracking' => 'অর্ডার ট্র্যাকিং',
        'order_tracking_list' => 'ট্র্যাকিং নম্বর: আপনার অর্ডার শিপ হলে আপনি একটি ট্র্যাকিং নম্বর পাবেন।|অনলাইনে ট্র্যাক করুন: আপনার ডেলিভারি স্থিতি পরীক্ষা করতে আমাদের অর্ডার ট্র্যাকিং পৃষ্ঠা ব্যবহার করুন।|আপডেট: আমরা ইমেইল এবং এসএমএসের মাধ্যমে আপনাকে আপডেট রাখব।',
        'order_modification' => '৮. অর্ডার পরিবর্তন',
        'order_modification_text' => 'আপনি যদি আপনার অর্ডার পরিবর্তন করতে চান, দয়া করে যত তাড়াতাড়ি সম্ভব আমাদের সাথে যোগাযোগ করুন।',
        'order_modification_list' => 'শিপ করার আগে: শিপ করার আগে আপনি আপনার অর্ডার পরিবর্তন করতে পারেন (আইটেম, ঠিকানা বা পেমেন্ট পদ্ধতি পরিবর্তন করুন)।|শিপ করার পরে: অর্ডার শিপ হয়ে গেলে, পরিবর্তন সম্ভব নয়।|কীভাবে পরিবর্তন করবেন: আমাদের সহায়তা দলের সাথে info@techpinik.com এ যোগাযোগ করুন অথবা +880 1815 115533 এ কল করুন।|ফি: শিপ করার আগে অর্ডার পরিবর্তনের জন্য কোনও ফি নেই।',
        'cancellation' => '৯. বাতিলকরণ নীতি',
        'cancellation_text' => 'আপনি নিম্নলিখিত শর্তে আপনার অর্ডার বাতিল করতে পারেন:',
        'cancellation_list' => '১ ঘন্টার মধ্যে: অর্ডার দেওয়ার ১ ঘন্টার মধ্যে অর্ডার বাতিল করা যায় কোনো খরচ ছাড়াই।|শিপ করার আগে: শিপ করার আগে বাতিলকরণ ৫% প্রসেসিং ফি সাপেক্ষে হতে পারে।|শিপ করার পরে: শিপ হয়ে গেলে, অর্ডার বাতিল করা যায় না। দয়া করে আমাদের রিফান্ড নীতি দেখুন।|কীভাবে বাতিল করবেন: অবিলম্বে info@techpinik.com এ আমাদের সাথে যোগাযোগ করুন অথবা +880 1815 115533 এ কল করুন।',
        'contact' => '১০. যোগাযোগ',
        'contact_text' => 'আপনার অর্ডার সম্পর্কিত কোনো প্রশ্ন, উদ্বেগ বা সহায়তার প্রয়োজন হলে, দয়া করে আমাদের সাথে যোগাযোগ করুন:',
        'email' => 'ইমেইল',
        'phone' => 'ফোন',
        'address' => 'ঠিকানা',
        'support_hours' => 'সহায়তা সময়',
        'still_questions' => 'আরও প্রশ্ন আছে? আমরা সাহায্য করতে প্রস্তুত!',
        'contact_us' => 'যোগাযোগ করুন',
        'call_us' => 'কল করুন +৮৮০ ১৮১৫ ১১৫৫৩৩',
        'toc_intro' => 'ভূমিকা',
        'toc_stock_availability' => 'স্টক প্রাপ্যতা',
        'toc_pre_order' => 'প্রি-অর্ডার নীতি',
        'toc_pricing' => 'মূল্য নীতি',
        'toc_order_process' => 'অর্ডার প্রক্রিয়া',
        'toc_payment' => 'পেমেন্ট পদ্ধতি',
        'toc_delivery' => 'ডেলিভারি ও শিপিং',
        'toc_order_modification' => 'অর্ডার পরিবর্তন',
        'toc_cancellation' => 'বাতিলকরণ নীতি',
        'toc_contact' => 'যোগাযোগ',
        'or' => 'বা'
    ]
];

$t = $translations[$lang];

// Split list items
$real_time_stock_list = explode('|', $t['real_time_stock_list']);
$stock_discrepancies_list = explode('|', $t['stock_discrepancies_list']);
$pre_order_list = explode('|', $t['pre_order_list']);
$price_display_list = explode('|', $t['price_display_list']);
$price_changes_list = explode('|', $t['price_changes_list']);
$bulk_pricing_list = explode('|', $t['bulk_pricing_list']);
$steps_to_order_list = explode('|', $t['steps_to_order_list']);
$order_confirmation_list = explode('|', $t['order_confirmation_list']);
$payment_list = explode('|', $t['payment_list']);
$delivery_time_list = explode('|', $t['delivery_time_list']);
$shipping_charges_list = explode('|', $t['shipping_charges_list']);
$order_tracking_list = explode('|', $t['order_tracking_list']);
$order_modification_list = explode('|', $t['order_modification_list']);
$cancellation_list = explode('|', $t['cancellation_list']);
?>

<style>
/* ============================================================ */
/* ===== TERMS PAGE STYLES ===== */
/* ============================================================ */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #0a0a2a;
    overflow-x: hidden;
    width: 100%;
    min-height: 100vh;
}

body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(ellipse at 20% 50%, rgba(0, 206, 229, 0.15) 0%, transparent 60%),
        radial-gradient(ellipse at 80% 50%, rgba(75, 32, 222, 0.15) 0%, transparent 60%),
        radial-gradient(ellipse at 50% 80%, rgba(255, 193, 7, 0.08) 0%, transparent 50%);
    z-index: -1;
    pointer-events: none;
}

.container-main {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
    width: 100%;
}

.legal-page {
    padding: 20px 0 50px;
    width: 100%;
    position: relative;
}

/* ===== LANGUAGE SWITCHER ===== */
.lang-switcher-wrapper {
    display: flex;
    justify-content: center;
    margin-bottom: 20px;
}

.lang-switcher {
    display: inline-flex;
    background: rgba(255, 255, 255, 0.06);
    border-radius: 30px;
    padding: 4px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 2px 20px rgba(0, 0, 0, 0.15);
    position: relative;
    overflow: hidden;
}

.lang-switcher a {
    padding: 8px 24px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    color: rgba(255, 255, 255, 0.5);
    transition: all 0.3s ease;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    position: relative;
    z-index: 2;
    border-radius: 0;
}

.lang-switcher a:first-child {
    border-radius: 30px 0 0 30px;
}

.lang-switcher a:last-child {
    border-radius: 0 30px 30px 0;
}

.lang-switcher a.active {
    background: linear-gradient(135deg, #ffc107, #f0a500);
    color: #1a1a2e;
    box-shadow: 0 2px 15px rgba(255, 193, 7, 0.25);
    border-radius: 0;
}

.lang-switcher a:first-child.active {
    border-radius: 30px 0 0 30px;
}

.lang-switcher a:last-child.active {
    border-radius: 0 30px 30px 0;
}

.lang-switcher a:hover:not(.active) {
    color: #fff;
}

/* ===== PAGE BANNER ===== */
.legal-page .page-banner {
    background: linear-gradient(135deg, rgba(0, 206, 229, 0.12) 0%, rgba(75, 32, 222, 0.18) 100%);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    padding: 25px 35px;
    border-radius: 16px;
    margin-bottom: 30px;
    text-align: center;
    color: #fff;
    position: relative;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.06);
}

.legal-page .page-banner::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 200px;
    height: 200px;
    background: rgba(0, 206, 229, 0.04);
    border-radius: 50%;
}

.legal-page .page-banner::after {
    content: '';
    position: absolute;
    bottom: -40%;
    left: -10%;
    width: 150px;
    height: 150px;
    background: rgba(75, 32, 222, 0.04);
    border-radius: 50%;
}

.legal-page .page-banner h1 {
    font-size: 26px;
    font-weight: 700;
    margin-bottom: 4px;
    position: relative;
    z-index: 1;
    text-shadow: 0 0 30px rgba(0, 206, 229, 0.2);
}

.legal-page .page-banner h1 i {
    color: #ffc107;
    margin-right: 10px;
}

.legal-page .page-banner p {
    font-size: 14px;
    opacity: 0.8;
    position: relative;
    z-index: 1;
    color: rgba(255,255,255,0.7);
    margin-bottom: 6px;
}

.legal-page .page-banner .last-updated {
    display: inline-block;
    padding: 3px 14px;
    background: rgba(255, 255, 255, 0.06);
    border-radius: 20px;
    font-size: 11px;
    backdrop-filter: blur(10px);
    position: relative;
    z-index: 1;
    border: 1px solid rgba(255,255,255,0.04);
    color: rgba(255,255,255,0.6);
}

.legal-page .page-banner .last-updated i {
    margin-right: 5px;
    color: #ffc107;
}

/* ===== LEGAL CONTENT ===== */
.legal-content {
    background: rgba(255, 255, 255, 0.04);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 40px 45px;
    border: 1px solid rgba(255, 255, 255, 0.05);
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
}

.legal-content h2 {
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
    margin-top: 35px;
    margin-bottom: 15px;
    padding-bottom: 8px;
    border-bottom: 2px solid rgba(255, 255, 255, 0.05);
    position: relative;
}

.legal-content h2:first-of-type {
    margin-top: 0;
}

.legal-content h2::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 40px;
    height: 2px;
    background: linear-gradient(90deg, #ffc107, transparent);
    border-radius: 2px;
}

.legal-content h3 {
    font-size: 17px;
    font-weight: 600;
    color: #ffc107;
    margin-top: 20px;
    margin-bottom: 8px;
}

.legal-content p {
    font-size: 14px;
    line-height: 1.8;
    color: rgba(255, 255, 255, 0.75);
    margin-bottom: 12px;
}

.legal-content ul {
    margin: 10px 0 18px 18px;
}

.legal-content ul li {
    font-size: 14px;
    line-height: 1.8;
    color: rgba(255, 255, 255, 0.75);
    margin-bottom: 6px;
    list-style: none;
    padding-left: 18px;
    position: relative;
}

.legal-content ul li::before {
    content: '▸';
    position: absolute;
    left: 0;
    color: #ffc107;
}

.legal-content .highlight-box {
    background: rgba(255, 193, 7, 0.05);
    border-left: 3px solid #ffc107;
    padding: 15px 20px;
    border-radius: 10px;
    margin: 18px 0;
}

.legal-content .highlight-box p {
    margin-bottom: 0;
    color: rgba(255,255,255,0.85);
    font-size: 14px;
}

.legal-content .highlight-box i {
    color: #ffc107;
    margin-right: 8px;
}

.legal-content .table-of-contents {
    background: rgba(255, 255, 255, 0.03);
    padding: 20px 25px;
    border-radius: 14px;
    margin-bottom: 25px;
    border: 1px solid rgba(255, 255, 255, 0.04);
}

.legal-content .table-of-contents h3 {
    margin-top: 0;
    color: #ffffff;
    font-size: 15px;
}

.legal-content .table-of-contents h3 i {
    color: #ffc107;
    margin-right: 8px;
}

.legal-content .table-of-contents ul {
    margin: 8px 0 0 0;
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 4px 20px;
}

.legal-content .table-of-contents ul li {
    list-style: none;
    font-size: 13px;
    padding-left: 0;
}

.legal-content .table-of-contents ul li::before {
    content: '';
    display: none;
}

.legal-content .table-of-contents ul li a {
    color: rgba(255, 255, 255, 0.65);
    text-decoration: none;
    transition: 0.3s;
    padding-left: 0;
}

.legal-content .table-of-contents ul li a:hover {
    color: #ffc107;
    padding-left: 5px;
}

.legal-content .table-of-contents ul li a::before {
    content: '▸ ';
    color: #ffc107;
}

.legal-content a {
    color: #ffc107;
    text-decoration: none;
    transition: 0.3s;
    font-weight: 500;
}

.legal-content a:hover {
    color: #fff;
    text-decoration: underline;
}

/* ============================================================ */
/* ===== RESPONSIVE ===== */
/* ============================================================ */

@media (max-width: 1200px) {
    .container-main { padding: 0 20px; }
}

@media (max-width: 992px) {
    .container-main { padding: 0 15px !important; }
    .legal-page .page-banner { padding: 20px 25px; }
    .legal-page .page-banner h1 { font-size: 22px; }
    .legal-content { padding: 25px 20px; }
    .legal-content .table-of-contents ul {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .container-main { padding: 0 16px !important; }
    .legal-page { padding: 15px 0 30px; }
    .legal-page .page-banner { 
        padding: 18px 20px;
        border-radius: 12px;
    }
    .legal-page .page-banner h1 { 
        font-size: 20px; 
    }
    .legal-page .page-banner p { 
        font-size: 13px; 
    }
    .legal-page .page-banner .last-updated { 
        font-size: 10px; 
        padding: 2px 12px;
    }
    .legal-content { 
        padding: 18px 16px; 
        border-radius: 14px;
    }
    .legal-content h2 { 
        font-size: 18px; 
        margin-top: 25px;
    }
    .legal-content h3 { 
        font-size: 15px; 
    }
    .legal-content p, 
    .legal-content ul li { 
        font-size: 13px; 
    }
    .legal-content .table-of-contents {
        padding: 15px 16px;
    }
    .legal-content .highlight-box {
        padding: 12px 16px;
    }
    .lang-switcher a { 
        padding: 6px 16px; 
        font-size: 12px; 
    }
}

@media (max-width: 576px) {
    .container-main { padding: 0 14px !important; }
    .legal-page .page-banner { 
        padding: 14px 16px;
        border-radius: 10px;
    }
    .legal-page .page-banner h1 { 
        font-size: 18px; 
    }
    .legal-page .page-banner p { 
        font-size: 12px; 
    }
    .legal-page .page-banner .last-updated { 
        font-size: 9px; 
        padding: 2px 10px;
    }
    .legal-content { 
        padding: 14px 12px; 
        border-radius: 10px;
    }
    .legal-content h2 { 
        font-size: 16px; 
        margin-top: 20px;
    }
    .legal-content h3 { 
        font-size: 14px; 
    }
    .legal-content p, 
    .legal-content ul li { 
        font-size: 12px; 
        line-height: 1.7;
    }
    .legal-content .table-of-contents {
        padding: 12px 14px;
    }
    .legal-content .table-of-contents ul li {
        font-size: 12px;
    }
    .legal-content .highlight-box {
        padding: 10px 14px;
    }
    .legal-content .highlight-box p {
        font-size: 12px;
    }
    .lang-switcher a { 
        padding: 4px 12px; 
        font-size: 11px; 
    }
}
</style>

<!-- ============================================================ -->
<!-- ===== MAIN CONTENT ===== -->
<!-- ============================================================ -->

<div class="legal-page">
    <div class="container-main">
        
        <!-- ===== LANGUAGE SWITCHER ===== -->
        <div class="lang-switcher-wrapper">
            <div class="lang-switcher">
                <a href="?lang=bn" class="<?php echo $lang === 'bn' ? 'active' : ''; ?>">বাংলা</a>
                <a href="?lang=en" class="<?php echo $lang === 'en' ? 'active' : ''; ?>">ENG</a>
            </div>
        </div>
        
        <!-- ===== PAGE BANNER ===== -->
        <div class="page-banner">
            <h1><i class="fas fa-file-contract"></i> <?php echo $t['page_title']; ?></h1>
            <p><?php echo $t['page_subtitle']; ?></p>
            <div class="last-updated">
                <i class="fas fa-calendar-alt"></i> <?php echo $t['last_updated']; ?>: <?php echo date('F d, Y'); ?>
            </div>
        </div>
        
        <!-- ===== CONTENT ===== -->
        <div class="legal-content">
            
            <!-- ===== TABLE OF CONTENTS ===== -->
            <div class="table-of-contents">
                <h3><i class="fas fa-list"></i> <?php echo $t['table_title']; ?></h3>
                <ul>
                    <li><a href="#intro"><?php echo $t['toc_intro']; ?></a></li>
                    <li><a href="#stock-availability"><?php echo $t['toc_stock_availability']; ?></a></li>
                    <li><a href="#pre-order"><?php echo $t['toc_pre_order']; ?></a></li>
                    <li><a href="#pricing"><?php echo $t['toc_pricing']; ?></a></li>
                    <li><a href="#order-process"><?php echo $t['toc_order_process']; ?></a></li>
                    <li><a href="#payment"><?php echo $t['toc_payment']; ?></a></li>
                    <li><a href="#delivery"><?php echo $t['toc_delivery']; ?></a></li>
                    <li><a href="#order-modification"><?php echo $t['toc_order_modification']; ?></a></li>
                    <li><a href="#cancellation"><?php echo $t['toc_cancellation']; ?></a></li>
                    <li><a href="#contact"><?php echo $t['toc_contact']; ?></a></li>
                </ul>
            </div>
            
            <!-- ===== 1. INTRODUCTION ===== -->
            <h2 id="intro"><?php echo $t['intro']; ?></h2>
            <p><?php echo $t['intro_text']; ?></p>
            <p><?php echo $t['intro_text2']; ?></p>
            
            <div class="highlight-box">
                <p><i class="fas fa-info-circle"></i> <strong><?php echo $t['key_point']; ?></strong></p>
            </div>
            
            <!-- ===== 2. STOCK AVAILABILITY ===== -->
            <h2 id="stock-availability"><?php echo $t['stock_availability']; ?></h2>
            <p><?php echo $t['stock_availability_text']; ?></p>
            
            <h3><?php echo $t['real_time_stock']; ?></h3>
            <ul>
                <?php foreach($real_time_stock_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <h3><?php echo $t['stock_discrepancies']; ?></h3>
            <ul>
                <?php foreach($stock_discrepancies_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 3. PRE-ORDER POLICY ===== -->
            <h2 id="pre-order"><?php echo $t['pre_order']; ?></h2>
            <p><?php echo $t['pre_order_text']; ?></p>
            <ul>
                <?php foreach($pre_order_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <div class="highlight-box">
                <p><i class="fas fa-clock"></i> <strong><?php echo $t['pre_order_note']; ?></strong></p>
            </div>
            
            <!-- ===== 4. PRICING POLICY ===== -->
            <h2 id="pricing"><?php echo $t['pricing']; ?></h2>
            <p><?php echo $t['pricing_text']; ?></p>
            
            <h3><?php echo $t['price_display']; ?></h3>
            <ul>
                <?php foreach($price_display_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <h3><?php echo $t['price_changes']; ?></h3>
            <ul>
                <?php foreach($price_changes_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <h3><?php echo $t['bulk_pricing']; ?></h3>
            <ul>
                <?php foreach($bulk_pricing_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 5. ORDERING PROCESS ===== -->
            <h2 id="order-process"><?php echo $t['order_process']; ?></h2>
            <p><?php echo $t['order_process_text']; ?></p>
            
            <h3><?php echo $t['steps_to_order']; ?></h3>
            <ul>
                <?php foreach($steps_to_order_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <h3><?php echo $t['order_confirmation']; ?></h3>
            <ul>
                <?php foreach($order_confirmation_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 6. PAYMENT METHODS ===== -->
            <h2 id="payment"><?php echo $t['payment']; ?></h2>
            <p><?php echo $t['payment_text']; ?></p>
            <ul>
                <?php foreach($payment_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <div class="highlight-box">
                <p><i class="fas fa-lock"></i> <strong><?php echo $t['payment_note']; ?></strong></p>
            </div>
            
            <!-- ===== 7. DELIVERY & SHIPPING ===== -->
            <h2 id="delivery"><?php echo $t['delivery']; ?></h2>
            <p><?php echo $t['delivery_text']; ?></p>
            
            <h3><?php echo $t['delivery_time']; ?></h3>
            <ul>
                <?php foreach($delivery_time_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <h3><?php echo $t['shipping_charges']; ?></h3>
            <ul>
                <?php foreach($shipping_charges_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <h3><?php echo $t['order_tracking']; ?></h3>
            <ul>
                <?php foreach($order_tracking_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 8. ORDER MODIFICATION ===== -->
            <h2 id="order-modification"><?php echo $t['order_modification']; ?></h2>
            <p><?php echo $t['order_modification_text']; ?></p>
            <ul>
                <?php foreach($order_modification_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 9. CANCELLATION POLICY ===== -->
            <h2 id="cancellation"><?php echo $t['cancellation']; ?></h2>
            <p><?php echo $t['cancellation_text']; ?></p>
            <ul>
                <?php foreach($cancellation_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 10. CONTACT US ===== -->
            <h2 id="contact"><?php echo $t['contact']; ?></h2>
            <p><?php echo $t['contact_text']; ?></p>
            <ul>
                <li><strong><?php echo $t['email']; ?>:</strong> <a href="mailto:info@techpinik.com">info@techpinik.com</a></li>
                <li><strong><?php echo $t['phone']; ?>:</strong> <a href="tel:+8801815115533">+880 1815 115533</a></li>
                <li><strong><?php echo $t['address']; ?>:</strong> 1034, East Shevrapara, Kafrul, Mirpur, Dhaka-1216, Bangladesh</li>
                <li><strong><?php echo $t['support_hours']; ?>:</strong> 10 AM - 9 PM (Daily)</li>
            </ul>
            
            <!-- ===== STILL HAVE QUESTIONS? ===== -->
            <div style="margin-top: 35px; padding: 20px; background: rgba(255, 193, 7, 0.06); border-radius: 12px; border: 1px solid rgba(255, 193, 7, 0.1); text-align: center;">
                <p style="color: rgba(255,255,255,0.8); font-size: 15px; margin-bottom: 5px;">
                    <i class="fas fa-question-circle" style="color: #ffc107;"></i> 
                    <?php echo $t['still_questions']; ?>
                </p>
                <p style="color: rgba(255,255,255,0.6); font-size: 13px;">
                    <a href="<?php echo $base_url; ?>/contact" style="color: #ffc107; font-weight: 600; text-decoration: none;"><?php echo $t['contact_us']; ?></a> 
                    <?php echo $t['or']; ?> 
                    <a href="tel:+8801815115533" style="color: #ffc107; font-weight: 600; text-decoration: none;"><?php echo $t['call_us']; ?></a>
                </p>
            </div>
            
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- ===== INCLUDE FOOTER ===== -->
<!-- ============================================================ -->

<?php include __DIR__ . '/../../includes/footer.php'; ?>