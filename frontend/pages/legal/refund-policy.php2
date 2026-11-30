<?php
// =============================================
// REFUND POLICY PAGE - TECH PINIK (Bilingual ENG/BAN)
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
$page_title = $lang === 'bn' ? 'রিটার্ন ও রিফান্ড নীতি - টেকপিনিক' : 'Refund Policy - TechPinik';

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
        'page_title' => 'Refund Policy',
        'page_subtitle' => 'Learn about our refund, return, and exchange policies.',
        'last_updated' => 'Last Updated',
        'table_title' => 'Table of Contents',
        'intro' => '1. Introduction',
        'intro_text' => 'At TechPinik, we want you to be completely satisfied with your purchase. If you are not happy with your order for any reason, we are here to help. This Refund Policy outlines our policies and procedures regarding returns, refunds, and exchanges.',
        'intro_text2' => 'Please read this policy carefully before making a purchase. By placing an order with TechPinik, you agree to the terms and conditions outlined in this policy.',
        'quick_note' => 'Quick Note: Most products come with a 7-day return policy from the date of delivery. Conditions apply.',
        'return_eligibility' => '2. Return Eligibility',
        'return_eligibility_text' => 'To be eligible for a return, the following conditions must be met:',
        'return_eligibility_list' => 'Time Frame: Return requests must be initiated within 7 days of receiving the product.|Condition: The product must be in its original condition, unused, with all original packaging, tags, and accessories intact.|Proof of Purchase: You must provide the original invoice or order confirmation.|Non-returnable Items: Some items cannot be returned (see Section 6 for details).',
        'return_process' => '3. Return Process',
        'return_process_text' => 'To initiate a return, please follow these steps:',
        'return_process_list' => 'Step 1: Contact our customer support team at info@techpinik.com or call +880 1815 115533.|Step 2: Provide your order number, product details, and reason for return.|Step 3: Wait for return authorization from our team.|Step 4: Pack the product securely in its original packaging.|Step 5: Ship the product to our return address (provided during the return process).|Step 6: Once we receive and inspect the product, we will process your refund or exchange.',
        'refund_methods' => '4. Refund Methods',
        'refund_methods_text' => 'Once your return is approved, refunds will be processed as follows:',
        'refund_methods_list' => 'Original Payment Method: Refunds will be credited back to your original payment method within 5-10 business days.|Store Credit: You may also choose to receive store credit for future purchases.|Bank Transfer: For cash on delivery orders, refunds may be processed via bank transfer (Bkash, Nagad, Rocket, or bank account).|Processing Time: Refund processing time may vary depending on your bank or payment provider.',
        'refund_note' => 'Processing Time: Please allow 5-10 business days for the refund to reflect in your account after approval.',
        'exchange' => '5. Exchange Policy',
        'exchange_text' => 'If you received a defective or wrong product, we offer exchanges for the same product or a similar product of equal value. Exchange requests must be initiated within 7 days of delivery.',
        'exchange_list' => 'Defective Products: If the product is defective, we will replace it at no additional cost.|Wrong Product: If you received the wrong product, we will exchange it for the correct one.|Size/Color Issues: If you need a different size or color, please contact us to check availability.',
        'non_returnable' => '6. Non-Returnable Items',
        'non_returnable_text' => 'The following items are non-returnable and non-refundable:',
        'non_returnable_list' => 'Customized Products: Items that have been customized or personalized for you.|Opened Software: Software, games, or media that have been opened or used.|Hygiene Products: Personal care items, cosmetics, or hygiene products.|Clearance Items: Products marked as "Clearance" or "Final Sale."|Digital Products: Digital downloads, e-books, or online courses.|Perishable Goods: Items that expire or have a limited shelf life.',
        'return_shipping' => '7. Return Shipping',
        'return_shipping_list' => 'Defective/Wrong Products: We will cover the return shipping costs for defective or wrong products.|Customer Preference: If you are returning a product due to a change of mind, you will be responsible for the return shipping costs.|Shipping Address: Return shipping address will be provided after return authorization.|Shipping Insurance: We recommend using a trackable shipping service or purchasing shipping insurance for valuable items.',
        'cancellation' => '8. Order Cancellation',
        'cancellation_text' => 'You can cancel your order under the following conditions:',
        'cancellation_list' => 'Before Processing: Orders can be canceled within 1 hour of placing the order at no charge.|After Processing: If the order has been processed but not shipped, we may charge a 5% cancellation fee.|After Shipping: Once the order has been shipped, it cannot be canceled. Please follow our Return Policy instead.|How to Cancel: Contact us immediately at info@techpinik.com or call +880 1815 115533.',
        'damaged_items' => '9. Damaged or Defective Items',
        'damaged_items_text' => 'If you receive a damaged or defective item, please follow these steps:',
        'damaged_items_list' => 'Inspection: Inspect your package immediately upon arrival.|Report: Report any damage or defect within 24 hours of delivery.|Evidence: Provide photos of the damage or defect to our support team.|Resolution: We will arrange for a replacement or refund at no additional cost.|Return: You may be required to return the damaged item for inspection.',
        'damaged_note' => 'Important: Please take photos of the damaged packaging and product before opening. This helps us process your claim faster.',
        'contact' => '10. Contact Us',
        'contact_text' => 'If you have any questions, concerns, or need assistance with a return or refund, please contact us:',
        'email' => 'Email',
        'phone' => 'Phone',
        'address' => 'Address',
        'support_hours' => 'Support Hours',
        'still_questions' => 'Still have questions? We\'re here to help!',
        'contact_us' => 'Contact Us',
        'call_us' => 'Call +880 1815 115533',
        'toc_intro' => 'Introduction',
        'toc_return_eligibility' => 'Return Eligibility',
        'toc_return_process' => 'Return Process',
        'toc_refund_methods' => 'Refund Methods',
        'toc_exchange' => 'Exchange Policy',
        'toc_non_returnable' => 'Non-Returnable Items',
        'toc_return_shipping' => 'Return Shipping',
        'toc_cancellation' => 'Order Cancellation',
        'toc_damaged_items' => 'Damaged or Defective Items',
        'toc_contact' => 'Contact Us',
        'or' => 'or'
    ],
    'bn' => [
        'page_title' => 'রিটার্ন ও রিফান্ড নীতি',
        'page_subtitle' => 'আমাদের রিটার্ন, রিফান্ড এবং এক্সচেঞ্জ নীতি সম্পর্কে জানুন।',
        'last_updated' => 'সর্বশেষ আপডেট',
        'table_title' => 'সূচিপত্র',
        'intro' => '১. ভূমিকা',
        'intro_text' => 'টেকপিনিকে, আমরা চাই আপনি আপনার কেনাকাটায় সম্পূর্ণ সন্তুষ্ট হন। যদি আপনি কোনো কারণে আপনার অর্ডার নিয়ে সন্তুষ্ট না হন, আমরা সাহায্য করতে প্রস্তুত। এই রিফান্ড নীতি রিটার্ন, রিফান্ড এবং এক্সচেঞ্জ সংক্রান্ত আমাদের নীতি এবং পদ্ধতিগুলি বর্ণনা করে।',
        'intro_text2' => 'কেনাকাটা করার আগে দয়া করে এই নীতিটি মনোযোগ সহকারে পড়ুন। টেকপিনিকে অর্ডার করার মাধ্যমে, আপনি এই নীতিতে বর্ণিত শর্তাবলী মেনে চলতে সম্মত হন।',
        'quick_note' => 'দ্রষ্টব্য: বেশিরভাগ পণ্যের জন্য ডেলিভারির তারিখ থেকে ৭ দিনের রিটার্ন নীতি প্রযোজ্য। শর্ত প্রযোজ্য।',
        'return_eligibility' => '২. রিটার্নের যোগ্যতা',
        'return_eligibility_text' => 'রিটার্নের জন্য যোগ্য হতে নিম্নলিখিত শর্তগুলি পূরণ করতে হবে:',
        'return_eligibility_list' => 'সময়সীমা: পণ্য পাওয়ার ৭ দিনের মধ্যে রিটার্ন অনুরোধ শুরু করতে হবে।|শর্ত: পণ্যটি অবশ্যই তার মূল অবস্থায়, অব্যবহৃত, সমস্ত আসল প্যাকেজিং, ট্যাগ এবং আনুষাঙ্গিক সহ থাকতে হবে।|ক্রয়ের প্রমাণ: আপনাকে অবশ্যই আসল ইনভয়েস বা অর্ডার কনফর্মেশন প্রদান করতে হবে।|অ-রিটার্নযোগ্য আইটেম: কিছু আইটেম রিটার্ন করা যায় না (বিস্তারিতের জন্য বিভাগ ৬ দেখুন)।',
        'return_process' => '৩. রিটার্ন প্রক্রিয়া',
        'return_process_text' => 'রিটার্ন শুরু করতে, দয়া করে এই পদক্ষেপগুলি অনুসরণ করুন:',
        'return_process_list' => 'ধাপ ১: আমাদের গ্রাহক সহায়তা দলের সাথে info@techpinik.com এ যোগাযোগ করুন অথবা +880 1815 115533 এ কল করুন।|ধাপ ২: আপনার অর্ডার নম্বর, পণ্যের বিবরণ এবং ফেরতের কারণ প্রদান করুন।|ধাপ ৩: আমাদের দল থেকে রিটার্ন অনুমোদনের জন্য অপেক্ষা করুন।|ধাপ ৪: পণ্যটি তার আসল প্যাকেজিংয়ে নিরাপদে প্যাক করুন।|ধাপ ৫: পণ্যটি আমাদের রিটার্ন ঠিকানায় পাঠান (রিটার্ন প্রক্রিয়ার সময় দেওয়া হবে)।|ধাপ ৬: আমরা পণ্যটি গ্রহণ এবং পরিদর্শন করার পরে, আমরা আপনার রিফান্ড বা এক্সচেঞ্জ প্রক্রিয়া করব।',
        'refund_methods' => '৪. রিফান্ড পদ্ধতি',
        'refund_methods_text' => 'আপনার রিটার্ন অনুমোদিত হলে, রিফান্ড নিম্নরূপ প্রক্রিয়া করা হবে:',
        'refund_methods_list' => 'আসল পেমেন্ট পদ্ধতি: রিফান্ড ৫-১০ কার্যদিবসের মধ্যে আপনার আসল পেমেন্ট পদ্ধতিতে জমা হবে।|স্টোর ক্রেডিট: আপনি ভবিষ্যতের কেনাকাটার জন্য স্টোর ক্রেডিট নিতে পারেন।|ব্যাংক ট্রান্সফার: ক্যাশ অন ডেলিভারি অর্ডারের জন্য, রিফান্ড ব্যাংক ট্রান্সফারের মাধ্যমে প্রক্রিয়া করা হতে পারে (বিকাশ, নগদ, রকেট, বা ব্যাংক অ্যাকাউন্ট)।|প্রক্রিয়াকরণ সময়: রিফান্ড প্রক্রিয়াকরণ সময় আপনার ব্যাংক বা পেমেন্ট প্রদানকারীর উপর নির্ভর করে পরিবর্তিত হতে পারে।',
        'refund_note' => 'প্রক্রিয়াকরণ সময়: অনুমোদনের পরে আপনার অ্যাকাউন্টে রিফান্ড প্রতিফলিত হতে ৫-১০ কার্যদিবস সময় দিন।',
        'exchange' => '৫. এক্সচেঞ্জ নীতি',
        'exchange_text' => 'যদি আপনি একটি ত্রুটিপূর্ণ বা ভুল পণ্য পান, আমরা একই পণ্য বা সমান মূল্যের অনুরূপ পণ্যের জন্য এক্সচেঞ্জ অফার করি। ডেলিভারির ৭ দিনের মধ্যে এক্সচেঞ্জ অনুরোধ শুরু করতে হবে।',
        'exchange_list' => 'ত্রুটিপূর্ণ পণ্য: পণ্যটি ত্রুটিপূর্ণ হলে, আমরা কোনো অতিরিক্ত খরচ ছাড়াই এটি প্রতিস্থাপন করব।|ভুল পণ্য: আপনি যদি ভুল পণ্য পান, আমরা এটি সঠিক পণ্যের জন্য বিনিময় করব।|আকার/রঙের সমস্যা: আপনার যদি ভিন্ন আকার বা রঙের প্রয়োজন হয়, প্রাপ্যতা জানতে আমাদের সাথে যোগাযোগ করুন।',
        'non_returnable' => '৬. অ-রিটার্নযোগ্য আইটেম',
        'non_returnable_text' => 'নিম্নলিখিত আইটেমগুলি অ-রিটার্নযোগ্য এবং অ-রিফান্ডেবল:',
        'non_returnable_list' => 'কাস্টমাইজড পণ্য: আপনার জন্য কাস্টমাইজড বা ব্যক্তিগতকৃত আইটেম।|খোলা সফটওয়্যার: সফটওয়্যার, গেমস বা মিডিয়া যা খোলা বা ব্যবহার করা হয়েছে।|হাইজিন পণ্য: ব্যক্তিগত যত্ন আইটেম, প্রসাধনী বা হাইজিন পণ্য।|ক্লিয়ারেন্স আইটেম: "ক্লিয়ারেন্স" বা "চূড়ান্ত বিক্রয়" হিসাবে চিহ্নিত পণ্য।|ডিজিটাল পণ্য: ডিজিটাল ডাউনলোড, ই-বুক বা অনলাইন কোর্স।|পচনশীল পণ্য: মেয়াদোত্তীর্ণ বা সীমিত শেলফ লাইফ আছে এমন আইটেম।',
        'return_shipping' => '৭. রিটার্ন শিপিং',
        'return_shipping_list' => 'ত্রুটিপূর্ণ/ভুল পণ্য: আমরা ত্রুটিপূর্ণ বা ভুল পণ্যের জন্য রিটার্ন শিপিং খরচ বহন করব।|গ্রাহকের পছন্দ: আপনি যদি মন পরিবর্তনের কারণে একটি পণ্য ফেরত দেন, তাহলে আপনি রিটার্ন শিপিং খরচের জন্য দায়ী থাকবেন।|শিপিং ঠিকানা: রিটার্ন শিপিং ঠিকানা রিটার্ন অনুমোদনের পরে প্রদান করা হবে।|শিপিং বীমা: আমরা মূল্যবান আইটেমগুলির জন্য একটি ট্র্যাকযোগ্য শিপিং পরিষেবা ব্যবহার বা শিপিং বীমা কেনার পরামর্শ দিই।',
        'cancellation' => '৮. অর্ডার বাতিলকরণ',
        'cancellation_text' => 'আপনি নিম্নলিখিত শর্তে আপনার অর্ডার বাতিল করতে পারেন:',
        'cancellation_list' => 'প্রক্রিয়াকরণের আগে: অর্ডার দেওয়ার ১ ঘন্টার মধ্যে অর্ডার বাতিল করা যায় কোনো খরচ ছাড়াই।|প্রক্রিয়াকরণের পরে: অর্ডার প্রক্রিয়া করা হয়েছে কিন্তু শিপ করা হয়নি, আমরা ৫% বাতিল ফি নিতে পারি।|শিপ করার পরে: অর্ডার শিপ হয়ে গেলে, এটি বাতিল করা যায় না। দয়া করে পরিবর্তে আমাদের রিটার্ন নীতি অনুসরণ করুন।|কীভাবে বাতিল করবেন: অবিলম্বে info@techpinik.com এ আমাদের সাথে যোগাযোগ করুন অথবা +880 1815 115533 এ কল করুন।',
        'damaged_items' => '৯. ক্ষতিগ্রস্ত বা ত্রুটিপূর্ণ আইটেম',
        'damaged_items_text' => 'আপনি যদি একটি ক্ষতিগ্রস্ত বা ত্রুটিপূর্ণ আইটেম পান, দয়া করে এই পদক্ষেপগুলি অনুসরণ করুন:',
        'damaged_items_list' => 'পরিদর্শন: আসার সাথে সাথেই আপনার প্যাকেজটি পরিদর্শন করুন।|রিপোর্ট: ডেলিভারির ২৪ ঘন্টার মধ্যে কোনো ক্ষতি বা ত্রুটি রিপোর্ট করুন।|প্রমাণ: আমাদের সহায়তা দলকে ক্ষতি বা ত্রুটির ছবি প্রদান করুন।|সমাধান: আমরা কোনো অতিরিক্ত খরচ ছাড়াই প্রতিস্থাপন বা রিফান্ডের ব্যবস্থা করব।|রিটার্ন: পরিদর্শনের জন্য আপনাকে ক্ষতিগ্রস্ত আইটেমটি ফেরত দিতে হতে পারে।',
        'damaged_note' => 'গুরুত্বপূর্ণ: খোলার আগে দয়া করে ক্ষতিগ্রস্ত প্যাকেজিং এবং পণ্যের ছবি তুলুন। এটি আমাদের আপনার দাবি দ্রুত প্রক্রিয়া করতে সাহায্য করে।',
        'contact' => '১০. যোগাযোগ',
        'contact_text' => 'রিটার্ন বা রিফান্ড সম্পর্কিত কোনো প্রশ্ন, উদ্বেগ বা সহায়তার প্রয়োজন হলে, দয়া করে আমাদের সাথে যোগাযোগ করুন:',
        'email' => 'ইমেইল',
        'phone' => 'ফোন',
        'address' => 'ঠিকানা',
        'support_hours' => 'সহায়তা সময়',
        'still_questions' => 'আরও প্রশ্ন আছে? আমরা সাহায্য করতে প্রস্তুত!',
        'contact_us' => 'যোগাযোগ করুন',
        'call_us' => 'কল করুন +৮৮০ ১৮১৫ ১১৫৫৩৩',
        'toc_intro' => 'ভূমিকা',
        'toc_return_eligibility' => 'রিটার্নের যোগ্যতা',
        'toc_return_process' => 'রিটার্ন প্রক্রিয়া',
        'toc_refund_methods' => 'রিফান্ড পদ্ধতি',
        'toc_exchange' => 'এক্সচেঞ্জ নীতি',
        'toc_non_returnable' => 'অ-রিটার্নযোগ্য আইটেম',
        'toc_return_shipping' => 'রিটার্ন শিপিং',
        'toc_cancellation' => 'অর্ডার বাতিলকরণ',
        'toc_damaged_items' => 'ক্ষতিগ্রস্ত বা ত্রুটিপূর্ণ আইটেম',
        'toc_contact' => 'যোগাযোগ',
        'or' => 'বা'
    ]
];

