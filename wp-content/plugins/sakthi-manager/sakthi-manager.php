<?php
/*
Plugin Name: Sakthi Business Manager
Description: Inventory System V29.13 (App Mode - WordPress Hidden)
Version: 29.13
Author: Hj
*/

if ( ! defined( 'ABSPATH' ) ) { exit; }

// 1. INSTALL & AUTO-REPAIR
register_activation_hook( __FILE__, 'sbm_install_tables' );
add_action('admin_init', 'sbm_check_db_updates');

function sbm_install_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    $t1 = $wpdb->prefix . 'sbm_inventory';
    $sql1 = "CREATE TABLE $t1 (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        bundle_id VARCHAR(50) NOT NULL,
        invoice_no VARCHAR(50),
        party_name VARCHAR(150),
        invoice_date DATE,
        received_date DATE,
        transporter VARCHAR(100),
        lr_number VARCHAR(100),
        item_name VARCHAR(150),
        remarks TEXT,
        bundle_note TEXT,
        delete_reason VARCHAR(255),
        status VARCHAR(20) DEFAULT 'In Stock',
        opened_date DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    $t2 = $wpdb->prefix . 'sbm_orders';
    $sql2 = "CREATE TABLE $t2 (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        order_type VARCHAR(20) DEFAULT 'place',
        order_date DATETIME, 
        party_name VARCHAR(150),
        item_name VARCHAR(150),
        num_bundles INT,
        ordered_by VARCHAR(100),
        invoice_no VARCHAR(50),
        transporter VARCHAR(100),
        lr_number VARCHAR(100),
        remarks TEXT,
        status VARCHAR(20) DEFAULT 'Pending',
        is_closed TINYINT(1) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    $t3 = $wpdb->prefix . 'sbm_items';
    $sql3 = "CREATE TABLE $t3 ( id mediumint(9) NOT NULL AUTO_INCREMENT, name VARCHAR(150) UNIQUE, PRIMARY KEY (id) ) $charset_collate;";

    $t4 = $wpdb->prefix . 'sbm_transporters';
    $sql4 = "CREATE TABLE $t4 ( id mediumint(9) NOT NULL AUTO_INCREMENT, name VARCHAR(150) UNIQUE, PRIMARY KEY (id) ) $charset_collate;";

    $t5 = $wpdb->prefix . 'sbm_parties';
    $sql5 = "CREATE TABLE $t5 ( id mediumint(9) NOT NULL AUTO_INCREMENT, name VARCHAR(150) UNIQUE, PRIMARY KEY (id) ) $charset_collate;";

    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql1 ); dbDelta( $sql2 ); dbDelta( $sql3 ); dbDelta( $sql4 ); dbDelta( $sql5 );
}

function sbm_check_db_updates() {
    global $wpdb;
    $t_items = $wpdb->prefix . 'sbm_items';
    $t_ord = $wpdb->prefix . 'sbm_orders';
    
    $col_chk = $wpdb->get_results("SHOW COLUMNS FROM $t_ord LIKE 'order_type'");
    if($wpdb->get_var("SHOW TABLES LIKE '$t_items'") != $t_items || empty($col_chk)) { 
        sbm_install_tables(); 
    }
}

function sbm_auto_add_master($val, $type) {
    global $wpdb;
    if(empty($val)) return;
    $val = trim($val);
    if($type == 'item') $table = $wpdb->prefix . 'sbm_items';
    else if($type == 'transporter') $table = $wpdb->prefix . 'sbm_transporters';
    else if($type == 'party') $table = $wpdb->prefix . 'sbm_parties';
    else return;
    $wpdb->query($wpdb->prepare("INSERT IGNORE INTO $table (name) VALUES (%s)", $val));
}

// 2. MENU
add_action('admin_menu', 'sbm_create_menu');
function sbm_create_menu() {
    add_menu_page('Sakthi Manager', 'Sakthi Manager', 'read', 'sakthi-manager', 'sbm_ui', 'dashicons-store', 6);
    add_submenu_page('sakthi-manager', 'Inventory', 'Inventory', 'read', 'sbm-inventory', 'sbm_ui');
}
function sbm_ui() { require_once plugin_dir_path(__FILE__) . 'inventory_ui.php'; }

