<?php
/**
 * zenX Admin v1.0.36: order coupon title link on the catalog side.
 * Stock links it to popup_coupon_help, whose guard requires the
 * session cc_id to match the coupon; on account-history / order
 * status pages (no cc_id in session) that popup dies with
 * "Illegal Access" and destroys the cart/session. When the session
 * coupon does not match, link to the generic Discount Coupon page
 * instead. During checkout (cc_id matches) the stock popup stays.
 * @license GNU General Public License v2.0
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
class zcObserverZenxAdminCouponLink extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_ORDER_COUPON_LINK']);
    }

    public function update(&$callingClass, $eventID, $p1, &$p2)
    {
        if ($eventID !== 'NOTIFY_ORDER_COUPON_LINK') {
            return;
        }
        $couponId = is_array($p1) ? (int)($p1['coupon_id'] ?? 0) : 0;
        if ($couponId > 0 && (int)($_SESSION['cc_id'] ?? 0) === $couponId) {
            return; // checkout session: stock popup guard passes
        }
        if (defined('FILENAME_DISCOUNT_COUPON')) {
            $p2 = '<a href="' . zen_href_link(FILENAME_DISCOUNT_COUPON) . '">';
        }
    }
}
