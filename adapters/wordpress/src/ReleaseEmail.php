<?php

declare(strict_types=1);

namespace Tempora\Adapters\WordPress;

/** Lo común de los correos del día de salida. El asunto, el título y el texto final se cambian en WooCommerce. */
abstract class ReleaseEmail extends \WC_Email
{
    /** Cuerpo del correo, con el HTML ya escapado o en texto. */
    abstract protected function body(bool $plain): string;

    public function get_content_html(): string
    {
        ob_start();
        do_action('woocommerce_email_header', $this->get_heading(), $this); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WooCommerce hook.
        echo $this->body(false); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
        echo wp_kses_post(wpautop(wptexturize((string) $this->get_additional_content())));
        do_action('woocommerce_email_footer', $this); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WooCommerce hook.

        return (string) ob_get_clean();
    }

    public function get_content_plain(): string
    {
        return implode("\n\n", array_filter([
            wp_strip_all_tags((string) $this->get_heading()),
            $this->body(true),
            wp_strip_all_tags(wptexturize((string) $this->get_additional_content())),
        ]));
    }

    protected function deliver(): void
    {
        $this->setup_locale();
        if ($this->is_enabled() && $this->get_recipient()) {
            $this->send($this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments());
        }
        $this->restore_locale();
    }
}