// 3. HANDLERS
add_action('wp_ajax_sbm_save_stock', 'sbm_save_stock');
function sbm_save_stock() {
    global $wpdb; $t = $wpdb->prefix . 'sbm_inventory';
    $inv = sanitize_text_field($_POST['invoice_no']);
    
    if(empty($inv) || empty($_POST['party_name']) || empty($_POST['received_date'])) wp_send_json_error("Missing Fields");

    if (!isset($_POST['force']) || $_POST['force'] !== 'true') {
        $c = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE invoice_no = %s", $inv));
        if ($c > 0) wp_send_json_error(['type'=>'dup', 'msg'=>"Invoice '$inv' exists ($c bundles). Add more?"]);
    }

    sbm_auto_add_master($_POST['item_name'], 'item');
    sbm_auto_add_master($_POST['transporter'], 'transporter');
    sbm_auto_add_master($_POST['party_name'], 'party');

    $num = intval($_POST['num_bundles']);
    $last_id = $wpdb->get_var("SELECT MAX(id) FROM $t") ?: 0;
    $year_short = date('y'); 
    
    for ($i=1; $i<=$num; $i++) {
        $next_id = $last_id + $i;
        $num_part = str_pad($next_id, 3, '0', STR_PAD_LEFT);
        $bid = 'SF-' . $year_short . $num_part;
        
        $wpdb->insert($t, [
            'bundle_id'=>$bid, 'invoice_no'=>$inv, 'party_name'=>$_POST['party_name'],
            'invoice_date'=>$_POST['invoice_date'], 'received_date'=>$_POST['received_date'],
            'transporter'=>$_POST['transporter'], 'lr_number'=>$_POST['lr_number'],
            'item_name'=>$_POST['item_name'], 'remarks'=>$_POST['remarks'], 'created_at'=>current_time('mysql')
        ]);
    }
    wp_send_json_success("Saved!");
}

add_action('wp_ajax_sbm_save_order', 'sbm_save_order');
function sbm_save_order() {
    global $wpdb;
    $t = $wpdb->prefix . 'sbm_orders';
    
    $type = isset($_POST['order_type']) ? $_POST['order_type'] : 'place';
    $p = isset($_POST['ordered_by']) ? $_POST['ordered_by'] : ''; 
    
    if($type === 'place') {
        $list = get_option('sbm_order_people', []);
        if(!in_array($p, $list)) { $list[]=$p; update_option('sbm_order_people', $list); }
        
        if (!isset($_POST['force']) || $_POST['force'] !== 'true') {
            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $t WHERE party_name = %s AND item_name = %s AND status != 'Completed' AND status != 'Deleted' AND is_closed = 0 AND order_type='place'",
                $_POST['party_name'], $_POST['item_name']
            ));
            if($exists > 0) {
                wp_send_json_error(['type'=>'dup_ord', 'msg'=>"Order already exists. Do you want to place order again?"]);
                return;
            }
        }
    }

    sbm_auto_add_master($_POST['item_name'], 'item');
    sbm_auto_add_master($_POST['party_name'], 'party');
    if($type === 'return') sbm_auto_add_master($_POST['transporter'], 'transporter');

    $exact_time = current_time('mysql');

    $data = [
        'order_type' => $type,
        'order_date' => $exact_time, 
        'party_name' => $_POST['party_name'],
        'item_name' => $_POST['item_name'], 
        'num_bundles' => $_POST['num_bundles'],
        'remarks' => $_POST['remarks'],
        'status' => 'Pending', 
        'is_closed' => 0,
        'created_at' => $exact_time
    ];

    if($type === 'place') {
        $data['ordered_by'] = $p;
    } else {
        $data['invoice_no'] = $_POST['invoice_no'];
        $data['transporter'] = $_POST['transporter'];
        $data['lr_number'] = $_POST['lr_number'];
    }

    $res = $wpdb->insert($t, $data);
    
    if($res === false) wp_send_json_error($wpdb->last_error);
    else wp_send_json_success("Saved");
}

