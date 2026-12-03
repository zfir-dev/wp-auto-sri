<?php

use PHPUnit\Framework\TestCase;

class AutoSriAdminTest extends TestCase {

    protected function setUp(): void {
        $GLOBALS['__mock_options']   = [];
        $GLOBALS['__mock_user_meta'] = [];
        $GLOBALS['__mock_screen']    = 'plugins';
        $GLOBALS['__mock_caps']      = null;
        $GLOBALS['__mock_redirect']  = null;
        foreach (['auto_sri_show_pro_link', 'auto_sri_pro_url'] as $hook) {
            remove_all_filters($hook);
        }
    }

    private function render($callback) {
        ob_start();
        call_user_func($callback);
        return ob_get_clean();
    }

    public function test_settings_page_has_no_exclusions_textarea() {
        $html = $this->render(['AutoSRI', 'settings_page_html']);

        $this->assertStringNotContainsString('<textarea', $html);
        $this->assertStringNotContainsString('auto_sri_exclusions', $html);
        $this->assertStringNotContainsString('<form', $html);
    }

    public function test_info_page_explains_fixed_defaults() {
        $html = $this->render(['AutoSRI', 'settings_page_html']);

        $this->assertStringContainsString('It has no settings', $html);
        $this->assertStringContainsString('SHA-384', $html);
        $this->assertStringContainsString('Google reCAPTCHA', $html);
    }


    public function test_settings_page_has_no_donation_block() {
        $html = $this->render(['AutoSRI', 'settings_page_html']);

        $this->assertStringNotContainsString('paypal.com', $html);
        $this->assertStringNotContainsString('K3VU2WF5GXRSS', $html);
        $this->assertStringNotContainsString('Help keep Auto SRI free', $html);
        $this->assertStringNotContainsString('$5', $html);
        $this->assertStringNotContainsString('contribution', $html);
    }

    public function test_settings_page_advertises_pro() {
        $html = $this->render(['AutoSRI', 'settings_page_html']);

        $this->assertStringContainsString('Auto SRI Pro', $html);
        foreach (['All the settings', 'Switches', 'Custom URLs', 'Scheduled re-checks and email alerts', 'Asset manager', 'Hash algorithm choice', 'WP-CLI commands'] as $feature) {
            $this->assertStringContainsString($feature, $html);
        }
        $this->assertStringContainsString('href="https://zfir.lemonsqueezy.com/checkout/buy/31a49b4a-5e48-447a-b78f-1b4b30069a76"', $html);
        $this->assertStringContainsString('Get Auto SRI Pro', $html);
        $this->assertStringContainsString('not available in the free plugin', $html, 'teaser is labelled as marketing');
        $this->assertStringContainsString('action=auto_sri_dismiss_pro_link', $html);
    }

    public function test_pro_url_is_filterable() {
        add_filter('auto_sri_pro_url', function () { return 'https://example.test/buy'; });
        $this->assertStringContainsString('href="https://example.test/buy"', $this->render(['AutoSRI', 'render_pro_card']));
    }

    public function test_ads_hidden_when_pro_active() {
        add_filter('auto_sri_show_pro_link', '__return_false');

        $this->assertSame('', trim($this->render(['AutoSRI', 'render_pro_card'])));
        $links = AutoSRI::add_plugin_action_links([]);
        $this->assertCount(1, $links);
        $this->assertStringContainsString('About', $links[0]);
    }

    public function test_card_hidden_after_dismissal() {
        $GLOBALS['__mock_user_meta']['auto_sri_pro_link_dismissed'] = 1;
        $this->assertSame('', trim($this->render(['AutoSRI', 'render_pro_card'])));
    }

    public function test_plugin_row_upgrade_link() {
        $links = AutoSRI::add_plugin_action_links(['deactivate' => '<a>Deactivate</a>']);

        $this->assertStringContainsString('About', $links[0]);
        $this->assertStringContainsString('Upgrade to Pro', end($links));
        $this->assertStringContainsString('https://zfir.lemonsqueezy.com/checkout/buy/31a49b4a-5e48-447a-b78f-1b4b30069a76', end($links));
    }

