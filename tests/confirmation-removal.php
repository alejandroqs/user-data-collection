<?php
function nocache_headers() { $GLOBALS['nocache_calls'] = ($GLOBALS['nocache_calls'] ?? 0) + 1; }
/**
 * Focused behavior checks using WordPress/database doubles, not a live installation.
 * Run: php tests/confirmation-removal.php
 */
error_reporting(E_ALL);
define('ABSPATH', __DIR__ . '/fixtures/');
define('MINUTE_IN_SECONDS', 60);
define('ARRAY_A', 'ARRAY_A');
define('WPINC', 'wp-includes');
$GLOBALS['options'] = [];
$GLOBALS['hooks'] = [];
$GLOBALS['transients'] = [];
function add_action($hook, $callback) { $GLOBALS['hooks'][$hook][] = $callback; }
function add_shortcode($tag, $callback) { $GLOBALS['shortcodes'][$tag] = $callback; }
function get_locale() { return $GLOBALS['locale'] ?? 'fr_FR'; }
function wp_json_encode($value) { return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
function add_filter($hook, $callback, $priority = 10) { $GLOBALS['active_filters'][$hook][] = $callback; }
function remove_filter($hook, $callback, $priority = 10) { $GLOBALS['active_filters'][$hook] = array_values(array_filter($GLOBALS['active_filters'][$hook] ?? [], function ($item) use ($callback) { return $item !== $callback; })); }
function has_filter($hook, $callback) { return false; }
function register_activation_hook($file, $callback) {}
function register_deactivation_hook($file, $callback) {}
function plugin_dir_path($file) { return dirname($file) . '/'; }
function plugin_dir_url($file) { return 'https://example.test/plugin/'; }
function get_option($name, $default = false) {
    if (!empty($GLOBALS['throw_diagnostic_settings']) && 'udc_diagnostic_email_enabled' === $name) { throw new RuntimeException('synthetic-sensitive-diagnostic-settings-exception'); }
    if (array_key_exists($name, $GLOBALS['options'])) { return $GLOBALS['options'][$name]; }
    if (isset($GLOBALS['registered_settings'][$name]['default'])) { return $GLOBALS['registered_settings'][$name]['default']; }
    return $default;
}
function update_option($name, $value) {
    if (get_option($name) === $value) { return false; }
    $GLOBALS['options'][$name] = $value;
    return true;
}
function is_admin() { return true; }
function load_plugin_textdomain(...$args) {}
function wp_upload_dir() { return ['basedir' => sys_get_temp_dir() . '/udc-synthetic-tests']; }
function wp_next_scheduled($hook) { return 123; }
function __($value, $domain = '') { return $GLOBALS['gettext'][$GLOBALS['locale'] ?? 'fr_FR'][$value] ?? $GLOBALS['gettext'][$value] ?? $value; }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_attr($value) { return esc_html($value); }
function esc_url($value) { return esc_html($value); }
function esc_html__($value, $domain = '') { return esc_html(__($value, $domain)); }
function esc_html_e($value, $domain = '') { echo esc_html($value); }
function admin_url($path) { return 'https://example.test/wp-admin/' . $path; }
function add_query_arg($args, $value = '', $url = '') {
    if (is_array($args)) { $url = $value; } else { $args = [$args => $value]; }
    if ($url === '') { $url = $_SERVER['REQUEST_URI'] ?? ''; }
    $fragment = ''; $parts = explode('#', $url, 2);
    if (isset($parts[1])) { $fragment = '#' . $parts[1]; }
    $parts = explode('?', $parts[0], 2); $query = [];
    if (isset($parts[1])) { parse_str($parts[1], $query); }
    foreach ($args as $key => $value) { if (false === $value) { unset($query[$key]); } else { $query[$key] = $value; } }
    return $parts[0] . ($query ? '?' . http_build_query($query) : '') . $fragment;
}
function remove_query_arg($keys, $url) { return add_query_arg(array_fill_keys((array) $keys, false), $url); }
function wp_parse_url($url) { return parse_url($url); }
function network_home_url() { return 'https://www.site-domain.test/'; }
function current_user_can($capability) { return $GLOBALS['can_manage'] ?? true; }
function current_time($format) { return $format === 'Y-m-d' ? '2026-10-24' : '2026-10-24 12:00:00'; }
function date_i18n($format, $timestamp) { return date($format ?: 'Y-m-d', $timestamp); }
function size_format($bytes) { return (string) $bytes . ' B'; }
function sanitize_text_field($value) { return trim(strip_tags((string) $value)); }
function sanitize_email($value) { return filter_var($value, FILTER_SANITIZE_EMAIL); }
function is_email($value) { return is_string($value) && false !== filter_var($value, FILTER_VALIDATE_EMAIL); }
function wp_mail($to, $subject, $message, $headers = '', $attachments = []) {
    $GLOBALS['mail_sender_filter_counts'][] = [count($GLOBALS['active_filters']['wp_mail_from'] ?? []), count($GLOBALS['active_filters']['wp_mail_from_name'] ?? [])];
    $site_host = parse_url(network_home_url(), PHP_URL_HOST);
    if (is_string($site_host) && 0 === strpos($site_host, 'www.')) { $site_host = substr($site_host, 4); }
    $from = 'wordpress@' . (is_string($site_host) ? $site_host : 'localhost'); $from_name = 'WordPress';
    foreach ($GLOBALS['active_filters']['wp_mail_from'] ?? [] as $filter) { $from = $filter($from); }
    foreach ($GLOBALS['active_filters']['wp_mail_from_name'] ?? [] as $filter) { $from_name = $filter($from_name); }
    $GLOBALS['captured_mail'][] = [$to, $subject, $message, $headers, $attachments, $from, $from_name];
    if (!empty($GLOBALS['throw_mail'])) { throw new RuntimeException('synthetic transport failure'); }
    return $GLOBALS['mail_result'] ?? true;
}
function wp_unslash($value) { return stripslashes($value); }
function esc_sql($value) { return $value; }
function wp_verify_nonce($value, $action) { return $value === 'synthetic-nonce' && (!isset($GLOBALS['expected_nonce_action']) || $action === $GLOBALS['expected_nonce_action']); }
function apply_filters($hook, $value) { return $GLOBALS['test_filters'][$hook] ?? $value; }
function wp_salt($scheme) { return 'synthetic-test-salt'; }
function get_transient($key) { return $GLOBALS['transients'][$key] ?? false; }
function set_transient($key, $value, $expiry) { if (!empty($GLOBALS['fail_transient_write'])) { return false; } $GLOBALS['transients'][$key] = $value; return true; }
function wp_get_referer() { return array_key_exists('referer', $GLOBALS) ? $GLOBALS['referer'] : 'https://example.test/form'; }
class RedirectCaptured extends RuntimeException {}
function wp_safe_redirect($url, $status = 302) { $GLOBALS['redirect_status'] = $status; throw new RedirectCaptured($url); }
class WP_Error {
    public function __construct(public $code, public $message) {}
}
function is_wp_error($value) { return $value instanceof WP_Error; }
class WP_List_Table {
    protected $_column_headers;
    public $items;
    protected $_pagination_args;
    public function __construct($args = []) {}
    public function get_pagenum() { return 2; }
    protected function set_pagination_args($args) { $this->_pagination_args = $args; }
    protected function row_actions($actions) { return implode(' ', $actions); }
    public function print_column_headers($with_id = true) { $GLOBALS['printed_column_headers'] = ['with_id' => $with_id, 'get' => $_GET]; }
}
class SyntheticDatabase {
    public $prefix = 'synthetic_';
    public $last_error = '';
    public $suppress_errors = false;
    public function suppress_errors($suppress = true) { $previous = $this->suppress_errors; $this->suppress_errors = (bool) $suppress; return $previous; }
    public $columns = ['id', 'first_name', 'address', 'city', 'zip', 'minor_declared', 'is_confirmed', 'form_type', 'piercing_category', 'form_language', 'form_version', 'form_evidence'];
    public $failInspection = false;
    public $failDrop = false;
    public $queries = [];
    public $inserts = [];
    public $insert_attempts = 0;
    public function __construct() { $this->suppress_errors = (bool) ($GLOBALS['initial_suppression'] ?? false); }
    public function get_charset_collate() { return ''; }
    public function get_col($sql) {
        $this->queries[] = $sql;
        if ($this->failInspection) { $this->last_error = 'synthetic failure'; return []; }
        $this->last_error = '';
        return $this->columns;
    }
    public function query($sql) {
        $this->queries[] = $sql;
        if (str_contains($sql, 'DROP COLUMN')) {
            if ($this->failDrop) { return false; }
            $this->columns = array_values(array_diff($this->columns, [str_contains($sql, '`is_confirmed`') ? 'is_confirmed' : (str_contains($sql, '`address`') ? 'address' : (str_contains($sql, '`city`') ? 'city' : 'zip'))]));
        }
        return 1;
    }
    public function prepare($sql, ...$args) {
        foreach ($args as $value) { $sql = preg_replace('/%[ds]/', (string) $value, $sql, 1); }
        return $sql;
    }
    public function get_results($sql, $format = null) { $this->queries[] = $sql; return []; }
    public function get_var($sql) { return str_contains($sql, 'ENGINE') ? 'InnoDB' : ($GLOBALS['synthetic_count'] ?? 0); }
    public function insert($table, $data, $formats) {
        $this->insert_attempts++;
        if (!empty($GLOBALS['throw_insert'])) { throw new RuntimeException('synthetic-sensitive-insert-exception'); }
        if (!empty($GLOBALS['fail_insert'])) { return false; }
        $this->inserts[] = [$table, $data, $formats];
        return 1;
    }
    public function get_row($sql) { return (object) synthetic_row(); }
}
function synthetic_row() {
    return [
        'id' => 7, 'last_name' => 'Example', 'first_name' => 'Synthetic',
        'dob' => '1990-01-01', 'address' => 'Test address', 'city' => 'Test city',
        'zip' => '1000', 'phone' => '5550100', 'health_good' => 1,
        'health_treatment' => 0, 'health_blood_thinners' => 0,
        'health_allergies' => 0, 'health_pregnant' => 0, 'liability_accepted' => 1,
        'appointment_date' => '2026-11-01', 'appointment_time' => '12:30:00',
        'piercing_location' => 'Synthetic service', 'created_at' => '2026-10-24 12:00:00',
    ];
}
function check($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
    echo "PASS: $message\n";
}
function invoke_private($object, $method, ...$args) {
    $reflection = new ReflectionMethod($object, $method);
    return $reflection->invoke($object, ...$args);
}
eval('namespace PHPMailer\\PHPMailer; class PHPMailer { const CHARSET_UTF8 = "UTF-8"; public $CharSet; public $Subject; public $Body; public $From; public $FromName; public $is_html = true; public $transport = ""; public $addresses = []; public $attachments = []; public $auto_reply_to = true; public function __construct($exceptions = false) {} public function isMail() { $this->transport = "mail"; } public function isHTML($value) { $this->is_html = (bool) $value; } public function setFrom($address, $name = "", $auto = true) { $this->From = $address; $this->FromName = $name; $this->auto_reply_to = $auto; return true; } public function addAddress($address) { $this->addresses[] = $address; return true; } public function addAttachment($path) { if (!is_file($path) || !is_readable($path)) { throw new \\RuntimeException("attachment unavailable"); } $this->attachments[] = $path; return true; } public function send() { $GLOBALS["phpmailer_captures"][] = ["transport" => $this->transport, "charset" => $this->CharSet, "subject" => $this->Subject, "body" => $this->Body, "from" => $this->From, "from_name" => $this->FromName, "addresses" => $this->addresses, "attachments" => $this->attachments, "is_html" => $this->is_html, "auto_reply_to" => $this->auto_reply_to]; return $GLOBALS["phpmailer_result"] ?? true; } }');
$wpdb = new SyntheticDatabase();
require dirname(__DIR__) . '/user-data-collection.php';

UDC_Activator::activate();
check(!str_contains($GLOBALS['requested_schema'], 'is_confirmed'), 'New schema omits approval');
check(!in_array('is_confirmed', $wpdb->columns, true), 'Upgrade removes only the retired column');
check(get_option('udc_db_version') === UDC_DB_VERSION, 'Successful upgrade records schema version');
$wpdb->queries = [];
UDC_Activator::activate();
check(count(array_filter($wpdb->queries, fn($sql) => str_contains($sql, 'DROP COLUMN'))) === 0, 'Repeated activation does not drop an absent column');
foreach (['failInspection', 'failDrop'] as $failure) {
    $wpdb = new SyntheticDatabase();
    $wpdb->$failure = true;
    $GLOBALS['options']['udc_db_version'] = '1.5.0';
    UDC_Activator::activate();
    check(get_option('udc_db_version') === '1.5.0', "$failure leaves upgrade pending");
}
$wpdb = new SyntheticDatabase();
$GLOBALS['options']['udc_db_version'] = UDC_DB_VERSION;
udc_init_plugin();
check(!isset($GLOBALS['hooks']['wp_ajax_udc_confirm_submission']) && !isset($GLOBALS['hooks']['wp_ajax_udc_unconfirm_submission']), 'Initialization does not register approval endpoints');

$backup = new UDC_Backup();
$current = synthetic_row();
$previous = $current + ['is_confirmed' => '1'];
$legacy = $previous;
unset($legacy['city'], $legacy['zip']);
$legacy['zip_city'] = '1000 Test city';
foreach (['current' => $current, 'previous' => $previous, 'legacy' => $legacy] as $name => $row) {
    $result = invoke_private($backup, 'validate_backup_rows', [$row]);
    check(!is_wp_error($result) && !array_key_exists('is_confirmed', $result[0]), "$name backup imports without approval");
}
$bad = $previous;
$bad['is_confirmed'] = 'yes';
check(is_wp_error(invoke_private($backup, 'validate_backup_rows', [$bad])), 'Malformed retired values are rejected');
$bad = $current + ['unexpected' => 'value'];
check(is_wp_error(invoke_private($backup, 'validate_backup_rows', [$bad])), 'Unexpected backup fields remain rejected');
check(is_wp_error(invoke_private($backup, 'validate_backup_rows', [$current, $previous])), 'Mixed backup schemas remain rejected');
check(is_wp_error(invoke_private($backup, 'validate_backup_rows', [$previous, $legacy])), 'Mixed postal-code schemas remain rejected');
$added = invoke_private($backup, 'insert_backup_data', [$previous]);
$insert = end($wpdb->inserts);
check($added === 1 && count($insert[1]) === count($insert[2]) && !isset($insert[1]['is_confirmed']), 'Restore writes matching data and formats without retired column');

$table = new UDC_List_Table();
$_GET = ['orderby' => 'is_confirmed'];
$_REQUEST = ['appt_filter' => 'upcoming'];
$table->prepare_items();
$columns = $table->get_columns();
foreach ([0 => 0, 2 => 1, 20 => 1, 22 => 2] as $count => $expected_pages) {
    $GLOBALS['synthetic_count'] = $count;
    foreach ([false, true] as $piercing_pagination) {
        foreach (['upcoming', 'past'] as $pagination_filter) {
            $_REQUEST = ['appt_filter' => $pagination_filter];
            $pagination_table = new UDC_List_Table($piercing_pagination);
            $pagination_table->prepare_items();
            $pagination = (new ReflectionProperty(WP_List_Table::class, '_pagination_args'))->getValue($pagination_table);
            check($pagination['total_pages'] === $expected_pages, 'Pagination total is an integer for each count, filter and service');
        }
    }
}
unset($GLOBALS['synthetic_count']);
$_REQUEST = ['appt_filter' => 'upcoming'];
$table->prepare_items();
check(array_keys($columns) === ['full_name', 'dob', 'phone', 'appointment_date', 'created_at', 'health_good', 'health_allergies', 'minor', 'actions'], 'List contains nine columns in the approved order');
check(!isset($columns['id']), 'Hidden ID column is not displayed');
check(array_key_last($columns) === 'actions' && $columns['actions'] === 'Actions', 'Final column is Actions');
check($columns['health_good'] === 'Good Health' && $columns['health_allergies'] === 'Allergies', 'Health columns use the short translated headings before the minority column');
foreach ([false, true] as $piercing_view) {
    $view_table = new UDC_List_Table($piercing_view);
    foreach (['upcoming', 'past'] as $active_view) {
        $_REQUEST = ['appt_filter' => $active_view];
        $_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=' . ($piercing_view ? 'udc-piercings' : 'udc-submissions') . '&appt_filter=' . $active_view . '&paged=2&orderby=last_name&order=asc';
        $views = invoke_private($view_table, 'get_views');
        foreach (['upcoming', 'past'] as $destination) {
            check(!str_contains($views[$destination], 'paged=') && str_contains($views[$destination], 'orderby=last_name') && str_contains($views[$destination], 'order=asc') && str_contains($views[$destination], 'appt_filter=' . $destination), 'View links reset pagination and retain sort for ' . $destination);
        }
    }
}
unset($_SERVER['REQUEST_URI']);
$_REQUEST = ['appt_filter' => 'upcoming'];
$sortable_columns = invoke_private($table, 'get_sortable_columns');
check(array_keys($sortable_columns) === ['full_name', 'dob', 'appointment_date', 'created_at'], 'Only the approved columns are sortable and ID is not sortable');
$query = end($wpdb->queries);
check(str_contains($query, 'ORDER BY created_at DESC, id DESC LIMIT 20 OFFSET 20'), 'Old status sort URL falls back to submission date descending while retaining pagination');
$headers = (new ReflectionProperty(WP_List_Table::class, '_column_headers'))->getValue($table);
check($headers[3] === 'full_name', 'Responsive primary column is full name');
check(array_key_first($columns) === $headers[3], 'Primary column comes first so mobile CSS hides every secondary column');
check(!method_exists($table, 'handle_row_actions') || (new ReflectionMethod($table, 'handle_row_actions'))->getDeclaringClass()->getName() === 'WP_List_Table', 'UDC_List_Table does not declare handle_row_actions so the core toggle applies');
foreach ([
    [['first_name' => 'Jane', 'last_name' => 'Doe'], 'full_name', 'Jane Doe'],
    [['first_name' => 'Jane'], 'full_name', 'Jane'],
    [['last_name' => 'Doe'], 'full_name', 'Doe'],
    [[], 'full_name', ''],
    [['first_name' => '<Jane>', 'last_name' => '& Doe'], 'full_name', '&lt;Jane&gt; &amp; Doe'],
    [['appointment_date' => '2026-11-01', 'appointment_time' => '00:00:00'], 'appointment_date', '2026-11-01 00:00:00'],
    [['appointment_date' => '2026-11-01'], 'appointment_date', '2026-11-01'],
    [['appointment_time' => '00:00:00'], 'appointment_date', '00:00:00'],
    [[], 'appointment_date', ''],
] as [$values, $column, $expected]) {
    check($table->column_default((object) $values, $column) === $expected, 'Combined column preserves and escapes available values');
}
foreach (['asc' => 'ASC', 'desc' => 'DESC'] as $input => $direction) {
    foreach (['first_name' => 'last_name ' . $direction . ', first_name ' . $direction, 'appointment_date' => 'appointment_date ' . $direction . ', appointment_time ' . $direction] as $requested => $fields) {
        $_GET = ['orderby' => $requested, 'order' => $input];
        $table->prepare_items();
        check(str_contains(end($wpdb->queries), 'ORDER BY ' . $fields . ', id ' . $direction), 'Composite sort and alias use consistent direction');
        if ('first_name' === $requested) {
            $table->print_column_headers();
            check($GLOBALS['printed_column_headers']['get']['orderby'] === 'last_name' && $_GET['orderby'] === 'first_name', 'Alias uses the full-name indicator and restores request');
        }
    }
}
$_GET = ['orderby' => 'status'];
$table->prepare_items();
$details = $table->column_actions((object) $current);
check(substr_count($details, '<a ') === 1 && str_contains($details, 'class="button button-primary button-small"') && str_contains($details, 'action=view') && str_contains($details, 'id=7') && str_contains($details, '>Details</a>') && !str_contains($details, 'View Details'), 'Single Details button links to the tattoo detail view');
foreach ([1 => 'Yes', 0 => 'No', 2 => 'Not sure'] as $health_value => $health_expected) {
    foreach (['health_good', 'health_allergies'] as $health_column) {
        $health_state = 2 === $health_value ? 'unknown' : ((1 === $health_value) === ('health_good' === $health_column) ? 'positive' : 'negative');
        $badge = $table->column_default((object) [$health_column => (string) $health_value], $health_column);
        check($badge === '<span class="udc-health-badge udc-health-' . $health_state . '">' . $health_expected . '</span>', $health_column . ' renders the matching badge for stored answer ' . $health_value);
    }
}
$_GET = ['orderby' => 'id', 'order' => 'asc'];
$_REQUEST = ['appt_filter' => 'upcoming'];
$table->prepare_items();
check(str_contains(end($wpdb->queries), 'ORDER BY created_at DESC, id DESC'), 'order-by-id URL falls back to submission date descending and ignores the requested direction');
$_GET = ['orderby' => 'last_name'];
$table->prepare_items();
check(str_contains(end($wpdb->queries), 'ORDER BY last_name ASC, first_name ASC, id ASC'), 'Requested last-name sort defaults to ascending with an ascending ID tie-break');
$_GET = ['orderby' => 'last_name', 'order' => 'desc'];
$table->prepare_items();
check(str_contains(end($wpdb->queries), 'ORDER BY last_name DESC, first_name DESC, id DESC'), 'Requested descending last-name sort uses a descending ID tie-break');
$_GET = ['orderby' => 'last_name', 'order' => 'DESC'];
$table->prepare_items();
check(str_contains(end($wpdb->queries), 'ORDER BY last_name DESC, first_name DESC, id DESC'), 'Uppercase DESC order is lowercased and uses a descending ID tie-break');
$_GET = ['orderby' => 'last_name', 'order' => 'Desc'];
$table->prepare_items();
check(str_contains(end($wpdb->queries), 'ORDER BY last_name DESC, first_name DESC, id DESC'), 'Mixed-case Desc order is lowercased and uses a descending ID tie-break');
$_GET = ['orderby' => 'last_name', 'order' => 'asc'];
$table->prepare_items();
check(str_contains(end($wpdb->queries), 'ORDER BY last_name ASC, first_name ASC, id ASC'), 'Lowercase asc order uses an ascending ID tie-break');
$_GET = ['orderby' => 'last_name', 'order' => 'ASC'];
$table->prepare_items();
check(str_contains(end($wpdb->queries), 'ORDER BY last_name ASC, first_name ASC, id ASC'), 'Uppercase ASC order is not desc and uses an ascending ID tie-break');
$_GET = ['orderby' => 'last_name', 'order' => ['desc']];
$table->prepare_items();
check(str_contains(end($wpdb->queries), 'ORDER BY last_name ASC, first_name ASC, id ASC'), 'Array-valued order is not desc and uses an ascending ID tie-break');
$_GET = ['orderby' => ['last_name'], 'order' => 'asc'];
$table->prepare_items();
check(str_contains(end($wpdb->queries), 'ORDER BY created_at DESC, id DESC'), 'Array-valued orderby falls back to submission date descending with a descending ID tie-break');
$_GET = [];
$_REQUEST = ['appt_filter' => 'upcoming'];
$table->prepare_items();
check(str_contains(end($wpdb->queries), 'ORDER BY created_at DESC, id DESC'), 'Upcoming view defaults to submission date descending with an ID tie-break');
$_GET = [];
$_REQUEST = ['appt_filter' => 'past'];
$table->prepare_items();
$query = end($wpdb->queries);
check(str_contains($query, "appointment_date <") && str_contains($query, 'ORDER BY created_at DESC, id DESC'), 'Past appointment filter defaults to submission date descending with an ID tie-break');
$_GET = [];
$table->print_column_headers();
check($GLOBALS['printed_column_headers']['get'] === ['orderby' => 'created_at', 'order' => 'desc'], 'Header rendering presents the effective default sort to core');
check($_GET === [], 'Header rendering restores absent orderby and order parameters');
$_GET = ['orderby' => 'last_name', 'order' => 'asc'];
$table->print_column_headers(false);
check($GLOBALS['printed_column_headers'] === ['with_id' => false, 'get' => ['orderby' => 'created_at', 'order' => 'desc']], 'Header rendering forwards the with-id flag and presents the effective sort');
check($_GET === ['orderby' => 'last_name', 'order' => 'asc'], 'Header rendering restores previous orderby and order values');
$_GET = ['orderby' => 'last_name'];
$_REQUEST = ['appt_filter' => 'upcoming'];
$table->prepare_items();
$_GET = ['orderby' => 'created_at', 'order' => 'desc'];
$table->print_column_headers();
check($GLOBALS['printed_column_headers']['get'] === ['orderby' => 'last_name', 'order' => 'asc'], 'Header rendering presents an explicit effective sort instead of the raw URL values');
check($_GET === ['orderby' => 'created_at', 'order' => 'desc'], 'Header rendering restores the raw URL values after an explicit sort');
$_GET = [];
$_REQUEST = ['appt_filter' => 'upcoming'];

$admin = new UDC_Admin();
ob_start();
invoke_private($admin, 'render_details_page', 7);
$html = ob_get_clean();
check(!preg_match('/is_confirmed|udc-(?:un)?confirm|bottom-actions|<script|Status:/', $html), 'Detail has no approval state, empty action footer, or obsolete script');
check(str_contains($html, 'Appointment Info') && str_contains($html, 'Liability Notice') && str_contains($html, 'Back to List'), 'Appointment information, consent, and navigation remain');

$wpdb = new SyntheticDatabase();
$_POST = ['udc_form_nonce' => 'synthetic-nonce'];
foreach ($current as $field => $value) { $_POST['udc_' . $field] = (string) $value; }
$_POST += ['udc_risk_text' => '1', 'udc_care_ack' => '1', 'udc_privacy_text' => '1'];
$tattoo_evidence = wp_json_encode(UDC_Shortcode::snapshot());
$_POST['udc_evidence'] = addslashes($tattoo_evidence);
$_POST['udc_evidence_signature'] = hash_hmac('sha256', $tattoo_evidence, wp_salt('nonce'));
// Health dropdowns require an explicit answer, including No (0).
$_SERVER['REMOTE_ADDR'] = '192.0.2.1';
try { (new UDC_Shortcode())->handle_submission(); } catch (RedirectCaptured $redirect) {
    check(str_contains($redirect->getMessage(), 'udc_status=success'), 'Public submission still redirects to success');
}
$insert = end($wpdb->inserts);
check($insert && count($insert[1]) === count($insert[2]) && !isset($insert[1]['is_confirmed']), 'Public submission writes matching data and formats without approval');
echo "All focused checks passed (WordPress/database doubles; no live database).\n";