add_action('wp_ajax_sbm_update', 'sbm_update');
function sbm_update() {
    global $wpdb; $id = intval($_POST['id']);
    
    if($_POST['type'] == 'inv') {
        $t = $wpdb->prefix . 'sbm_inventory';
        
        if(isset($_POST['note_update']) && $_POST['note_update'] == 'true') {
            $wpdb->update($t, ['bundle_note' => sanitize_textarea_field($_POST['note'])], ['id' => $id]);
            wp_send_json_success(); return;
        }

        if(isset($_POST['delete_batch']) && $_POST['delete_batch'] == 'true') {
            $ids = explode(',', $_POST['ids']);
            $reason = sanitize_text_field($_POST['reason']);
            if($_POST['reason'] == 'Others') $reason = sanitize_text_field($_POST['other_reason']);
            foreach($ids as $did) {
                $wpdb->update($t, ['status' => 'Deleted', 'delete_reason' => $reason, 'opened_date' => current_time('mysql')], ['id' => intval($did)]);
            }
            wp_send_json_success(); return;
        }

        if(isset($_POST['itm'])) sbm_auto_add_master($_POST['itm'], 'item');
        if(isset($_POST['trp'])) sbm_auto_add_master($_POST['trp'], 'transporter');
        if(isset($_POST['pty'])) sbm_auto_add_master($_POST['pty'], 'party');

        if(isset($_POST['batch_return']) && $_POST['batch_return'] == 'true') {
            $qty = intval($_POST['qty']);
            $ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $t WHERE invoice_no=%s AND item_name=%s AND status='In Stock' ORDER BY id DESC LIMIT %d", $_POST['inv'], $_POST['itm'], $qty));
            if(count($ids) > 0) {
                foreach($ids as $rid) $wpdb->update($t, ['status'=>'Returned', 'opened_date'=>current_time('mysql')], ['id'=>$rid]);
                wp_send_json_success();
            } else { wp_send_json_error("No Stock found."); }
            return;
        }

        if(isset($_POST['open']) && $_POST['open']=='true') {
            $wpdb->update($t, ['status'=>'Opened', 'opened_date'=>current_time('mysql')], ['id'=>$id]);
        } elseif(isset($_POST['ret']) && $_POST['ret']=='true') {
            $wpdb->update($t, ['status'=>'Returned', 'opened_date'=>current_time('mysql')], ['id'=>$id]);
        } else {
            $wpdb->update($t, [
                'invoice_no'=>$_POST['inv'], 'party_name'=>$_POST['pty'], 'item_name'=>$_POST['itm'],
                'transporter'=>$_POST['trp'], 'lr_number'=>$_POST['lr'], 'invoice_date'=>$_POST['idt'], 'remarks'=>$_POST['rem']
            ], ['id'=>$id]);
        }
    } else {
        $t = $wpdb->prefix . 'sbm_orders';
        if(isset($_POST['delete_order']) && $_POST['delete_order'] == 'true') {
            $wpdb->update($t, ['status' => 'Deleted', 'is_closed' => 1], ['id' => $id]);
        } elseif(isset($_POST['manual_close'])) {
            $wpdb->update($t, ['is_closed'=>1, 'status'=>'Completed'], ['id'=>$id]);
        } else {
            if(isset($_POST['itm'])) sbm_auto_add_master($_POST['itm'], 'item');
            if(isset($_POST['pty'])) sbm_auto_add_master($_POST['pty'], 'party');
            if(isset($_POST['trp'])) sbm_auto_add_master($_POST['trp'], 'transporter');
            
            $data = [
                'party_name'=>$_POST['pty'], 
                'item_name'=>$_POST['itm'], 
                'num_bundles'=>$_POST['num'],
                'remarks'=>$_POST['rem']
            ];
            if(isset($_POST['inv'])) $data['invoice_no'] = $_POST['inv'];
            if(isset($_POST['trp'])) $data['transporter'] = $_POST['trp'];
            if(isset($_POST['lr'])) $data['lr_number'] = $_POST['lr'];

            $wpdb->update($t, $data, ['id'=>$id]);
        }
    }
    wp_send_json_success();
}

