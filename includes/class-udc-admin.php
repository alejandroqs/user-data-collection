<?php
if (!defined('ABSPATH')) {
    exit;
}

class UDC_Admin
{
    private $is_piercing = false;

    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_styles']);
    }

    public function enqueue_styles()
    {
        $page = isset($_GET['page']) && is_string($_GET['page']) ? wp_unslash($_GET['page']) : '';
        if (!current_user_can('manage_options') || !in_array($page, ['udc-submissions', 'udc-piercings'], true)) { return; }
        wp_register_style('udc-admin', false, [], '1.15.3');
        wp_enqueue_style('udc-admin');
        wp_add_inline_style('udc-admin', '@media(min-width:783px){#udc-filter{overflow-x:auto}#udc-filter .wp-list-table{min-width:900px;table-layout:auto}#udc-filter .column-dob{width:8em}#udc-filter td.column-dob{white-space:nowrap}#udc-filter th.column-dob a{display:flex;align-items:center;gap:4px}#udc-filter th.column-dob .sorting-indicators{flex-shrink:0}#udc-filter .column-health_good{width:7em}#udc-filter .column-health_allergies{width:8em}#udc-filter .column-actions{width:7em;white-space:nowrap}#udc-filter .column-actions .button{white-space:nowrap}}');
        wp_add_inline_style('udc-admin', '#udc-filter th.sorted.asc .sorting-indicator.asc:before,#udc-filter th.sorted.desc .sorting-indicator.desc:before{color:#1d2327!important}#udc-filter th.sorted.asc .sorting-indicator.desc:before,#udc-filter th.sorted.desc .sorting-indicator.asc:before{color:#a7aaad!important}');
        wp_add_inline_style('udc-admin', '@media(forced-colors:active){#udc-filter th.sorted.asc .sorting-indicator.desc,#udc-filter th.sorted.desc .sorting-indicator.asc{display:none}}');
        wp_add_inline_style('udc-admin', '.udc-minority-badge,#udc-filter .udc-health-badge{display:inline-block;min-width:24px;padding:2px 9px;border-radius:999px;font-weight:600;line-height:1.6;text-align:center;white-space:nowrap;color:#fff}.udc-minority-no,#udc-filter .udc-health-positive{background:#146c2e}.udc-minority-yes,#udc-filter .udc-health-negative{background:#a61b1b}#udc-filter .udc-health-unknown{background:#ffdf80;color:#382600}.udc-minority-unknown{background:#50575e}@media(min-width:783px){#udc-filter .column-minor{width:6em;white-space:nowrap}}');
        wp_add_inline_style('udc-admin', '.udc-detail-health-badge{display:inline-block;padding:1px 7px;border-radius:999px;font-weight:600;line-height:1.4}.udc-detail-health-positive{background:#146c2e;color:#fff}.udc-detail-health-negative{background:#a61b1b;color:#fff}.udc-detail-health-unknown{background:#ffdf80;color:#382600}');
        wp_add_inline_style('udc-admin', '#udc-filter .udc-health-badge,#udc-filter .udc-minority-badge{display:inline-flex;align-items:center;justify-content:center;line-height:1.4;padding:3px 9px}#udc-filter .column-actions .button{border-radius:5px}@media(min-width:783px){#udc-filter td.column-health_good,#udc-filter td.column-health_allergies,#udc-filter td.column-minor{text-align:center}}');
    }

    private function health_detail_badge($value, $good_when_yes = false)
    {
        $answer = (string) $value;
        $state = ('1' !== $answer && '0' !== $answer) ? 'unknown' : ((('1' === $answer) === $good_when_yes) ? 'positive' : 'negative');
        return '<span class="udc-detail-health-badge udc-detail-health-' . esc_attr($state) . '">' . esc_html(UDC_Shortcode::health_answer($value)) . '</span>';
    }

    public function add_admin_menu()
    {
        add_menu_page(
            __('Tattoo Waivers', 'user-data-collection'),
            __('Waivers', 'user-data-collection'),
            'manage_options',
            'udc-submissions',
            [$this, 'render_admin_page'],
            'dashicons-feedback',
            30
        );

        add_submenu_page('udc-submissions', __('Tattoo Waivers', 'user-data-collection'), __('Tattoos', 'user-data-collection'), 'manage_options', 'udc-submissions', [$this, 'render_admin_page']);
        add_submenu_page('udc-submissions', __('Piercing Waivers', 'user-data-collection'), __('Piercings', 'user-data-collection'), 'manage_options', 'udc-piercings', [$this, 'render_piercing_page'], 0);

        add_submenu_page(
            'udc-submissions',
            __('Backups', 'user-data-collection'),
            __('Backups', 'user-data-collection'),
            'manage_options',
            'udc-backups',
            [new UDC_Backup(), 'render_admin_page']
        );

        add_submenu_page(
            'udc-submissions',
            __('Settings', 'user-data-collection'),
            __('Settings', 'user-data-collection'),
            'manage_options',
            'udc-settings',
            [new UDC_Settings(), 'render_admin_page']
        );
    }

    public function render_piercing_page()
    {
        $this->is_piercing = true;
        try {
            $this->render_admin_page();
        } finally {
            $this->is_piercing = false;
        }
    }

    public function render_admin_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $action = isset($_GET['action']) && is_string($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';

        if ($action === 'view') {
            $id = isset($_GET['id']) && is_string($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
            if (false === $id) {
                echo '<div class="notice notice-error"><p>' . esc_html__('Submission not found.', 'user-data-collection') . '</p></div>';
                return;
            }
            $this->render_details_page($id);
        } else {
            $this->render_list_page();
        }
    }

    private function render_list_page()
    {
        $list_table = new UDC_List_Table($this->is_piercing);
        $list_table->prepare_items();
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php echo esc_html__($this->is_piercing ? 'Piercing Waivers' : 'Tattoo Waivers', 'user-data-collection'); ?></h1>

            <?php UDC_QR_Poster::button($this->is_piercing ? 'piercing' : 'tattoo'); ?>
            <p><code><?php echo esc_html($this->is_piercing ? '[udc_piercing_form]' : '[udc_tattoo_form]'); ?></code></p>
            <form id="udc-filter" method="get">
                <input type="hidden" name="page"
                    value="<?php echo $this->is_piercing ? 'udc-piercings' : 'udc-submissions'; ?>" />
                <?php $list_table->views(); ?>
                <?php $list_table->display(); ?>
            </form>
        </div>
    <?php
    }

    private function render_details_page($id)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'udc_submissions';
        $type_filter = $this->is_piercing ? "form_type = 'piercing'" : "form_type IN ('legacy', 'tattoo')";
        $submission = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d AND $type_filter", $id));

        if (!$submission) {
            echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__('Submission not found.', 'user-data-collection') . '</p></div></div>';
            return;
        }

        $back_url = add_query_arg(['page' => $this->is_piercing ? 'udc-piercings' : 'udc-submissions'], admin_url('admin.php'));
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php esc_html_e('Submission Details', 'user-data-collection'); ?>
                #<?php echo esc_html($submission->id); ?></h1>
            <a href="<?php echo esc_url($back_url); ?>"
                class="page-title-action"><?php esc_html_e('Back to List', 'user-data-collection'); ?></a>

            <?php
            $evidence = false;
            if ('piercing' === ($submission->form_type ?? '')) {
                $evidence = UDC_Piercing_Form::valid_evidence($submission->form_evidence ?? '');
            } elseif ('tattoo' === ($submission->form_type ?? '')) {
                $evidence = UDC_Shortcode::valid_evidence($submission->form_evidence ?? '');
            }
            if ($evidence && (1 !== (int) $submission->liability_accepted || ($submission->form_version ?? '') !== $evidence['version'] || ($submission->form_language ?? '') !== $evidence['language'])) { $evidence = false; }
            ?>
            <div class="postbox"><div class="inside">
                <h2><?php esc_html_e('Accepted document', 'user-data-collection'); ?></h2>
                <?php if ($evidence): ?>
                    <p><strong><?php esc_html_e('Document version', 'user-data-collection'); ?>:</strong> <?php echo esc_html($evidence['version']); ?></p>
                    <p><strong><?php esc_html_e('Form language', 'user-data-collection'); ?>:</strong> <?php echo esc_html($evidence['language']); ?></p>
                    <?php if ($this->is_piercing): ?>
                        <?php foreach ($evidence['consent'] as $text): ?><p><?php echo esc_html($text); ?></p><?php endforeach; ?>
                        <?php foreach (['base', $submission->piercing_category, 'alert'] as $key): ?><p><?php echo esc_html($evidence['care'][$key] ?? ''); ?></p><?php endforeach; ?>
                    <?php else: ?>
                        <h3><?php echo esc_html($evidence['document']['title']); ?></h3>
                        <p><?php echo esc_html($evidence['document']['intro']); ?></p>
                        <h3><?php echo esc_html($evidence['care']['title']); ?></h3>
                        <p><strong><?php esc_html_e('Care document version', 'user-data-collection'); ?>:</strong> <?php echo esc_html($evidence['care']['version']); ?></p>
                        <?php foreach (range(1, 6) as $number): ?><p><?php echo esc_html($evidence['care']['care_' . $number]); ?></p><?php endforeach; ?>
                        <?php foreach (['liability_text', 'risk_text', 'care_ack', 'privacy_text'] as $key): ?><p><?php echo esc_html($evidence['document'][$key]); ?></p><?php endforeach; ?>
                    <?php endif; ?>
                <?php else: ?><p><?php esc_html_e('Document evidence is unavailable.', 'user-data-collection'); ?></p><?php endif; ?>
            </div></div>
            <div id="poststuff">
                <div id="post-body" class="metabox-holder columns-2">
                    <div id="post-body-content">
                        <div class="postbox">
                            <h2 class="hndle"><span><?php esc_html_e('Personal Information', 'user-data-collection'); ?></span>
                            </h2>
                            <div class="inside">
                                <table class="form-table">
                                    <tr>
                                        <th><?php esc_html_e('First Name', 'user-data-collection'); ?></th>
                                        <td><?php echo esc_html($submission->first_name); ?></td>
                                    </tr>
                                    <tr>
                                        <th><?php esc_html_e('Last Name', 'user-data-collection'); ?></th>
                                        <td><?php echo esc_html($submission->last_name); ?></td>
                                    </tr>
                                    <tr>
                                        <th><?php esc_html_e('Date of Birth', 'user-data-collection'); ?></th>
                                        <td><?php echo esc_html($submission->dob); ?></td>
                                    </tr>
                                    <tr><th><?php echo esc_html(UDC_Guardian::translate('is_minor')); ?>:</th><td><?php echo UDC_Guardian::badge($submission); ?></td></tr>
                                    <tr>
                                        <th><?php esc_html_e('Phone', 'user-data-collection'); ?></th>
                                        <td><?php echo esc_html($submission->phone); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <div class="postbox">
                            <h2 class="hndle"><span><?php esc_html_e('Health Questionnaire', 'user-data-collection'); ?></span>
                            </h2>
                            <div class="inside">
                                <ul>
                                    <li><strong><?php esc_html_e('Good Health:', 'user-data-collection'); ?></strong>
                                        <?php echo $this->health_detail_badge($submission->health_good, true); ?>
                                    </li>
                                    <li><strong><?php esc_html_e('Undergoing Treatment:', 'user-data-collection'); ?></strong>
                                        <?php echo $this->health_detail_badge($submission->health_treatment); ?>
                                    </li>
                                    <li><strong><?php esc_html_e('Blood Thinners/Sintrom:', 'user-data-collection'); ?></strong>
                                        <?php echo $this->health_detail_badge($submission->health_blood_thinners); ?>
                                    </li>
                                    <li><strong><?php esc_html_e('Allergies:', 'user-data-collection'); ?></strong>
                                        <?php echo $this->health_detail_badge($submission->health_allergies); ?>
                                    </li>
                                    <li><strong><?php esc_html_e('Pregnant/Breastfeeding:', 'user-data-collection'); ?></strong>
                                        <?php echo $this->health_detail_badge($submission->health_pregnant); ?>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div id="postbox-container-1" class="postbox-container">
                        <div class="postbox">
                            <h2 class="hndle"><span><?php esc_html_e('Appointment Info', 'user-data-collection'); ?></span></h2>
                            <div class="inside">
                                <p><strong><?php esc_html_e('Date:', 'user-data-collection'); ?></strong>
                                    <?php echo esc_html($submission->appointment_date); ?></p>
                                <p><strong><?php esc_html_e('Time:', 'user-data-collection'); ?></strong>
                                    <?php echo esc_html($submission->appointment_time); ?></p>
                                <?php if ($this->is_piercing && !empty($submission->piercing_category)): ?>
                                    <p><strong><?php esc_html_e('Care category', 'user-data-collection'); ?>:</strong>
                                        <?php echo esc_html(UDC_Piercing_Form::categories()[$submission->piercing_category] ?? $submission->piercing_category); ?></p>
                                <?php endif; ?>
                                <p><strong><?php esc_html_e('Location:', 'user-data-collection'); ?></strong>
                                    <?php echo esc_html($submission->piercing_location); ?></p>
                                <p><strong><?php esc_html_e('Submitted:', 'user-data-collection'); ?></strong>
                                    <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($submission->created_at))); ?>
                                </p>
                            </div>
                        </div>
                        <div class="postbox">
                            <h2 class="hndle"><span><?php esc_html_e('Liability Notice', 'user-data-collection'); ?></span></h2>
                            <div class="inside">
                                <p>
                                    <?php if ($submission->liability_accepted): ?>
                                        <span style="color: green;">&#10004;</span>
                                        <?php echo esc_html__($this->is_piercing ? 'Piercing consent accepted by the user.' : 'Terms & conditions and liability waiver accepted by the user.', 'user-data-collection'); ?>
                                    <?php else: ?>
                                        <span style="color: red;">&#10008;</span>
                                        <?php esc_html_e('Not accepted.', 'user-data-collection'); ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php
    }
}
