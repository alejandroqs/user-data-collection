<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WP_List_Table')) {
    require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}

class UDC_List_Table extends WP_List_Table
{
    private $is_piercing;
    private $effective_orderby = 'created_at';
    private $effective_order = 'DESC';

    public function __construct($is_piercing = false)
    {
        $this->is_piercing = (bool) $is_piercing;
        parent::__construct([
            'singular' => __('Submission', 'user-data-collection'),
            'plural' => __('Submissions', 'user-data-collection'),
            'ajax' => false
        ]);
    }

    private function type_filter()
    {
        return $this->is_piercing ? "form_type = 'piercing'" : "form_type IN ('legacy', 'tattoo')";
    }

    public function get_columns()
    {
        return [
            'last_name' => __('Last Name', 'user-data-collection'),
            'first_name' => __('First Name', 'user-data-collection'),
            'dob' => __('Date of Birth', 'user-data-collection'),
            'phone' => __('Phone', 'user-data-collection'),
            'appointment_time' => __('Appt Time', 'user-data-collection'),
            'appointment_date' => __('Appt Date', 'user-data-collection'),
            'created_at' => __('Sub. Date', 'user-data-collection'),
            'health_good' => __('Good Health', 'user-data-collection'),
            'health_allergies' => __('Allergies', 'user-data-collection'),
            'minor' => UDC_Guardian::translate('is_minor'),
            'actions' => __('Actions', 'user-data-collection'),
        ];
    }

    protected function get_sortable_columns()
    {
        return [
            'last_name' => ['last_name', false],
            'first_name' => ['first_name', false],
            'dob' => ['dob', false],
            'appointment_date' => ['appointment_date', false],
            'created_at' => ['created_at', false]
        ];
    }

    protected function get_views()
    {
        $views = [];
        $current = isset($_REQUEST['appt_filter']) ? sanitize_text_field(wp_unslash($_REQUEST['appt_filter'])) : 'upcoming';

        // Count for upcoming
        global $wpdb;
        $table_name = $wpdb->prefix . 'udc_submissions';
        $today = current_time('Y-m-d');

        $type_filter = $this->type_filter();
        $upcoming_count = $wpdb->get_var("SELECT COUNT(id) FROM $table_name WHERE appointment_date >= '$today' AND $type_filter");
        $past_count = $wpdb->get_var("SELECT COUNT(id) FROM $table_name WHERE appointment_date < '$today' AND $type_filter");

        $class = ($current == 'upcoming') ? ' class="current"' : '';
        $upcoming_url = add_query_arg(['appt_filter' => 'upcoming', 'paged' => false]);
        $views['upcoming'] = "<a href='{$upcoming_url}' {$class}>" . __('Upcoming', 'user-data-collection') . " <span class='count'>({$upcoming_count})</span></a>";

        $class = ($current == 'past') ? ' class="current"' : '';
        $past_url = add_query_arg(['appt_filter' => 'past', 'paged' => false]);
        $views['past'] = "<a href='{$past_url}' {$class}>" . __('Past', 'user-data-collection') . " <span class='count'>({$past_count})</span></a>";

        return $views;
    }

    public function prepare_items()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'udc_submissions';

        $per_page = 20;

        $columns = $this->get_columns();
        $hidden = [];
        $sortable = $this->get_sortable_columns();

        $this->_column_headers = [$columns, $hidden, $sortable, 'last_name'];

        $filter = isset($_REQUEST['appt_filter']) ? sanitize_text_field(wp_unslash($_REQUEST['appt_filter'])) : 'upcoming';
        $today = current_time('Y-m-d');

        $type_filter = $this->type_filter();
        $where = "";
        if ($filter === 'upcoming') {
            $where = "WHERE appointment_date >= '$today' AND $type_filter";
        } else {
            $where = "WHERE appointment_date < '$today' AND $type_filter";
        }

        $requested = isset($_GET['orderby']) && is_string($_GET['orderby']) ? sanitize_text_field(wp_unslash($_GET['orderby'])) : '';
        if (isset($sortable[$requested])) {
            $orderby = $requested;
            $requested_order = isset($_GET['order']) && is_string($_GET['order']) ? strtolower(sanitize_text_field(wp_unslash($_GET['order']))) : '';
            $order = $requested_order === 'desc' ? 'DESC' : 'ASC';
        } else {
            $orderby = 'created_at';
            $order = 'DESC';
        }
        $this->effective_orderby = $orderby;
        $this->effective_order = $order;

        $current_page = $this->get_pagenum();
        $offset = ($current_page - 1) * $per_page;

        $total_items = $wpdb->get_var("SELECT COUNT(id) FROM $table_name $where");

        $sql = "SELECT * FROM $table_name $where";
        $sql .= " ORDER BY " . esc_sql($orderby) . " " . esc_sql($order) . ", id " . esc_sql($order);
        $sql .= " LIMIT %d OFFSET %d";

        $this->items = $wpdb->get_results($wpdb->prepare($sql, $per_page, $offset));

        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page' => $per_page,
            'total_pages' => (int) ceil($total_items / $per_page)
        ]);
    }

    public function column_default($item, $column_name)
    {
        switch ($column_name) {
            case 'minor':
                return UDC_Guardian::badge($item);
            case 'health_good':
            case 'health_allergies':
                $answer = (string) ($item->$column_name ?? '');
                if ('1' !== $answer && '0' !== $answer) {
                    return '<span class="udc-health-badge udc-health-unknown">' . esc_html__('Not sure', 'user-data-collection') . '</span>';
                }

                $yes = '1' === $answer;
                $state = ($yes === ('health_good' === $column_name)) ? 'positive' : 'negative';
                $label = UDC_i18n::translate($yes ? 'answer_yes' : 'answer_no');
                return '<span class="udc-health-badge udc-health-' . $state . '">' . esc_html($label) . '</span>';
            case 'created_at':
                return esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item->$column_name)));
            default:
                return isset($item->$column_name) ? esc_html($item->$column_name) : '';
        }
    }

    public function column_actions($item)
    {
        $view_url = add_query_arg(['page' => $this->is_piercing ? 'udc-piercings' : 'udc-submissions', 'action' => 'view', 'id' => $item->id], admin_url('admin.php'));

        return sprintf('<a class="button button-primary button-small" href="%s">%s</a>', esc_url($view_url), esc_html__('Details', 'user-data-collection'));
    }

    public function print_column_headers($with_id = true)
    {
        $has_orderby = array_key_exists('orderby', $_GET);
        $has_order = array_key_exists('order', $_GET);
        $previous_orderby = $has_orderby ? $_GET['orderby'] : null;
        $previous_order = $has_order ? $_GET['order'] : null;

        $_GET['orderby'] = $this->effective_orderby;
        $_GET['order'] = strtolower($this->effective_order);

        try {
            parent::print_column_headers($with_id);
        } finally {
            if ($has_orderby) {
                $_GET['orderby'] = $previous_orderby;
            } else {
                unset($_GET['orderby']);
            }
            if ($has_order) {
                $_GET['order'] = $previous_order;
            } else {
                unset($_GET['order']);
            }
        }
    }

    public function single_row($item)
    {
        echo '<tr id="submission-row-' . esc_attr($item->id) . '">';
        $this->single_row_columns($item);
        echo '</tr>';
    }
}