add_action('wp_ajax_sbm_get_timeline', 'sbm_get_timeline');
function sbm_get_timeline() {
    global $wpdb;
    $oid = intval($_POST['oid']);
    $t_ord = $wpdb->prefix . 'sbm_orders';
    $t_inv = $wpdb->prefix . 'sbm_inventory';

    $order = $wpdb->get_row("SELECT * FROM $t_ord WHERE id = $oid");
    if(!$order) wp_send_json_error("Order not found");

    $stock = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $t_inv WHERE party_name = %s AND item_name = %s AND created_at >= %s ORDER BY created_at ASC, id ASC",
        $order->party_name, $order->item_name, $order->order_date
    ));

    $timeline = [];
    $total_received = 0;
    $target = intval($order->num_bundles);
    $is_fulfilled = false;

    $grouped_stock = [];
    foreach($stock as $s) {
        $key = $s->invoice_no . '|' . $s->received_date;
        if(!isset($grouped_stock[$key])) {
            $grouped_stock[$key] = ['inv' => $s->invoice_no, 'date' => $s->received_date, 'count' => 0, 'returned' => 0, 'deleted' => 0, 'bids' => []];
        }
        $grouped_stock[$key]['count']++;
        $grouped_stock[$key]['bids'][] = $s->bundle_id;
        if($s->status === 'Returned') $grouped_stock[$key]['returned']++;
        if($s->status === 'Deleted') $grouped_stock[$key]['deleted']++;
    }

    foreach($grouped_stock as $batch) {
        if($is_fulfilled && $order->is_closed != 1) break;
        $timeline[] = $batch;
        $total_received += $batch['count'];
        if($total_received >= $target) $is_fulfilled = true;
    }

    if($order->status === 'Deleted') {
        $status = "Deleted";
    } else if($order->is_closed == 1) {
        $status = "Completed";
    } else if($total_received >= $target) {
        $status = "Completed";
        if($order->status !== 'Completed') $wpdb->update($t_ord, ['status' => 'Completed'], ['id' => $oid]);
    } else if($total_received > 0) {
        $status = "Partial";
    } else {
        $status = "Pending";
    }

    wp_send_json_success(['order' => $order, 'timeline' => $timeline, 'stats' => ['ordered' => $target, 'received' => $total_received, 'status' => $status]]);
}

