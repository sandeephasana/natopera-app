<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * V5.8.100 — guards for the application-wide phone layer.
 *
 * The phone layer must never change desktop: every CSS rule in the shared
 * phone stylesheets that affects layout has to sit inside a phone media query,
 * the script must bail out unless the phone media query matches, and every
 * app layout must load both.
 *
 * @internal
 */
final class MobileLayerTest extends CIUnitTestCase
{
    private const PHONE_MQ = '/@media\s*\((?:max-width:\s*(?:600|360|991\.98)px|prefers-reduced-motion:\s*reduce)\)/';

    /** Top-level rules allowed outside a media query: they only HIDE phone-only helpers or define keyframes. */
    private const ALLOWED_TOP_LEVEL = [
        '.m-more-row, .m-sortbar, .m-tabbar, .m-filter-toggle',
        '@keyframes',
    ];

    /** @return list<string> top-level rule preludes (outside any @media block) */
    private function topLevelPreludes(string $css): array
    {
        $css   = preg_replace('#/\*.*?\*/#s', '', $css);
        $out   = [];
        $depth = 0;
        $buf   = '';
        $len   = strlen($css);
        for ($i = 0; $i < $len; $i++) {
            $c = $css[$i];
            if ($c === '{') {
                if ($depth === 0) {
                    $out[] = trim($buf);
                }
                $depth++;
                $buf = '';
            } elseif ($c === '}') {
                $depth--;
                $buf = '';
            } elseif ($depth === 0) {
                $buf .= $c;
            }
        }
        return $out;
    }

    public function testMobileAppCssOnlyStylesPhones(): void
    {
        $css = file_get_contents(FCPATH . 'assets/css/mobile-app.css');
        $this->assertNotFalse($css);
        foreach ($this->topLevelPreludes($css) as $prelude) {
            if (preg_match(self::PHONE_MQ, $prelude)) {
                continue;
            }
            $allowed = false;
            foreach (self::ALLOWED_TOP_LEVEL as $a) {
                if (str_starts_with($prelude, $a)) {
                    $allowed = true;
                }
            }
            $this->assertTrue($allowed, "mobile-app.css has a rule outside a phone media query: {$prelude}");
        }
    }

    public function testHiddenHelpersRuleOnlyHides(): void
    {
        $css = file_get_contents(FCPATH . 'assets/css/mobile-app.css');
        $this->assertMatchesRegularExpression('/\.m-more-row, \.m-sortbar, \.m-tabbar, \.m-filter-toggle \{ display: none; \}/', $css);
    }

    public function testMobileAppJsBailsOutOffPhones(): void
    {
        $js = file_get_contents(FCPATH . 'assets/js/mobile-app.js');
        $this->assertNotFalse($js);
        $this->assertStringContainsString("var mq = window.matchMedia('(max-width: 600px)');", $js);
        $this->assertStringContainsString('if (!mq.matches) return;', $js);
        // the guard must come before any DOM work
        $this->assertLessThan(strpos($js, 'function run()'), strpos($js, 'if (!mq.matches) return;'));
    }

    public function testEveryLayoutLoadsThePhoneLayer(): void
    {
        foreach (['admin', 'app', 'parent'] as $layout) {
            $src = file_get_contents(APPPATH . "Views/layouts/{$layout}.php");
            $this->assertStringContainsString('assets/css/mobile-app.css', $src, "layouts/{$layout} must load mobile-app.css");
            $this->assertStringContainsString('assets/js/mobile-app.js', $src, "layouts/{$layout} must load mobile-app.js");
        }
    }

    public function testTabBarComesFromTheRoleMenu(): void
    {
        $src = file_get_contents(APPPATH . 'Views/partials/nav/tabbar.php');
        // tabs are picked from saas_nav_sections(), so permissions follow the menu
        $this->assertStringContainsString('saas_nav_sections()', $src);
        $this->assertStringNotContainsString('base_url(\'admin/', $src);
    }

    public function testMobileDashCssOnlyStylesPhones(): void
    {
        $css = file_get_contents(FCPATH . 'assets/css/mobile-dash.css');
        $this->assertNotFalse($css);
        foreach ($this->topLevelPreludes($css) as $prelude) {
            if (preg_match(self::PHONE_MQ, $prelude)) {
                continue;
            }
            // the only top-level rule hides the phone-only header on desktop
            $this->assertSame('.md-only', $prelude, "mobile-dash.css has a rule outside a phone media query: {$prelude}");
        }
    }

    public function testPhoneChartsNeverReplaceDesktopCharts(): void
    {
        // V5.8.300 — mobile-charts.js only reports MC.on on phones …
        $js = file_get_contents(FCPATH . 'assets/js/mobile-charts.js');
        $this->assertNotFalse($js);
        $this->assertStringContainsString("matchMedia('(max-width: 600px)')", $js);
        $this->assertStringContainsString('on: on,', $js);
        // … and every dashboard that loads it draws phone charts only behind that flag
        foreach (['admin/super_dashboard.php', 'student/dashboard.php', 'teacher/dashboard.php'] as $v) {
            $src = file_get_contents(APPPATH . 'Views/' . $v);
            $this->assertStringContainsString('assets/js/mobile-charts.js', $src, "{$v} must load mobile-charts.js");
            $this->assertStringContainsString('MC.on', $src, "{$v} must gate phone charts on MC.on");
        }
    }

    public function testDashboardHiddenStripsStayHidden(): void
    {
        // the phone KPI grid rule must not re-show strips a dashboard hides with .md-hide
        $css = file_get_contents(FCPATH . 'assets/css/mobile-app.css');
        $this->assertStringContainsString(':has(> .ds-kpi + .ds-kpi):not(.md-hide)', $css);
    }

    public function testPageSpecificPhoneRulesAreScoped(): void
    {
        // views given phone fixes in V5.8.x: every added block must be a phone media query
        $views = [
            'admin/task_center.php', 'admin/reports/bulk.php', 'admin/promotions/wizard.php',
            'admin/affiliate_billing/invoice.php', 'admin/subscriptions/invoice.php',
            'rental_affiliate/agreements/index.php', 'communication/inbox.php', 'parent/child.php',
            'admin/semesters/index.php',
        ];
        foreach ($views as $v) {
            $src = file_get_contents(APPPATH . 'Views/' . $v);
            preg_match_all('#/\*\s*V5\.8\.\d+[^*]*\*/\s*(@media[^{]*)#', $src, $m);
            foreach ($m[1] as $mq) {
                $this->assertMatchesRegularExpression('/max-width:\s*600px/', $mq, "{$v}: V5.8 block must be phone-only");
            }
        }
    }
}
