<?php
// =============================================
// PRIVACY POLICY PAGE - TECH PINIK (Bilingual ENG/BAN)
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
$page_title = $lang === 'bn' ? 'গোপনীয়তা নীতি - টেকপিনিক' : 'Privacy Policy - TechPinik';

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
        'page_title' => 'Privacy Policy',
        'page_subtitle' => 'Your privacy matters to us. Learn how we collect, use, and protect your information.',
        'last_updated' => 'Last Updated',
        'table_title' => 'Table of Contents',
        'intro' => '1. Introduction',
        'intro_text' => 'Welcome to TechPinik\'s Privacy Policy. This policy explains how we collect, use, disclose, and safeguard your personal information when you visit our website, use our services, or interact with us.',
        'intro_text2' => 'By using TechPinik\'s website and services, you agree to the collection and use of information in accordance with this policy. We are committed to protecting your privacy and ensuring that your personal information is handled in a safe and responsible manner.',
        'key_principle' => 'Key Principle: We only collect information that helps us serve you better. We never sell your personal data to third parties.',
        'info_collect' => '2. Information We Collect',
        'info_collect_text' => 'We may collect the following types of information:',
        'personal_info' => 'Personal Information',
        'personal_info_list' => 'Contact Details: Name, email address, phone number, shipping address|Account Information: Username, password (encrypted), order history|Payment Information: Payment method details (processed securely via third-party gateways)|Communication: Messages you send us via contact forms, email, or chat',
        'non_personal' => 'Non-Personal Information',
        'non_personal_list' => 'Device Information: IP address, browser type, operating system|Usage Data: Pages visited, time spent, clicks, search queries|Cookies: Small data files stored on your device to enhance your experience',
        'info_use' => '3. How We Use Your Information',
        'info_use_text' => 'We use your information for the following purposes:',
        'info_use_list' => 'Order Processing: To process and fulfill your orders, including delivery and customer support|Account Management: To create and manage your account, provide customer service|Marketing: To send promotional materials (only with your consent)|Improvement: To analyze usage patterns and improve our website and services|Security: To detect and prevent fraud, protect our systems|Legal Compliance: To comply with applicable laws and regulations',
        'cookies' => '4. Cookies & Tracking',
        'cookies_text' => 'We use cookies and similar tracking technologies to enhance your browsing experience. Cookies are small text files stored on your device that help us remember your preferences and understand how you use our website.',
        'cookies_types' => 'Types of Cookies We Use',
        'cookies_list' => 'Essential Cookies: Necessary for the website to function properly (e.g., shopping cart)|Preference Cookies: Remember your preferences and settings|Analytics Cookies: Help us understand how visitors interact with our site|Marketing Cookies: Track your activity for targeted advertising (with your consent)',
        'cookies_note' => 'You can control or disable cookies through your browser settings. However, please note that disabling some cookies may affect website functionality.',
        'third_party' => '5. Third-Party Services',
        'third_party_text' => 'We may use third-party services to help us operate our business and serve you better. These services include:',
        'third_party_list' => 'Payment Processors: bKash, Nagad, Rocket, SSLCommerz, Stripe, PayPal|Analytics: Google Analytics, Facebook Pixel|Hosting & Infrastructure: Web hosting providers|Email Services: Email delivery and marketing services',
        'third_party_note' => 'These third-party services have their own privacy policies and are responsible for their data handling practices.',
        'data_security' => '6. Data Security',
        'data_security_text' => 'We take data security seriously and implement appropriate technical and organizational measures to protect your personal information from unauthorized access, alteration, disclosure, or destruction.',
        'data_security_list' => 'Encryption: We use SSL/TLS encryption for all data transmission|Access Control: Only authorized personnel have access to personal data|Regular Audits: We regularly review our security practices|Secure Storage: Your data is stored on secure servers with limited access',
        'security_note' => 'Security Note: While we strive to protect your information, no method of transmission over the Internet is 100% secure. We encourage you to use strong passwords and keep them confidential.',
        'user_rights' => '7. Your Rights',
        'user_rights_text' => 'You have the following rights regarding your personal information:',
        'user_rights_list' => 'Access: Request a copy of your personal data we hold|Correction: Request correction of inaccurate data|Deletion: Request deletion of your personal data (subject to legal obligations)|Portability: Request to transfer your data to another service|Objection: Object to our processing of your data for marketing|Withdraw Consent: Withdraw your consent for data processing at any time',
        'user_rights_contact' => 'To exercise any of these rights, please contact us.',
        'children' => '8. Children\'s Privacy',
        'children_text' => 'TechPinik does not knowingly collect personal information from children under the age of 13. If you are a parent or guardian and believe your child has provided us with personal information, please contact us immediately.',
        'policy_changes' => '9. Policy Changes',
        'policy_changes_text' => 'We may update this Privacy Policy from time to time to reflect changes in our practices or legal requirements. We will notify you of any significant changes by posting the updated policy on this page with a new "Last Updated" date.',
        'policy_changes_text2' => 'We encourage you to review this policy periodically to stay informed about how we protect your privacy.',
        'contact' => '10. Contact Us',
        'contact_text' => 'If you have any questions, concerns, or requests regarding this Privacy Policy or our data practices, please contact us:',
        'email' => 'Email',
        'phone' => 'Phone',
        'address' => 'Address',
        'still_questions' => 'Still have questions? We\'re here to help!',
        'contact_us' => 'Contact Us',
        'call_us' => 'Call +880 1815 115533',
        'toc_intro' => 'Introduction',
        'toc_info_collect' => 'Information We Collect',
        'toc_info_use' => 'How We Use Your Information',
        'toc_cookies' => 'Cookies & Tracking',
        'toc_third_party' => 'Third-Party Services',
        'toc_data_security' => 'Data Security',
        'toc_user_rights' => 'Your Rights',
        'toc_children' => 'Children\'s Privacy',
        'toc_policy_changes' => 'Policy Changes',
        'toc_contact' => 'Contact Us',
        'or' => 'or'
    ],
    'bn' => [
        'page_title' => 'গোপনীয়তা নীতি',
        'page_subtitle' => 'আপনার গোপনীয়তা আমাদের কাছে গুরুত্বপূর্ণ। আমরা কীভাবে আপনার তথ্য সংগ্রহ, ব্যবহার এবং সুরক্ষা করি তা জানুন।',
        'last_updated' => 'সর্বশেষ আপডেট',
        'table_title' => 'সূচিপত্র',
        'intro' => '১. ভূমিকা',
        'intro_text' => 'টেকপিনিকের গোপনীয়তা নীতিতে স্বাগতম। এই নীতিটি ব্যাখ্যা করে যে আপনি যখন আমাদের ওয়েবসাইট পরিদর্শন করেন, আমাদের পরিষেবাগুলি ব্যবহার করেন বা আমাদের সাথে যোগাযোগ করেন তখন আমরা কীভাবে আপনার ব্যক্তিগত তথ্য সংগ্রহ, ব্যবহার, প্রকাশ এবং সুরক্ষিত করি।',
        'intro_text2' => 'টেকপিনিকের ওয়েবসাইট এবং পরিষেবাগুলি ব্যবহার করে, আপনি এই নীতি অনুসারে তথ্য সংগ্রহ এবং ব্যবহার করতে সম্মত হন। আমরা আপনার গোপনীয়তা রক্ষা করতে এবং আপনার ব্যক্তিগত তথ্য নিরাপদ ও দায়িত্বশীলভাবে পরিচালনা করতে প্রতিশ্রুতিবদ্ধ।',
        'key_principle' => 'মূল নীতি: আমরা শুধুমাত্র সেই তথ্য সংগ্রহ করি যা আমাদের আপনাকে আরও ভালোভাবে সেবা দিতে সাহায্য করে। আমরা আপনার ব্যক্তিগত তথ্য তৃতীয় পক্ষের কাছে কখনই বিক্রি করি না।',
        'info_collect' => '২. আমরা কী তথ্য সংগ্রহ করি',
        'info_collect_text' => 'আমরা নিম্নলিখিত ধরনের তথ্য সংগ্রহ করতে পারি:',
        'personal_info' => 'ব্যক্তিগত তথ্য',
        'personal_info_list' => 'যোগাযোগের বিবরণ: নাম, ইমেইল ঠিকানা, ফোন নম্বর, শিপিং ঠিকানা|অ্যাকাউন্ট তথ্য: ব্যবহারকারীর নাম, পাসওয়ার্ড (এনক্রিপ্ট করা), অর্ডার ইতিহাস|পেমেন্ট তথ্য: পেমেন্ট পদ্ধতির বিবরণ (তৃতীয় পক্ষের গেটওয়ের মাধ্যমে নিরাপদে প্রক্রিয়াকৃত)|যোগাযোগ: কন্টাক্ট ফর্ম, ইমেইল বা চ্যাটের মাধ্যমে আপনি আমাদের পাঠানো বার্তা',
        'non_personal' => 'অ-ব্যক্তিগত তথ্য',
        'non_personal_list' => 'ডিভাইস তথ্য: আইপি ঠিকানা, ব্রাউজারের ধরন, অপারেটিং সিস্টেম|ব্যবহারের তথ্য: পরিদর্শন করা পৃষ্ঠা, সময় ব্যয়, ক্লিক, অনুসন্ধান প্রশ্ন|কুকিজ: আপনার ডিভাইসে সংরক্ষিত ছোট ডেটা ফাইল যা আপনার অভিজ্ঞতা বাড়ায়',
        'info_use' => '৩. আমরা কীভাবে আপনার তথ্য ব্যবহার করি',
        'info_use_text' => 'আমরা নিম্নলিখিত উদ্দেশ্যে আপনার তথ্য ব্যবহার করি:',
        'info_use_list' => 'অর্ডার প্রক্রিয়াকরণ: আপনার অর্ডার প্রক্রিয়া এবং পূরণ করতে, ডেলিভারি এবং গ্রাহক সহায়তা সহ|অ্যাকাউন্ট ব্যবস্থাপনা: আপনার অ্যাকাউন্ট তৈরি এবং পরিচালনা করতে, গ্রাহক সেবা প্রদান করতে|মার্কেটিং: প্রচারমূলক উপকরণ পাঠাতে (শুধুমাত্র আপনার সম্মতিতে)|উন্নয়ন: ব্যবহারের ধরণ বিশ্লেষণ করতে এবং আমাদের ওয়েবসাইট ও পরিষেবাগুলি উন্নত করতে|নিরাপত্তা: জালিয়াতি সনাক্ত এবং প্রতিরোধ করতে, আমাদের সিস্টেম রক্ষা করতে|আইনি সম্মতি: প্রযোজ্য আইন ও বিধি মেনে চলতে',
        'cookies' => '৪. কুকিজ ও ট্র্যাকিং',
        'cookies_text' => 'আমরা আপনার ব্রাউজিং অভিজ্ঞতা বাড়ানোর জন্য কুকিজ এবং অনুরূপ ট্র্যাকিং প্রযুক্তি ব্যবহার করি। কুকিজ হল আপনার ডিভাইসে সংরক্ষিত ছোট টেক্সট ফাইল যা আমাদের আপনার পছন্দগুলি মনে রাখতে এবং আপনি কীভাবে আমাদের ওয়েবসাইট ব্যবহার করেন তা বুঝতে সাহায্য করে।',
        'cookies_types' => 'আমরা যে ধরনের কুকিজ ব্যবহার করি',
        'cookies_list' => 'অপরিহার্য কুকিজ: ওয়েবসাইটটি সঠিকভাবে কাজ করার জন্য প্রয়োজনীয় (যেমন, শপিং কার্ট)|পছন্দের কুকিজ: আপনার পছন্দ এবং সেটিংস মনে রাখে|অ্যানালিটিক্স কুকিজ: দর্শকরা কীভাবে আমাদের সাইটের সাথে যোগাযোগ করে তা বুঝতে সাহায্য করে|মার্কেটিং কুকিজ: আপনার সম্মতিতে লক্ষ্যযুক্ত বিজ্ঞাপনের জন্য আপনার কার্যকলাপ ট্র্যাক করে',
        'cookies_note' => 'আপনি আপনার ব্রাউজার সেটিংসের মাধ্যমে কুকিজ নিয়ন্ত্রণ বা নিষ্ক্রিয় করতে পারেন। তবে, মনে রাখবেন যে কিছু কুকিজ নিষ্ক্রিয় করলে ওয়েবসাইটের কার্যকারিতা প্রভাবিত হতে পারে।',
        'third_party' => '৫. তৃতীয় পক্ষের পরিষেবা',
        'third_party_text' => 'আমরা আমাদের ব্যবসা পরিচালনা করতে এবং আপনাকে আরও ভালোভাবে সেবা দিতে তৃতীয় পক্ষের পরিষেবা ব্যবহার করতে পারি। এই পরিষেবাগুলির মধ্যে রয়েছে:',
        'third_party_list' => 'পেমেন্ট প্রসেসর: বিকাশ, নগদ, রকেট, এসএসএলকমার্জ, স্ট্রাইপ, পেপ্যাল|অ্যানালিটিক্স: গুগল অ্যানালিটিক্স, ফেসবুক পিক্সেল|হোস্টিং ও ইনফ্রাস্ট্রাকচার: ওয়েব হোস্টিং প্রদানকারী|ইমেইল পরিষেবা: ইমেইল ডেলিভারি এবং মার্কেটিং পরিষেবা',
        'third_party_note' => 'এই তৃতীয় পক্ষের পরিষেবাগুলির নিজস্ব গোপনীয়তা নীতি রয়েছে এবং তাদের ডেটা পরিচালনার অনুশীলনের জন্য দায়ী।',
        'data_security' => '৬. ডেটা নিরাপত্তা',
        'data_security_text' => 'আমরা ডেটা নিরাপত্তাকে গুরুত্ব সহকারে নিই এবং আপনার ব্যক্তিগত তথ্যকে অননুমোদিত অ্যাক্সেস, পরিবর্তন, প্রকাশ বা ধ্বংস থেকে রক্ষা করতে উপযুক্ত প্রযুক্তিগত এবং সাংগঠনিক ব্যবস্থা প্রয়োগ করি।',
        'data_security_list' => 'এনক্রিপশন: আমরা সমস্ত ডেটা ট্রান্সমিশনের জন্য এসএসএল/টিএলএস এনক্রিপশন ব্যবহার করি|অ্যাক্সেস নিয়ন্ত্রণ: শুধুমাত্র অনুমোদিত কর্মীদের ব্যক্তিগত ডেটা অ্যাক্সেস আছে|নিয়মিত অডিট: আমরা নিয়মিত আমাদের নিরাপত্তা অনুশীলন পর্যালোচনা করি|নিরাপদ স্টোরেজ: আপনার ডেটা সীমিত অ্যাক্সেস সহ নিরাপদ সার্ভারে সংরক্ষণ করা হয়',
        'security_note' => 'নিরাপত্তা নোট: যদিও আমরা আপনার তথ্য রক্ষা করার চেষ্টা করি, ইন্টারনেটে ট্রান্সমিশনের কোনো পদ্ধতি ১০০% নিরাপদ নয়। আমরা আপনাকে শক্তিশালী পাসওয়ার্ড ব্যবহার করতে এবং তা গোপন রাখতে উৎসাহিত করি।',
        'user_rights' => '৭. আপনার অধিকার',
        'user_rights_text' => 'আপনার ব্যক্তিগত তথ্য সম্পর্কে আপনার নিম্নলিখিত অধিকার রয়েছে:',
        'user_rights_list' => 'অ্যাক্সেস: আমরা যে আপনার ব্যক্তিগত ডেটা রাখি তার একটি কপি অনুরোধ করুন|সংশোধন: ভুল ডেটা সংশোধনের অনুরোধ করুন|মুছে ফেলা: আপনার ব্যক্তিগত ডেটা মুছে ফেলার অনুরোধ করুন (আইনি বাধ্যবাধকতা সাপেক্ষে)|পোর্টেবিলিটি: আপনার ডেটা অন্য পরিষেবাতে স্থানান্তর করতে অনুরোধ করুন|আপত্তি: মার্কেটিংয়ের জন্য আপনার ডেটা প্রক্রিয়াকরণে আপত্তি করুন|সম্মতি প্রত্যাহার: যেকোনো সময় ডেটা প্রক্রিয়াকরণের জন্য আপনার সম্মতি প্রত্যাহার করুন',
        'user_rights_contact' => 'এই অধিকারগুলির যেকোনোটি প্রয়োগ করতে, দয়া করে আমাদের সাথে যোগাযোগ করুন।',
        'children' => '৮. শিশুদের গোপনীয়তা',
        'children_text' => 'টেকপিনিক জেনেশুনে ১৩ বছরের কম বয়সী শিশুদের কাছ থেকে ব্যক্তিগত তথ্য সংগ্রহ করে না। আপনি যদি অভিভাবক হন এবং বিশ্বাস করেন যে আপনার সন্তান আমাদের কাছে ব্যক্তিগত তথ্য দিয়েছে, তাহলে দয়া করে অবিলম্বে আমাদের সাথে যোগাযোগ করুন।',
        'policy_changes' => '৯. নীতি পরিবর্তন',
        'policy_changes_text' => 'আমরা আমাদের অনুশীলন বা আইনি প্রয়োজনীয়তার পরিবর্তন প্রতিফলিত করতে সময়ে সময়ে এই গোপনীয়তা নীতি আপডেট করতে পারি। আমরা একটি নতুন "সর্বশেষ আপডেট" তারিখ সহ এই পৃষ্ঠায় আপডেট করা নীতি পোস্ট করে যেকোনো গুরুত্বপূর্ণ পরিবর্তনের বিষয়ে আপনাকে জানাব।',
        'policy_changes_text2' => 'আমরা কীভাবে আপনার গোপনীয়তা রক্ষা করি সে সম্পর্কে অবগত থাকতে আমরা আপনাকে এই নীতিটি পর্যায়ক্রমে পর্যালোচনা করতে উৎসাহিত করি।',
        'contact' => '১০. যোগাযোগ',
        'contact_text' => 'এই গোপনীয়তা নীতি বা আমাদের ডেটা অনুশীলন সম্পর্কে আপনার কোনো প্রশ্ন, উদ্বেগ বা অনুরোধ থাকলে, দয়া করে আমাদের সাথে যোগাযোগ করুন:',
        'email' => 'ইমেইল',
        'phone' => 'ফোন',
        'address' => 'ঠিকানা',
        'still_questions' => 'আরও প্রশ্ন আছে? আমরা সাহায্য করতে প্রস্তুত!',
        'contact_us' => 'যোগাযোগ করুন',
        'call_us' => 'কল করুন +৮৮০ ১৮১৫ ১১৫৫৩৩',
        'toc_intro' => 'ভূমিকা',
        'toc_info_collect' => 'আমরা কী তথ্য সংগ্রহ করি',
        'toc_info_use' => 'আমরা কীভাবে আপনার তথ্য ব্যবহার করি',
        'toc_cookies' => 'কুকিজ ও ট্র্যাকিং',
        'toc_third_party' => 'তৃতীয় পক্ষের পরিষেবা',
        'toc_data_security' => 'ডেটা নিরাপত্তা',
        'toc_user_rights' => 'আপনার অধিকার',
        'toc_children' => 'শিশুদের গোপনীয়তা',
        'toc_policy_changes' => 'নীতি পরিবর্তন',
        'toc_contact' => 'যোগাযোগ',
        'or' => 'বা'
    ]
];