// 4. GRID DATA HANDLER
add_action('wp_ajax_sbm_get_grid_data', 'sbm_get_grid_data');
function sbm_get_grid_data() {
    global $wpdb;
    $type = $_POST['grid_type'];
    $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
    $limit = 50;
    $offset = ($page - 1) * $limit;
    
    $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
    $d1 = isset($_POST['d1']) ? sanitize_text_field($_POST['d1']) : '';
    $d2 = isset($_POST['d2']) ? sanitize_text_field($_POST['d2']) : '';
    $sort = isset($_POST['sort']) ? $_POST['sort'] : 'desc';
    $filter_opt = isset($_POST['filter_opt']) ? $_POST['filter_opt'] : 'All'; 
    $order_sub_type = isset($_POST['order_sub_type']) ? $_POST['order_sub_type'] : 'place';

    if ($type == 'orders') {
        $table = $wpdb->prefix . 'sbm_orders';
        $where = "WHERE status != 'Deleted' AND order_type = '$order_sub_type'"; 
        if($search) $where .= " AND (party_name LIKE '%$search%' OR item_name LIKE '%$search%' OR ordered_by LIKE '%$search%' OR remarks LIKE '%$search%')";
        if($d1) $where .= " AND DATE(order_date) >= '$d1'";
        if($d2) $where .= " AND DATE(order_date) <= '$d2'";
        if($filter_opt != 'All') $where .= $wpdb->prepare(" AND ordered_by = %s", $filter_opt);
        
        $total = $wpdb->get_var("SELECT COUNT(*) FROM $table $where");
        $rows = $wpdb->get_results("SELECT * FROM $table $where ORDER BY id $sort LIMIT $limit OFFSET $offset");
        
        wp_send_json_success(['rows' => $rows, 'total' => $total, 'limit' => $limit]);
    } 
    elseif ($type == 'stock') {
        $table = $wpdb->prefix . 'sbm_inventory';
        $where = "WHERE status = 'In Stock'";
        if($search) {
            $where .= " AND (party_name LIKE '%$search%' OR item_name LIKE '%$search%' OR invoice_no LIKE '%$search%' OR bundle_id LIKE '%$search%' OR remarks LIKE '%$search%' OR bundle_note LIKE '%$search%')";
        }
        if($d1) $where .= " AND received_date >= '$d1'";
        if($d2) $where .= " AND received_date <= '$d2'";
        
        $group_by = "GROUP BY invoice_no, item_name, party_name";
        $count_sql = "SELECT COUNT(*) FROM (SELECT 1 FROM $table $where $group_by) as grp";
        $total = $wpdb->get_var($count_sql);

        $sort_col = "MAX(id)";
        $sql = "SELECT invoice_no, item_name, party_name, MAX(received_date) as received_date, COUNT(*) as cnt, MIN(bundle_id) as min_bid, MAX(bundle_id) as max_bid 
                FROM $table $where $group_by 
                ORDER BY $sort_col $sort LIMIT $limit OFFSET $offset";
        $groups = $wpdb->get_results($sql);
        
        $final_data = [];
        if($groups) {
            foreach($groups as $g) {
                $details = $wpdb->get_results($wpdb->prepare(
                    "SELECT * FROM $table WHERE invoice_no=%s AND item_name=%s AND party_name=%s AND status='In Stock' ORDER BY id ASC",
                    $g->invoice_no, $g->item_name, $g->party_name
                ));
                $g->details = $details;
                $final_data[] = $g;
            }
        }
        wp_send_json_success(['rows' => $final_data, 'total' => $total, 'limit' => $limit]);
    }
    elseif ($type == 'history') {
        $table = $wpdb->prefix . 'sbm_inventory';
        $where = "WHERE status != 'In Stock'";
        if($search) {
            $where .= " AND (party_name LIKE '%$search%' OR item_name LIKE '%$search%' OR invoice_no LIKE '%$search%' OR bundle_id LIKE '%$search%' OR remarks LIKE '%$search%' OR bundle_note LIKE '%$search%')";
        }
        if($d1) $where .= " AND DATE(opened_date) >= '$d1'";
        if($d2) $where .= " AND DATE(opened_date) <= '$d2'";
        if($filter_opt != 'All') $where .= $wpdb->prepare(" AND status = %s", $filter_opt);

        $group_by = "GROUP BY invoice_no, item_name, party_name";
        $count_sql = "SELECT COUNT(*) FROM (SELECT 1 FROM $table $where $group_by) as grp";
        $total = $wpdb->get_var($count_sql);

        $sql = "SELECT invoice_no, item_name, party_name, MAX(opened_date) as last_action, MAX(received_date) as received_date
                FROM $table $where $group_by 
                ORDER BY last_action DESC LIMIT $limit OFFSET $offset";
        $groups = $wpdb->get_results($sql);
        
        $final_data = [];
        if($groups) {
            foreach($groups as $g) {
                $details = $wpdb->get_results($wpdb->prepare(
                    "SELECT * FROM $table WHERE invoice_no=%s AND item_name=%s AND party_name=%s ORDER BY id ASC",
                    $g->invoice_no, $g->item_name, $g->party_name
                ));
                $g->details = $details;
                $final_data[] = $g;
            }
        }
        wp_send_json_success(['rows' => $final_data, 'total' => $total, 'limit' => $limit]);
    }
}

add_action('wp_ajax_sbm_get_stats_history', 'sbm_get_stats_history');
function sbm_get_stats_history() {
    global $wpdb;
    $type = $_POST['metric'];
    $data = [];
    for($i=0; $i<5; $i++) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $d_label = date('d/m/Y', strtotime("-$i days"));
        $count = 0;
        if($type == 'arrived') $count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sbm_inventory WHERE received_date='$date'");
        elseif($type == 'opened') $count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sbm_inventory WHERE status='Opened' AND DATE(opened_date)='$date'");
        elseif($type == 'ordered') $count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sbm_orders WHERE DATE(order_date)='$date' AND order_type='place'");
        elseif($type == 'returned') $count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sbm_inventory WHERE status='Returned' AND DATE(opened_date)='$date'");
        $data[] = ['date' => $d_label, 'count' => intval($count)];
    }
    wp_send_json_success($data);
}

