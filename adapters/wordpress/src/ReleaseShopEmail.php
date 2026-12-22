<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

/** Para la tienda: qué ha salido y qué pedidos toca entregar. */
final class ReleaseShopEmail extends ReleaseEmail
{
    /** @var list<array<string, mixed>> */
    private array $out = [];

    /** @var list<array<string, mixed>> */
    private array $late = [];

    private bool $writes = false;

    public function __construct()
    {
        $this->id = 'tempora_release_shop';
        $this->title = __('Tempora: pre-orders to deliver', 'tempora-sole');
        $this->description = __('For you. At 8 am on the release day: which products are out and how many orders you have to deliver.', 'tempora-sole');
        $this->email_group = 'orders';
        $this->placeholders = ['{orders}' => '0'];
        parent::__construct();
        $this->recipient = $this->get_option('recipient', get_option('admin_email')) ?: get_option('admin_email');
    }

    public function get_default_subject(): string
    {
        return __('[{site_title}] Pre-orders to deliver: {orders}', 'tempora-sole');
    }

    public function get_default_heading(): string
    {
        return __('Release day', 'tempora-sole');
    }

    public function init_form_fields(): void
    {
        parent::init_form_fields();
        $this->form_fields = array_slice($this->form_fields, 0, 1, true) + ['recipient' => [
            'title' => __('Who receives it', 'tempora-sole'),
            'type' => 'text',
            'description' => __('One or more addresses, separated by commas. Empty: the administrator of the site.', 'tempora-sole'),
            'placeholder' => (string) get_option('admin_email'),
            'default' => '',
        ]] + $this->form_fields;
    }

    /**
     * @param list<array<string, mixed>> $out líneas que ya se pueden entregar
     * @param list<array<string, mixed>> $late líneas prometidas para hoy cuya preventa se ha alargado
     */
    public function send_summary(array $out, array $late, bool $writes): void
    {
        [$this->out, $this->late, $this->writes] = [$out, $late, $writes];
        $this->placeholders['{orders}'] = (string) count(array_unique(array_column($out, 'order')));
        $this->deliver();
    }

    protected function body(bool $plain): string
    {
        $parts = [];
        $units = [];
        foreach ($this->out as $row) {
            $units[$row['name']] = ($units[$row['name']] ?? 0) + $row['qty'];
        }
        if ($units !== []) {
            $orders = count(array_unique(array_column($this->out, 'order')));
            /* translators: %d: number of orders */
            $parts[] = [sprintf(_n('These products are out. You have %d order to deliver:', 'These products are out. You have %d orders to deliver:', $orders, 'tempora-sole'), $orders)];
            $parts[] = array_map(static fn (string $name, int $count): string => $name . ' × ' . $count, array_map('strval', array_keys($units)), $units);
        }
        foreach (array_unique(array_column($this->late, 'new')) as $new) {
            $orders = array_unique(array_column(array_filter($this->late, static fn (array $row): bool => $row['new'] === $new), 'order'));
            /* translators: 1: number of orders, 2: new release date */
            $parts[] = [sprintf(_n('You have extended a pre-order, but %1$d customer expects it today. It is now due on %2$s: write to them.', 'You have extended a pre-order, but %1$d customers expect it today. It is now due on %2$s: write to them.', count($orders), 'tempora-sole'), count($orders), tempora_release_text(new \DateTimeImmutable($new, tempora_release_zone())))];
            /* translators: %s: order numbers */
            $parts[] = [sprintf(__('Orders: %s', 'tempora-sole'), '#' . implode(', #', $orders))];
        }
        if ($units !== []) {
            $parts[] = [$this->writes
                ? __('Tempora is writing to these customers to tell them that it is out.', 'tempora-sole')
                : __('Tempora is not writing to these customers. If you want it to, switch on “Tempora: your pre-order is out” in WooCommerce > Settings > Emails.', 'tempora-sole')];
        }

        if ($plain) {
            return implode("\n\n", array_map(static fn (array $lines): string => implode("\n", $lines), $parts)) . ($units !== [] ? "\n\n" . tempora_due_url() : '');
        }

        return implode('', array_map(static fn (array $lines): string => '<p>' . implode('<br />', array_map('esc_html', $lines)) . '</p>', $parts))
            . ($units !== [] ? '<p><a href="' . esc_url(tempora_due_url()) . '">' . esc_html__('See the orders', 'tempora-sole') . '</a></p>' : '');
    }
}