$t = $translations[$lang];

// Split list items
$return_eligibility_list = explode('|', $t['return_eligibility_list']);
$return_process_list = explode('|', $t['return_process_list']);
$refund_methods_list = explode('|', $t['refund_methods_list']);
$exchange_list = explode('|', $t['exchange_list']);
$non_returnable_list = explode('|', $t['non_returnable_list']);
$return_shipping_list = explode('|', $t['return_shipping_list']);
$cancellation_list = explode('|', $t['cancellation_list']);
$damaged_items_list = explode('|', $t['damaged_items_list']);
?>

<style>
/* ============================================================ */
/* ===== REFUND POLICY PAGE STYLES ===== */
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
            <h1><i class="fas fa-undo-alt"></i> <?php echo $t['page_title']; ?></h1>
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
                    <li><a href="#return-eligibility"><?php echo $t['toc_return_eligibility']; ?></a></li>
                    <li><a href="#return-process"><?php echo $t['toc_return_process']; ?></a></li>
                    <li><a href="#refund-methods"><?php echo $t['toc_refund_methods']; ?></a></li>
                    <li><a href="#exchange"><?php echo $t['toc_exchange']; ?></a></li>
                    <li><a href="#non-returnable"><?php echo $t['toc_non_returnable']; ?></a></li>
                    <li><a href="#return-shipping"><?php echo $t['toc_return_shipping']; ?></a></li>
                    <li><a href="#cancellation"><?php echo $t['toc_cancellation']; ?></a></li>
                    <li><a href="#damaged-items"><?php echo $t['toc_damaged_items']; ?></a></li>
                    <li><a href="#contact"><?php echo $t['toc_contact']; ?></a></li>
                </ul>
            </div>
            
            <!-- ===== 1. INTRODUCTION ===== -->
            <h2 id="intro"><?php echo $t['intro']; ?></h2>
            <p><?php echo $t['intro_text']; ?></p>
            <p><?php echo $t['intro_text2']; ?></p>
            
            <div class="highlight-box">
                <p><i class="fas fa-info-circle"></i> <strong><?php echo $t['quick_note']; ?></strong></p>
            </div>
            
            <!-- ===== 2. RETURN ELIGIBILITY ===== -->
            <h2 id="return-eligibility"><?php echo $t['return_eligibility']; ?></h2>
            <p><?php echo $t['return_eligibility_text']; ?></p>
            <ul>
                <?php foreach($return_eligibility_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 3. RETURN PROCESS ===== -->
            <h2 id="return-process"><?php echo $t['return_process']; ?></h2>
            <p><?php echo $t['return_process_text']; ?></p>
            <ul>
                <?php foreach($return_process_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 4. REFUND METHODS ===== -->
            <h2 id="refund-methods"><?php echo $t['refund_methods']; ?></h2>
            <p><?php echo $t['refund_methods_text']; ?></p>
            <ul>
                <?php foreach($refund_methods_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <div class="highlight-box">
                <p><i class="fas fa-clock"></i> <strong><?php echo $t['refund_note']; ?></strong></p>
            </div>
            
            <!-- ===== 5. EXCHANGE POLICY ===== -->
            <h2 id="exchange"><?php echo $t['exchange']; ?></h2>
            <p><?php echo $t['exchange_text']; ?></p>
            <ul>
                <?php foreach($exchange_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 6. NON-RETURNABLE ITEMS ===== -->
            <h2 id="non-returnable"><?php echo $t['non_returnable']; ?></h2>
            <p><?php echo $t['non_returnable_text']; ?></p>
            <ul>
                <?php foreach($non_returnable_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 7. RETURN SHIPPING ===== -->
            <h2 id="return-shipping"><?php echo $t['return_shipping']; ?></h2>
            <ul>
                <?php foreach($return_shipping_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 8. ORDER CANCELLATION ===== -->
            <h2 id="cancellation"><?php echo $t['cancellation']; ?></h2>
            <p><?php echo $t['cancellation_text']; ?></p>
            <ul>
                <?php foreach($cancellation_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 9. DAMAGED OR DEFECTIVE ITEMS ===== -->
            <h2 id="damaged-items"><?php echo $t['damaged_items']; ?></h2>
            <p><?php echo $t['damaged_items_text']; ?></p>
            <ul>
                <?php foreach($damaged_items_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <div class="highlight-box">
                <p><i class="fas fa-camera"></i> <strong><?php echo $t['damaged_note']; ?></strong></p>
            </div>
            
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