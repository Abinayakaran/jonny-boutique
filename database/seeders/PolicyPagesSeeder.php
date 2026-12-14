<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * Store policy pages from "Style_Journey_Website_Policies.docx".
 * Safe to re-run: each page is matched on its slug and updated in place.
 *
 *   php artisan db:seed --class=PolicyPagesSeeder
 *
 * Details the document left blank (legal business name, registered address, GSTIN,
 * grievance officer, courier, processing time, return charges) are left out until known.
 */
class PolicyPagesSeeder extends Seeder
{
    private const EMAIL = 'janakiramanchand2000@gmail.com';
    private const PHONE = '+91 95972 20346';
    private const TEL = '+919597220346';

    public function run(): void
    {
        $email = '<a href="mailto:'.self::EMAIL.'">'.self::EMAIL.'</a>';
        $phone = '<a href="tel:'.self::TEL.'">'.self::PHONE.'</a>';
        $whatsapp = '<a href="https://wa.me/'.ltrim(self::TEL, '+').'">WhatsApp</a>';
        $fee = '₹'.number_format((int) config('shop.shipping_fee'));
        $freeOver = '₹'.number_format((int) config('shop.free_shipping_over'));
        $marketplaceNote = '<p><em>This policy applies to orders placed on this website. For purchases made on Amazon, Flipkart or Meesho, that marketplace’s own policies apply.</em></p>';

        $pages = [
            'about-us' => ['About Us', '
<p>At Style Journey, we believe fashion is more than clothing. It reflects confidence, happiness, individuality and self-expression. Every outfit tells a story, and every day begins a new journey.</p>
<p>Our vision is to become a trusted fashion destination for everyone. Our mission is to offer thoughtfully selected clothing that combines quality, comfort, modern design and affordable elegance, supported by a reliable shopping experience.</p>
<p>You can buy our styles right here with secure checkout, or find them on Amazon, Flipkart and Meesho.</p>'],

            'privacy-policy' => ['Privacy Policy', '
<p>Style Journey collects information such as your name, email, phone number, address, order details, device information and website activity to fulfil orders, provide support, prevent fraud and meet legal obligations.</p>
<p>Necessary information may be shared with payment, delivery, hosting and technology partners or authorities where legally required. We do not sell personal information. Payments are processed by Razorpay; we do not directly store full card numbers, CVVs or UPI PINs.</p>
<p>We use reasonable security safeguards and retain data only as needed or legally required. Customers may request access, correction, erasure, consent withdrawal, nomination and grievance resolution, as applicable under Indian data protection law. Marketing consent may be withdrawn at any time. Purchases are intended for adults; applicable parental consent rules are followed for children’s data.</p>
<p>Privacy requests: '.$email.' | Phone / WhatsApp: '.$phone.'. This policy may be updated when our practices or legal requirements change.</p>'],

            'cookie-policy' => ['Cookie Policy', '
<p>We may use essential, functional, analytics and marketing cookies to operate and improve our website. Non-essential cookies are subject to applicable consent requirements. Customers may manage preferences through website or browser settings.</p>
<p>At present this website sets only its own essential cookies, which keep your session, shopping bag and checkout secure. We do not use third-party analytics or advertising cookies, and your wishlist is stored only in your own browser.</p>'],

            'terms-of-use' => ['Terms & Conditions', '
<p>By using this website or placing an order, you agree to the applicable terms. Customers placing orders must be at least 18 years old and provide accurate information. Keep account credentials secure and do not misuse the website, promotions or payment systems.</p>
<p>We aim to describe products accurately. Minor colour variations may occur due to lighting or screen settings. Stain-resistant or water-repellent features apply only where specified; they are not a guarantee of complete stain or water protection. Follow garment care instructions.</p>
<p>Prices are in INR, with applicable taxes, delivery charges and offer conditions disclosed before payment. Orders are subject to payment verification, stock availability and serviceability. If we cannot fulfil an order, we will inform you and issue the applicable refund.</p>
<p>Our original or licensed brand assets and website content may not be commercially reproduced without permission. Website interruptions and unavoidable delays may occur. Any limitation of liability applies only as permitted by law.</p>
<p>Indian law governs these terms. Nothing limits statutory remedies under the Consumer Protection Act, 2019, the Consumer Protection (E-Commerce) Rules or other applicable laws, including the right to approach competent consumer authorities.</p>'.$marketplaceNote],

            'payment-security-policy' => ['Payment & Security Policy', '
<p>All orders are prepaid through Razorpay. Available online methods are shown at checkout. Cash on Delivery (COD) is not available.</p>
<p>Never share your OTP, password or UPI PIN. For failed, duplicate or unauthorized payments, contact support at '.$email.' or '.$phone.' and your payment provider as appropriate. Applicable payment reversal and dispute rights remain unaffected.</p>'],

            'shipping-delivery-policy' => ['Shipping & Delivery Policy', '
<p>We deliver to serviceable PIN codes within India. Estimated delivery is 2–5 calendar days from order confirmation for eligible locations.</p>
<p>Free standard shipping applies to eligible merchandise orders of '.$freeOver.' or above after discounts; orders below this value incur a delivery charge of '.$fee.', disclosed at checkout.</p>
<p>Tracking details are shared after dispatch. Delivery estimates may vary due to logistics or location. Please provide an accurate address and contact support at '.$email.' or '.$phone.' for delays, failed delivery or lost shipments. Applicable consumer remedies remain unaffected.</p>'.$marketplaceNote],

            'return-exchange-policy' => ['Return & Exchange Policy', '
<p>Eligible products may be voluntarily returned or exchanged for size within 7 calendar days of delivery. Products must be unused (except reasonable fitting), unwashed, unaltered, undamaged by the customer and returned with original tags and accessories.</p>
<p>Size exchanges depend on stock availability. If the requested size is unavailable, an eligible refund or mutually agreed replacement may be offered. Hygiene-sensitive or customized items may be excluded from voluntary returns only where disclosed before purchase.</p>
<p>To request a return or exchange, contact '.$email.' or '.$phone.' with your order details and reason. Follow the pickup or return instructions. Returned products may be inspected; if a request is declined, we will explain why.</p>
<p>We bear reasonable return shipping costs for defective, damaged, incorrect or misdescribed products attributable to Style Journey. Supporting photos may be requested; an unboxing video is not mandatory for statutory remedies.</p>
<p>The 7-day voluntary return window and exclusions do not limit statutory consumer rights, including remedies for defective, counterfeit, incorrect or misdescribed products and qualifying late deliveries.</p>'.$marketplaceNote],

            'refund-policy' => ['Refund Policy', '
<p>Approved returns, cancellations, duplicate payments and other eligible claims will be refunded within 7–10 calendar days of approval, or sooner if required by law. Requests will be reviewed promptly. Refunds normally go to the original payment method; bank credit times may vary.</p>
<p>Refunds reflect the eligible amount paid, including applicable shipping refunds required by law. Any lawful voluntary return deductions must have been disclosed. Customers will not be forced to accept store credit in place of a legally due refund. Contact '.$email.' for refund status or a reference number.</p>'.$marketplaceNote],

            'cancellation-policy' => ['Cancellation Policy', '
<p>Orders may be cancelled before dispatch without a cancellation fee. After dispatch, the <a href="/page/return-exchange-policy">Return &amp; Exchange Policy</a> applies.</p>
<p>Style Journey may cancel an order for stock, payment, fraud or serviceability issues and will notify the customer. Eligible prepaid amounts will be refunded under the <a href="/page/refund-policy">Refund Policy</a>.</p>
<p>To cancel, contact '.$email.' or '.$phone.' with your order number.</p>'],

            'grievance-redressal' => ['Grievance Redressal Policy', '
<p>For complaints about products, orders, delivery, payments, refunds or privacy, contact our grievance officer with your order details and a description of the issue. Consumer complaints will be acknowledged within 48 hours, with a reference number and recorded complaint copy, and resolved within one month of receipt, subject to any shorter applicable legal deadline.</p>
<p><strong>Grievance officer</strong><br>Email: '.$email.' | Phone: '.$phone.'</p>
<p>Customers may also contact the National Consumer Helpline at <a href="tel:1915">1915</a> or <a href="https://consumerhelpline.gov.in">consumerhelpline.gov.in</a> and approach competent consumer authorities. Statutory rights remain unaffected.</p>'],

            'contact-us' => ['Contact Us', '
<p>We are happy to help with sizes, orders, returns and anything else.</p>
<p><strong>Support email:</strong> '.$email.'<br><strong>Phone / WhatsApp:</strong> '.$phone.' ('.$whatsapp.')</p>
<p>For questions about an order placed on Amazon, Flipkart or Meesho, please contact that marketplace.</p>'],

            'faq' => ['Frequently Asked Questions', '
<h3>Do you offer COD?</h3><p>No. All orders are prepaid.</p>
<h3>When will my order arrive?</h3><p>Estimated delivery is 2–5 calendar days for eligible locations.</p>
<h3>When is shipping free?</h3><p>For eligible orders of '.$freeOver.' or more.</p>
<h3>Can I return or exchange my order?</h3><p>Eligible returns and size exchanges are available within 7 calendar days.</p>
<h3>When will I get my refund?</h3><p>Approved refunds are processed within 7–10 calendar days, subject to applicable law.</p>
<h3>How do I choose my size?</h3><p>Refer to the product-specific size guide before ordering.</p>'],
        ];

        foreach ($pages as $slug => [$title, $body]) {
            $page = Page::firstOrNew(['slug' => $slug]);
            $page->fill([
                'title' => $title,
                'body' => trim($body),
                'is_published' => true,
                'show_in_footer' => true,
            ])->save();
        }

        Cache::forget('footer.pages');
    }
}
