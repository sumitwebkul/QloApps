<?php
/**
* NOTICE OF LICENSE
*
* This source file is subject to the Academic Free License (AFL 3.0)
* that is bundled with this package in the file LICENSE.md
* It is also available through the world-wide-web at this URL:
* https://opensource.org/licenses/afl-3.0.php
* If you did not receive a copy of the license and are unable to
* obtain it through the world-wide-web, please send an email
* to support@qloapps.com so we can send you a copy immediately.
*
* DISCLAIMER
*
* Do not edit or add to this file if you wish to upgrade this module to a newer
* versions in the future. If you wish to customize this module for your needs
* please refer to https://store.webkul.com/customisation-guidelines for more information.
*
* @author Webkul IN
* @copyright Since 2010 Webkul
* @license https://opensource.org/licenses/afl-3.0.php Academic Free License 3.0
*/

class QloPaypalCommerceWebhookModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();

        $headers = getallheaders();
        $headers = array_change_key_case($headers, CASE_UPPER);

        $json = Tools::file_get_contents('php://input');

        $payload = array();

        if ($headers) {
            $payload['transmission_id'] = isset($headers['PAYPAL-TRANSMISSION-ID']) ? $headers['PAYPAL-TRANSMISSION-ID'] : null;
            $payload['cert_url'] = isset($headers['PAYPAL-CERT-URL']) ? $headers['PAYPAL-CERT-URL'] : null;
            $payload['transmission_time'] = isset($headers['PAYPAL-TRANSMISSION-TIME']) ? $headers['PAYPAL-TRANSMISSION-TIME'] : null;
            $payload['auth_algo'] = isset($headers['PAYPAL-AUTH-ALGO']) ? $headers['PAYPAL-AUTH-ALGO'] : null;
            $payload['transmission_sig'] = isset($headers['PAYPAL-TRANSMISSION-SIG']) ? $headers['PAYPAL-TRANSMISSION-SIG'] : null;
            $payload['webhook_id'] = Configuration::get('WK_PAYPAL_COMMERCE_SANDBOX_WEBHOOK_ID');
        }

        if ($json) {
            $payload['webhook_event'] = json_decode($json, true);
        }

        if ($payload) {
            WkPaypalCommerceHelper::logMsg('webhook', 'Webhook initiated...', true);
            WkPaypalCommerceHelper::logMsg('webhook', 'Environment: '. Configuration::get('WK_PAYPAL_COMMERCE_PAYMENT_MODE'));
            // the request is not verified yet: log only its event type and transmission id, never the body
            $eventType = (isset($payload['webhook_event']['event_type']) && is_string($payload['webhook_event']['event_type'])) ? $payload['webhook_event']['event_type'] : '';
            WkPaypalCommerceHelper::logMsg('webhook', 'Event: '.Tools::substr($eventType, 0, 64).', transmission id: '.Tools::substr((string) $payload['transmission_id'], 0, 64));
            WkPaypalCommerceHelper::logMsg('webhook', 'Validating webhook signature...');

            $validateSig = WkPaypalCommerceHelper::validateWebhookSig($payload);
            $isVerified = isset($validateSig['verification_status']) && $validateSig['verification_status'] == 'SUCCESS';

            WkPaypalCommerceHelper::logMsg('webhook', 'Signature verification: '.($isVerified ? 'SUCCESS' : 'FAILED'));

            if ($isVerified) {
                WkPaypalCommerceHelper::logMsg('webhook', 'Webhook payload data: ');
                WkPaypalCommerceHelper::logMsg('webhook', json_encode($payload));
                $eventData = json_decode($json, true);
                $objWebhook = new WkPaypalCommerceWebhook();
                switch ($eventData['event_type']) {
                    case 'CHECKOUT.ORDER.APPROVED':
                        $objWebhook->orderCompleted($eventData);
                        break;
                    case 'CHECKOUT.ORDER.COMPLETED':
                        $objWebhook->orderCompleted($eventData);
                        break;

                    case 'PAYMENT.CAPTURE.COMPLETED':
                        $objWebhook->captureCompleted($eventData);
                        break;

                    case 'PAYMENT.CAPTURE.DENIED':
                        $objWebhook->captureDenied($eventData);
                        break;

                    case 'PAYMENT.CAPTURE.PENDING':
                        $objWebhook->capturePending($eventData);
                        break;

                    case 'PAYMENT.CAPTURE.REFUNDED':
                        $objWebhook->captureRefunded($eventData);
                        break;

                    case 'PAYMENT.CAPTURE.REVERSED':
                        $objWebhook->captureRefunded($eventData);
                        break;
                    default:
                        # code...
                        break;
                }
            }
        }

        header("HTTP/1.1 200 OK");
        die;
    }
}
