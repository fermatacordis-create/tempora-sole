<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

/** Para quien reservó: ya ha salido. Viene apagado. */
final class ReleaseCustomerEmail extends ReleaseEmail
{
    public function __construct()
    {
        $this->id = 'tempora_release_customer';
        $this->customer_email = true;
        $this->title = __('Tempora: your pre-order is out', 'tempora-sole');
        $this->description = __('For customers who pre-ordered. At 8 am on the release day, with their order and, if it is a file, the download link. Off until you switch it on.', 'tempora-sole');
        $this->email_group = 'order-updates';
        $this->placeholders = ['{product}' => __('Product', 'tempora-sole'), '{order_number}' => ''];
        parent::__construct();
    }

    public function get_default_subject(): string
    {
        return __('{product} is out', 'tempora-sole');
    }

    public function get_default_heading(): string
    {
        return __('{product} is out', 'tempora-sole');
    }

    public function get_default_additional_content(): string
    {
        return __('Thank you for ordering it before anyone else.', 'tempora-sole');
    }

    public function init_form_fields(): void
    {
        parent::init_form_fields();
        $this->form_fields['enabled']['default'] = 'no';
    }

    /** @param list<string> $products */
    public function send_order(\WC_Order $order, array $products): void
    {
        $this->object = $order;
        $this->recipient = $order->get_billing_email();
        $this->placeholders['{product}'] = implode(', ', array_unique($products));
        $this->placeholders['{order_number}'] = $order->get_order_number();
        $this->deliver();
    }

    protected function body(bool $plain): string
    {
        $order = $this->object;
        if (!$order instanceof \WC_Order) {
            return '';
        }
        $lines = [
            /* translators: %s: first name of the customer */
            $order->get_billing_first_name() !== '' ? sprintf(__('Hi, %s:', 'tempora-sole'), $order->get_billing_first_name()) : '',
            /* translators: 1: product name, 2: order number */
            sprintf(__('What you pre-ordered in your order %2$s is out: %1$s.', 'tempora-sole'), $this->placeholders['{product}'], '#' . $order->get_order_number()),
            $order->is_download_permitted() && $order->get_downloadable_items() !== [] ? __('You can download it now:', 'tempora-sole') : '',
        ];
        ob_start();
        do_action('woocommerce_email_order_details', $order, false, $plain, $this); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WooCommerce hook.
        $details = (string) ob_get_clean();

        return $plain
            ? implode("\n\n", array_filter($lines)) . "\n\n" . $details
            : implode('', array_map(static fn (string $line): string => '<p>' . esc_html($line) . '</p>', array_filter($lines))) . $details;
    }
}