    public function test_legacy_notice_is_short_and_points_to_pro() {
        update_option('auto_sri_exclusions', "ads.example.com\nmy-dynamic-script.js\n");
        $html = $this->render(['AutoSRI', 'legacy_exclusions_notice']);

        $this->assertStringContainsString('no longer applies the custom excluded URLs', $html);
        $this->assertStringContainsString('still saved', $html);
        $this->assertStringContainsString('Auto SRI Pro restores it automatically', $html);
        $this->assertStringContainsString('href="https://zfir.lemonsqueezy.com/checkout/buy/31a49b4a-5e48-447a-b78f-1b4b30069a76"', $html);
        $this->assertStringContainsString('action=auto_sri_dismiss_legacy_notice', $html);
        $this->assertStringContainsString('notice-info', $html);
        // Calm: no list of URLs, no warning about browsers blocking files.
        $this->assertStringNotContainsString('<code>ads.example.com</code>', $html);
        $this->assertStringNotContainsString('notice-warning', $html);
        $this->assertStringNotContainsString('browsers may block', $html);
        $this->assertSame("ads.example.com\nmy-dynamic-script.js\n", get_option('auto_sri_exclusions'), 'saved list is left in the database');
    }

    public function test_legacy_notice_conditions() {
        // Nothing saved.
        $this->assertSame('', trim($this->render(['AutoSRI', 'legacy_exclusions_notice'])));

        update_option('auto_sri_exclusions', "ads.example.com");

        // Other admin screens, including the dashboard.
        $GLOBALS['__mock_screen'] = 'dashboard';
        $this->assertSame('', trim($this->render(['AutoSRI', 'legacy_exclusions_notice'])));
        $GLOBALS['__mock_screen'] = 'edit-post';
        $this->assertSame('', trim($this->render(['AutoSRI', 'legacy_exclusions_notice'])));

        // Shown on the Plugins screen and the Auto SRI page.
        $GLOBALS['__mock_screen'] = 'plugins';
        $this->assertNotSame('', trim($this->render(['AutoSRI', 'legacy_exclusions_notice'])));
        $GLOBALS['__mock_screen'] = 'settings_page_auto-sri';
        $this->assertNotSame('', trim($this->render(['AutoSRI', 'legacy_exclusions_notice'])));

        // Hidden once Pro is licensed.
        add_filter('auto_sri_show_pro_link', '__return_false');
        $this->assertSame('', trim($this->render(['AutoSRI', 'legacy_exclusions_notice'])));
    }

    public function test_legacy_notice_requires_manage_options() {
        update_option('auto_sri_exclusions', 'ads.example.com');
        $GLOBALS['__mock_caps'] = ['edit_posts'];
        $this->assertSame('', trim($this->render(['AutoSRI', 'legacy_exclusions_notice'])));
    }

    public function test_dismissing_the_notice_persists_per_user() {
        update_option('auto_sri_exclusions', 'ads.example.com');
        $this->assertNotSame('', trim($this->render(['AutoSRI', 'legacy_exclusions_notice'])));

        AutoSRI::dismiss_legacy_notice();

        $this->assertSame(1, $GLOBALS['__mock_user_meta']['auto_sri_legacy_notice_dismissed']);
        $this->assertSame('https://example.com/wp-admin/plugins.php', $GLOBALS['__mock_redirect']);
        $this->assertSame('', trim($this->render(['AutoSRI', 'legacy_exclusions_notice'])));
        $this->assertSame('ads.example.com', get_option('auto_sri_exclusions'), 'dismissal does not delete the saved list');
    }

    public function test_dismiss_requires_manage_options() {
        $GLOBALS['__mock_caps'] = ['edit_posts'];
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('wp_die:403');
        AutoSRI::dismiss_legacy_notice();
    }
}