$t = $translations[$lang];

// Split list items
$personal_info_list = explode('|', $t['personal_info_list']);
$non_personal_list = explode('|', $t['non_personal_list']);
$info_use_list = explode('|', $t['info_use_list']);
$cookies_list = explode('|', $t['cookies_list']);
$third_party_list = explode('|', $t['third_party_list']);
$data_security_list = explode('|', $t['data_security_list']);
$user_rights_list = explode('|', $t['user_rights_list']);
?>

<style>
/* ============================================================ */
/* ===== PRIVACY POLICY PAGE STYLES ===== */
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

/* ===== ANIMATED BACKGROUND ===== */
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

/* ===== CONTAINER ===== */
.container-main {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
    width: 100%;
}

/* ===== LEGAL PAGE ===== */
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
            <h1><i class="fas fa-shield-alt"></i> <?php echo $t['page_title']; ?></h1>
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
                    <li><a href="#info-collect"><?php echo $t['toc_info_collect']; ?></a></li>
                    <li><a href="#info-use"><?php echo $t['toc_info_use']; ?></a></li>
                    <li><a href="#cookies"><?php echo $t['toc_cookies']; ?></a></li>
                    <li><a href="#third-party"><?php echo $t['toc_third_party']; ?></a></li>
                    <li><a href="#data-security"><?php echo $t['toc_data_security']; ?></a></li>
                    <li><a href="#user-rights"><?php echo $t['toc_user_rights']; ?></a></li>
                    <li><a href="#children"><?php echo $t['toc_children']; ?></a></li>
                    <li><a href="#policy-changes"><?php echo $t['toc_policy_changes']; ?></a></li>
                    <li><a href="#contact"><?php echo $t['toc_contact']; ?></a></li>
                </ul>
            </div>
            
            <!-- ===== 1. INTRODUCTION ===== -->
            <h2 id="intro"><?php echo $t['intro']; ?></h2>
            <p><?php echo $t['intro_text']; ?></p>
            <p><?php echo $t['intro_text2']; ?></p>
            
            <div class="highlight-box">
                <p><i class="fas fa-info-circle"></i> <strong><?php echo $t['key_principle']; ?></strong></p>
            </div>
            
            <!-- ===== 2. INFORMATION WE COLLECT ===== -->
            <h2 id="info-collect"><?php echo $t['info_collect']; ?></h2>
            <p><?php echo $t['info_collect_text']; ?></p>
            
            <h3><?php echo $t['personal_info']; ?></h3>
            <ul>
                <?php foreach($personal_info_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <h3><?php echo $t['non_personal']; ?></h3>
            <ul>
                <?php foreach($non_personal_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 3. HOW WE USE YOUR INFORMATION ===== -->
            <h2 id="info-use"><?php echo $t['info_use']; ?></h2>
            <p><?php echo $t['info_use_text']; ?></p>
            <ul>
                <?php foreach($info_use_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <!-- ===== 4. COOKIES ===== -->
            <h2 id="cookies"><?php echo $t['cookies']; ?></h2>
            <p><?php echo $t['cookies_text']; ?></p>
            
            <h3><?php echo $t['cookies_types']; ?></h3>
            <ul>
                <?php foreach($cookies_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <p><?php echo $t['cookies_note']; ?></p>
            
            <!-- ===== 5. THIRD-PARTY SERVICES ===== -->
            <h2 id="third-party"><?php echo $t['third_party']; ?></h2>
            <p><?php echo $t['third_party_text']; ?></p>
            <ul>
                <?php foreach($third_party_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            <p><?php echo $t['third_party_note']; ?></p>
            
            <!-- ===== 6. DATA SECURITY ===== -->
            <h2 id="data-security"><?php echo $t['data_security']; ?></h2>
            <p><?php echo $t['data_security_text']; ?></p>
            <ul>
                <?php foreach($data_security_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            
            <div class="highlight-box">
                <p><i class="fas fa-lock"></i> <strong><?php echo $t['security_note']; ?></strong></p>
            </div>
            
            <!-- ===== 7. YOUR RIGHTS ===== -->
            <h2 id="user-rights"><?php echo $t['user_rights']; ?></h2>
            <p><?php echo $t['user_rights_text']; ?></p>
            <ul>
                <?php foreach($user_rights_list as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
            <p><?php echo $t['user_rights_contact']; ?> <a href="<?php echo $base_url; ?>/contact"><?php echo $t['contact_us']; ?></a></p>
            
            <!-- ===== 8. CHILDREN'S PRIVACY ===== -->
            <h2 id="children"><?php echo $t['children']; ?></h2>
            <p><?php echo $t['children_text']; ?> <a href="<?php echo $base_url; ?>/contact"><?php echo $t['contact_us']; ?></a></p>
            
            <!-- ===== 9. POLICY CHANGES ===== -->
            <h2 id="policy-changes"><?php echo $t['policy_changes']; ?></h2>
            <p><?php echo $t['policy_changes_text']; ?></p>
            <p><?php echo $t['policy_changes_text2']; ?></p>
            
            <!-- ===== 10. CONTACT US ===== -->
            <h2 id="contact"><?php echo $t['contact']; ?></h2>
            <p><?php echo $t['contact_text']; ?></p>
            <ul>
                <li><strong><?php echo $t['email']; ?>:</strong> <a href="mailto:info@techpinik.com">info@techpinik.com</a></li>
                <li><strong><?php echo $t['phone']; ?>:</strong> <a href="tel:+8801815115533">+880 1815 115533</a></li>
                <li><strong><?php echo $t['address']; ?>:</strong> 1034, East Shevrapara, Kafrul, Mirpur, Dhaka-1216, Bangladesh</li>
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