add_action('wp_ajax_sbm_get_suggestions', 'sbm_get_suggestions');
function sbm_get_suggestions() {
    global $wpdb;
    $term = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';
    $type = isset($_POST['type']) ? $_POST['type'] : 'party';
    $mode = isset($_POST['mode']) ? $_POST['mode'] : 'search';

    if ($type === 'item') { $t_mas = $wpdb->prefix.'sbm_items'; $col = 'item_name'; }
    elseif ($type === 'transporter') { $t_mas = $wpdb->prefix.'sbm_transporters'; $col = 'transporter'; }
    else { $t_mas = $wpdb->prefix.'sbm_parties'; $col = 'party_name'; }

    $t_inv = $wpdb->prefix . 'sbm_inventory';

    if ($mode === 'top') {
        $top_sql = "SELECT $col as name, COUNT(*) as c FROM $t_inv WHERE $col != '' GROUP BY $col ORDER BY c DESC LIMIT 5";
        $top_res = $wpdb->get_col($top_sql);
        $exclude_sql = "";
        if(!empty($top_res)) {
            $placeholders = implode(',', array_fill(0, count($top_res), '%s'));
            $exclude_sql = " WHERE name NOT IN ($placeholders)";
        }
        $rest_sql = "SELECT name FROM $t_mas $exclude_sql ORDER BY name ASC LIMIT 50";
        if(!empty($top_res)) $rest_res = $wpdb->get_col($wpdb->prepare($rest_sql, $top_res));
        else $rest_res = $wpdb->get_col($rest_sql);
        $results = ['top' => $top_res, 'rest' => $rest_res];
    } else {
        $like = '%' . $wpdb->esc_like($term) . '%';
        $sql = $wpdb->prepare("SELECT name FROM $t_mas WHERE name LIKE %s ORDER BY name ASC LIMIT 15", $like);
        $results = $wpdb->get_col($sql);
    }
    wp_send_json_success($results);
}

add_action('wp_ajax_sbm_export_excel', 'sbm_export_excel');
function sbm_export_excel() {
    if (ob_get_length()) ob_end_clean();
    global $wpdb;
    $from = sanitize_text_field($_GET['from']);
    $to = sanitize_text_field($_GET['to']);
    if(empty($from) || empty($to)) wp_die("Invalid Dates");

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT i.*, 
        (SELECT CONCAT(ordered_by, ' (', num_bundles, ')') 
         FROM {$wpdb->prefix}sbm_orders 
         WHERE party_name = i.party_name 
         AND item_name = i.item_name 
         AND DATE(order_date) <= i.received_date 
         ORDER BY order_date DESC LIMIT 1) as order_info
        FROM {$wpdb->prefix}sbm_inventory i 
        WHERE received_date >= %s AND received_date <= %s 
        ORDER BY received_date ASC, id ASC",
        $from, $to
    ));

    $filename = "Inventory_Report_" . date('Ymd_His') . ".xls";
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="content-type" content="text/plain; charset=UTF-8"/></head><body>';
    echo '<table cellspacing="0" cellpadding="0" style="border-collapse:collapse; border:0.5pt solid #000; font-family:Calibri, sans-serif; font-size:11pt;">';
    echo '<col width="80"><col width="80"><col width="150"><col width="100"><col width="80"><col width="80"><col width="150"><col width="50"><col width="100"><col width="100"><col width="150"><col width="150"><col width="150">';
    echo '<tr><th colspan="13" style="font-size:14pt; height:40px; text-align:center; border:none; font-weight:bold;">Sakthi Fabrics - Inventory Report</th></tr>';
    echo '<tr><td colspan="3" style="border:none; padding:5px;"><b>Date From:</b> ' . date('d-m-Y', strtotime($from)) . '</td><td colspan="3" style="border:none; padding:5px;"><b>Date To:</b> ' . date('d-m-Y', strtotime($to)) . '</td><td colspan="7" style="border:none;"></td></tr>';
    echo '<tr style="height:10px;"><td colspan="13" style="border:none;"></td></tr>';
    
    // Updated Headers: Ordered By and Remarks at end, Bundle Note before Ordered By
    $headers = ['Bundle ID', 'Rec. Date', 'Party Name', 'Invoice No', 'Inv. Date', 'Transporter', 'LR/Way Bill', 'Items', 'Number of Bundles', 'Status', 'Bundle Note', 'Ordered By', 'Remarks'];
    echo '<tr>';
    foreach($headers as $h) echo "<th style='border:0.5pt solid #000; font-weight:bold; background-color:#d9d9d9; text-align:center; vertical-align:middle; padding:5px;'>$h</th>";
    echo '</tr>';
    
    $groups = [];
    foreach($rows as $r) {
        $key = $r->invoice_no . '|' . $r->item_name . '|' . $r->received_date . '|' . $r->party_name;
        $groups[$key][] = $r;
    }

    foreach($groups as $batch) {
        $count = count($batch);
        foreach($batch as $index => $r) {
            $is_first = ($index === 0);
            $is_last = ($index === $count - 1);
            $b_bottom = $is_last ? "0.5pt solid #000" : "none";
            $bg_style = ($r->status == 'Deleted') ? 'background-color:#ffe6e6;' : ''; 
            $b_style  = "border-left:0.5pt solid #000; border-right:0.5pt solid #000; border-top:none; border-bottom:$b_bottom; vertical-align:middle; padding:3px 5px; $bg_style";
            
            $inv_date = $r->invoice_date ? date('d-m-Y', strtotime($r->invoice_date)) : '-';
            $rec_date = date('d-m-Y', strtotime($r->received_date));
            $status = $r->status;
            if($r->status == 'Deleted') $status .= " - " . ($r->delete_reason ?: 'Unknown');
            elseif($r->status != 'In Stock' && $r->opened_date) $status .= " (" . date('d/m/Y', strtotime($r->opened_date)) . ")";

            $bundles_cell = $is_first ? $count : '-';
            $party_cell   = $r->party_name ? $r->party_name : '-';
            $item_cell    = $r->item_name ? $r->item_name : '-';
            $ordered_by   = ($is_first && $r->order_info) ? $r->order_info : '-';
            $remarks_cell = ($is_first && $r->remarks) ? $r->remarks : '-';
            $note_cell    = $r->bundle_note ? $r->bundle_note : '-';
            
            echo '<tr>';
            echo "<td style='$b_style; text-align:center;'>{$r->bundle_id}</td>";
            echo "<td style='$b_style; text-align:center;'>{$rec_date}</td>";
            echo "<td style='$b_style; text-align:left;'>{$party_cell}</td>";
            echo "<td style='$b_style; text-align:center;'>{$r->invoice_no}</td>";
            echo "<td style='$b_style; text-align:center;'>{$inv_date}</td>";
            echo "<td style='$b_style; text-align:center;'>" . ($r->transporter ?: '-') . "</td>";
            echo "<td style='$b_style; text-align:center;'>" . ($r->lr_number ?: '-') . "</td>";
            echo "<td style='$b_style; text-align:left;'>{$item_cell}</td>";
            echo "<td style='$b_style; text-align:center; font-weight:bold;'>{$bundles_cell}</td>";
            echo "<td style='$b_style; text-align:center;'>{$status}</td>";
            echo "<td style='$b_style; text-align:left;'>{$note_cell}</td>";
            echo "<td style='$b_style; text-align:center;'>{$ordered_by}</td>";
            echo "<td style='$b_style; text-align:left;'>{$remarks_cell}</td>";
            echo '</tr>';
        }
    }
    echo '</table></body></html>';
    exit;
}

// 5. LOCKDOWN & APP MODE
add_filter('show_admin_bar', '__return_false');
add_action('template_redirect', 'sbm_load_fullscreen');
function sbm_load_fullscreen() {
    if ( isset($_GET['view']) && $_GET['view'] == 'app' ) {
        if ( !is_user_logged_in() ) { auth_redirect(); exit; }
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
            <title>Sakthi Fabrics Inventory</title>
            <link rel="icon" type="image/png" href="http://192.168.29.79/bundle/wp-content/uploads/2026/01/512x512.png">
            <script src="<?php echo includes_url('js/jquery/jquery.min.js'); ?>"></script>
            <script>var ajaxurl = "<?php echo admin_url('admin-ajax.php'); ?>";</script>
        </head>
        <body>
        <?php require_once plugin_dir_path(__FILE__) . 'inventory_ui.php'; echo '</body></html>'; exit;
    }
}

add_filter('login_redirect', 'sbm_custom_login_redirect', 10, 3);
function sbm_custom_login_redirect($redirect_to, $request, $user) { return home_url('?view=app'); }

add_action('admin_init', 'sbm_restrict_admin_area');
function sbm_restrict_admin_area() {
    global $pagenow;
    if ( ! defined( 'DOING_AJAX' ) && $pagenow !== 'plugin-editor.php' && $pagenow !== 'admin-post.php' ) {
        wp_redirect( home_url('?view=app') );
        exit;
    }
}
?>