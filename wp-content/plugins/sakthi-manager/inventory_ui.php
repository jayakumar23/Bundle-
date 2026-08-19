<?php if (!defined('ABSPATH')) exit; 
$people = get_option('sbm_order_people', ['Rajaram', 'Sakthi Siva']);
global $wpdb;

$d_today = date('Y-m-d');
$s_stats = $wpdb->get_row("SELECT 
    SUM(CASE WHEN status='In Stock' THEN 1 ELSE 0 END) as godown,
    SUM(CASE WHEN status='Opened' AND DATE(opened_date)='$d_today' THEN 1 ELSE 0 END) as op_today,
    SUM(CASE WHEN received_date='$d_today' THEN 1 ELSE 0 END) as arr_today,
    SUM(CASE WHEN status='Returned' AND DATE(opened_date)='$d_today' THEN 1 ELSE 0 END) as ret_today
FROM {$wpdb->prefix}sbm_inventory");

$o_stats = $wpdb->get_row("SELECT SUM(CASE WHEN DATE(order_date)='$d_today' AND order_type='place' THEN 1 ELSE 0 END) as ord_today FROM {$wpdb->prefix}sbm_orders");
?>

<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

<style>
    /* --- V29.11 THEME --- */
    :root { --p: #15803d; --bg: #f1f5f9; --w: #ffffff; --txt: #334155; --bd: #e2e8f0; --red: #dc2626; --grn: #16a34a; --org: #f59e0b; }
    
    body { background: var(--bg); font-family: 'Inter', system-ui, -apple-system, sans-serif; color: var(--txt); margin: 0; }
    body.modal-open { overflow: hidden; }
    .wrap { width: 100%; max-width: 100%; margin: 0; padding: 20px; box-sizing: border-box; }
    
    .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; font-size: 24px; vertical-align: middle; }
    
    /* HEADER */
    .head { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 25px; border-bottom: 2px solid var(--bd); padding-bottom: 15px; }
    .title { font-size: 28px; font-weight: 900; color: #0f172a; line-height: 1.1; letter-spacing: -1px; } 
    .title span { color: var(--p); }
    .sub-ti { font-size: 14px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-top: 5px; }

    /* STATS BAR */
    .stats-bar { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 15px; margin-bottom: 20px; }
    .stat-box { background: white; border: 1px solid var(--bd); border-radius: 8px; padding: 15px; display: flex; align-items: center; gap: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.03); transition: 0.2s; cursor: pointer; }
    .stat-box:hover { transform: translateY(-2px); box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
    .stat-ico { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .stat-ico span { font-size: 22px; }
    .stat-info { flex-grow: 1; border-left: 1px solid #f1f5f9; padding-left: 15px; overflow: hidden; min-width: 0; }
    .stat-l { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .stat-n { font-size: 20px; font-weight: 800; color: #0f172a; line-height: 1; }

    /* TABS */
    .tabs { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 1px solid var(--bd); padding-bottom: 1px; }
    .tab { padding: 10px 20px; background: transparent; border: none; border-bottom: 3px solid transparent; font-weight: 700; color: #64748b; cursor: pointer; font-size: 14px; transition:0.2s; margin-bottom: -2px; }
    .tab.active { border-bottom-color: var(--p); color: var(--p); }
    .tab:hover { color: #0f172a; }

    /* SUB TABS (Orders) */
    .sub-tabs { display: flex; gap: 5px; margin-bottom: 15px; }
    .st-btn { padding: 6px 12px; font-size: 12px; font-weight: 600; border: 1px solid var(--bd); background: white; color: #64748b; border-radius: 4px; cursor: pointer; }
    .st-btn.active { background: var(--p); color: white; border-color: var(--p); }
    .st-btn.red-tab { color: #991b1b; border-color: #fca5a5; background: #fef2f2; }
    .st-btn.red-tab.active { background: #dc2626; color: white; border-color: #dc2626; }

    /* CARDS */
    .card { background: var(--w); border-radius: 8px; padding: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid var(--bd); margin-bottom: 25px; width: 100% !important; max-width: 100% !important; box-sizing: border-box; }
    .card-ord, .card-st { background: #f0fdf4; border-color: #bbf7d0; }
    .card-st input, .card-st select, .card-ord input, .card-ord select { background: #ffffff; border-color: #bbf7d0; }

    /* INPUTS */
    label { display: block; font-size: 12px; font-weight: 700; color: #14532d; text-transform: uppercase; margin-bottom: 6px; letter-spacing: 0.5px; }
    input, select, textarea { width: 100%; padding: 0 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: white; height: 42px; box-sizing: border-box; }
    textarea { padding:10px; height:80px; resize:vertical; }
    input:focus, select:focus, textarea:focus { border-color: var(--p); outline: none; box-shadow: 0 0 0 3px rgba(21, 128, 61, 0.1); }
    
    /* SUGGESTION BOX */
    .sbm-wrap { position: relative; }
    .sbm-suggestions { position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #cbd5e1; border-top: none; z-index: 1000; max-height: 250px; overflow-y: auto; border-radius: 0 0 6px 6px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); display: none; }
    .sbm-suggestion-item { padding: 10px 12px; cursor: pointer; font-size: 13px; color: #334155; border-bottom: 1px solid #f1f5f9; }
    .sbm-suggestion-item:last-child { border-bottom: none; }
    .sbm-suggestion-item:hover { background: #f0fdf4; color: var(--p); }
    .sbm-suggestion-item strong { color: var(--p); }
    .sbm-div { padding:5px 12px; font-size:10px; color:#94a3b8; font-weight:700; background:#f8fafc; border-bottom:1px solid #f1f5f9; letter-spacing:0.5px; }

    /* GRID SYSTEM */
    .stock-grid { display: grid; gap: 20px; align-items: end; grid-template-columns: repeat(12, 1fr) !important; width: 100%; }
    .d-2 { grid-column: span 2; } .d-3 { grid-column: span 3; } .d-4 { grid-column: span 4; } .d-6 { grid-column: span 6; } .d-8 { grid-column: span 8; } .d-12 { grid-column: span 12; }

    /* Buttons */
    .btn-row { display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px; }
    .btn { background: #16a34a; color: white; border: none; padding: 0 35px; height: 42px; border-radius: 6px; font-weight: 700; cursor: pointer; text-transform: uppercase; font-size: 13px; letter-spacing: 0.5px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px rgba(21, 128, 61, 0.15); transition: all 0.2s; }
    .btn:hover { transform: translateY(-2px); box-shadow: 0 6px 12px rgba(21, 128, 61, 0.25); }
    .btn-clr { background: #f59e0b; box-shadow: 0 4px 6px rgba(245, 158, 11, 0.15); }
    .btn-clr:hover { background: #d97706; box-shadow: 0 6px 12px rgba(245, 158, 11, 0.25); }

    /* POPUP LABEL/VALUE STYLE */
    .p-lbl { font-size:10px; color:#94a3b8; text-transform:uppercase; font-weight:700; display:block; margin-bottom:4px; line-height:1; }
    .p-val { font-size:14px; color:#0f172a; font-weight:800; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; line-height:1.2; }

    /* ACTION BUTTONS WRAPPER */
    .act-wrap { display: flex; gap: 6px; justify-content: flex-end; width: 100%; }

    /* TABLET & MOBILE ADJUSTMENTS */
    @media (max-width: 900px) {
        .stock-grid { grid-template-columns: repeat(6, 1fr) !important; }
        .d-2, .d-3, .d-4 { grid-column: span 3; } 
        .d-6, .d-8 { grid-column: span 6; }
    }
    
    @media (max-width: 600px) {
        .wrap { padding: 10px; }
        .stats-bar { grid-template-columns: 1fr 1fr; gap: 8px; }
        .card { padding: 15px; }
        
        /* 4-Column Grid for Mobile */
        .stock-grid { grid-template-columns: repeat(4, 1fr) !important; gap: 10px; row-gap: 12px; }
        
        /* Stock Entry (4 cols) */
        .f-rec { grid-column: span 2 !important; order:1; }
        .f-inv { grid-column: span 2 !important; order:2; }
        .f-pty { grid-column: span 2 !important; order:3; }
        .f-idt { grid-column: span 2 !important; order:4; }
        .f-trp { grid-column: span 2 !important; order:5; }
        .f-lr  { grid-column: span 2 !important; order:6; }
        .f-itm { grid-column: span 2 !important; order:7; }
        .f-bnd { grid-column: span 1 !important; order:8; }
        .f-rem { grid-column: span 1 !important; order:9; }
        .f-btn { grid-column: span 4 !important; order:10; }
        
        /* Place Order (4 cols) */
        .o-itm { grid-column: span 2 !important; order:1; }
        .o-pty { grid-column: span 2 !important; order:2; }
        .o-bnd { grid-column: span 2 !important; order:3; }
        .o-by  { grid-column: span 2 !important; order:4; }
        .o-rem { grid-column: span 4 !important; order:5; }
        .o-btn { grid-column: span 4 !important; order:6; }

        /* Return Order (4 cols) */
        .r-inv { grid-column: span 2 !important; order:1; }
        .r-pty { grid-column: span 2 !important; order:2; }
        .r-trp { grid-column: span 2 !important; order:3; }
        .r-lr  { grid-column: span 2 !important; order:4; }
        .r-itm { grid-column: span 2 !important; order:5; }
        .r-bnd { grid-column: span 1 !important; order:6; }
        .r-rem { grid-column: span 1 !important; order:7; }
        .r-btn { grid-column: span 4 !important; order:8; }

        .d-12, .d-6, .d-4, .d-3, .d-2 { grid-column: span 4 !important; } 
        
        .btn-row { width: 100%; display: grid; grid-template-columns: 3fr 1fr; } 
        .btn-row.one-col { grid-template-columns: 1fr; } 
        .btn { width: 100%; }
        
        /* Popup Buttons: Stacked on mobile */
        .act-wrap { flex-direction: column; gap: 4px; }
        .act-wrap button { width: 100%; margin-bottom: 2px; }
        .b-st-cell span { display: block; margin-bottom: 2px; }
    }

    /* FILTERS & TILES */
    .filters { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; background: white; padding: 12px; border-radius: 8px; border: 1px solid var(--bd); overflow-x: auto; white-space: nowrap; }
    .f-in { padding: 0 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; height: 38px; box-sizing: border-box; min-width: 130px; }
    .f-search { flex-grow: 1; min-width: 250px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; margin-bottom: 20px; }
    .tile { background: white; border: 1px solid var(--bd); border-radius: 10px; overflow: hidden; cursor: pointer; transition: 0.2s; display: flex; flex-direction: column; }
    .tile:hover { transform: translateY(-4px); box-shadow: 0 10px 20px -5px rgba(0,0,0,0.1); border-color: var(--p); }
    .t-head { background: #f8fafc; padding: 12px 15px; border-bottom: 1px solid var(--bd); display: flex; justify-content: space-between; align-items: center; }
    .bid { font-family: monospace; font-weight: 700; color: var(--p); background: #dcfce7; padding: 4px 8px; border-radius: 4px; font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; display: block; }
    .bid.h { background: #e2e8f0; color: #475569; }
    .t-body { padding: 15px; flex-grow: 1; overflow: hidden; }
    .t-main { font-weight: 800; font-size: 16px; color: #0f172a; margin-bottom: 4px; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .t-sub { font-size: 13px; color: #64748b; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .t-meta { display: flex; justify-content: space-between; margin-top: 15px; padding-top: 10px; border-top: 1px solid #f1f5f9; font-size: 11px; color: #94a3b8; font-weight: 600; }
    .st-green { color: var(--grn) !important; font-weight: 800; font-size: 11px; }
    .t-rem { font-size: 11px; color: #666; margin-top: 8px; font-style: italic; border-top: 1px dashed #eee; padding-top: 5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    /* PAGINATION */
    .pagination { display: flex; justify-content: center; align-items: center; gap: 5px; margin-top: 10px; flex-wrap: wrap; }
    .pg-btn { border: 1px solid #cbd5e1; background: white; color: #334155; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600; transition: 0.1s; }
    .pg-btn:hover { border-color: var(--p); color: var(--p); }
    .pg-btn.active { background: var(--p); color: white; border-color: var(--p); }
    .pg-dots { color: #94a3b8; font-weight: bold; padding: 0 5px; }

    /* MODAL */
    .ovl { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15,23,42,0.6); backdrop-filter: blur(2px); z-index: 9999; display: none; justify-content: center; align-items: center; }
    .mod { background: white; width: 95%; max-width: 800px; border-radius: 12px; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); animation: pop 0.2s ease; display: flex; flex-direction: column; max-height: 85vh; }
    @keyframes pop { from { transform: scale(0.95); opacity: 0; } to { transform: scale(1); opacity: 1; } }
    .mod.red-theme .m-hd { background: #fef2f2; border-bottom: 1px solid #fecaca; }
    .mod.red-theme h3 { color: #991b1b; }
    .mod.red-theme .bx-op { background: #dc2626; color: white; }
    .m-hd { padding: 15px 20px; background: white; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
    .m-bd { padding: 20px; overflow-y: auto; }
    .hd-acts { display: flex; gap: 15px; align-items: center; }
    .ico-btn { border: none; background: none; cursor: pointer; font-size: 18px; color: #64748b; padding: 0; display: flex; align-items: center; transition: 0.2s; }
    .ico-btn:hover { color: #0f172a; transform: scale(1.1); }
    .btn-xs { padding: 6px 12px; font-size: 11px; border-radius: 4px; border: none; font-weight: 700; cursor: pointer; text-transform: uppercase; }
    .bx-op { background: var(--p); color: white; } .bx-rt { background: #ef4444; color: white; }
    
    /* TIMELINE */
    .vt { padding-left: 10px; margin-top: 15px; }
    .vt-item { position: relative; padding-left: 25px; padding-bottom: 25px; border-left: 2px solid #e2e8f0; }
    .vt-item:last-child { border-left: none; padding-bottom: 0; }
    .vt-dot { position: absolute; left: -6px; top: 0; width: 10px; height: 10px; border-radius: 50%; background: var(--p); border: 2px solid white; box-shadow: 0 0 0 1px var(--p); }
    .vt-dot.start { background: #0f172a; box-shadow: 0 0 0 1px #0f172a; }
    .vt-head { font-weight: 700; color: #333; font-size: 13px; }
    .vt-sub { font-size: 11px; color: #94a3b8; margin-top: 2px; }
    .vt-bids { font-family: monospace; font-size: 11px; color: #2563eb; margin-top: 4px; background: #eff6ff; padding: 4px; border-radius: 4px; display: inline-block; word-break: break-all; }

    /* EXPORT MODAL */
    .exp-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 20px; }
    .exp-btn { padding: 12px; border: 1px solid #cbd5e1; background: #f8fafc; border-radius: 6px; cursor: pointer; font-weight: 600; color: #475569; font-size: 13px; }
    .exp-btn:hover { border-color: var(--p); color: var(--p); background: white; }
    .d-inputs { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
    
    /* RADIO */
    .rd-grp { display:flex; flex-direction:column; gap:8px; margin-bottom:15px; }
    .rd-grp label { display:flex; align-items:center; gap:8px; font-weight:500; color:#333; font-size:14px; text-transform:none; }

    @media print { .no-print, .card, .filters, .tabs, .stats-bar { display: none; } }
</style>

<div class="wrap">
    <div class="head no-print">
        <div><div class="title">Sakthi<span>Fabrics</span></div><div class="sub-ti">Inventory Management</div></div>
        <button class="ico-btn" style="background:#e2e8f0; width:40px; height:40px; border-radius:50%; justify-content:center;" onclick="openExp()" title="Export to Excel">
            <span class="material-symbols-outlined">download</span>
        </button>
    </div>

    <div class="stats-bar no-print">
        <div class="stat-box" style="cursor:default">
            <div class="stat-ico" style="background:#dcfce7; color:#15803d;"><span class="material-symbols-outlined">inventory_2</span></div>
            <div class="stat-info"><div class="stat-l">Godown Stock</div><div class="stat-n"><?php echo intval($s_stats->godown); ?></div></div>
        </div>
        <div class="stat-box" onclick="showStatHistory('arrived')">
            <div class="stat-ico" style="background:#e0f2fe; color:#0284c7;"><span class="material-symbols-outlined">local_shipping</span></div>
            <div class="stat-info"><div class="stat-l">Arrived Today</div><div class="stat-n"><?php echo intval($s_stats->arr_today); ?></div></div>
        </div>
        <div class="stat-box" onclick="showStatHistory('opened')">
            <div class="stat-ico" style="background:#f1f5f9; color:#475569;"><span class="material-symbols-outlined">cut</span></div>
            <div class="stat-info"><div class="stat-l">Opened Today</div><div class="stat-n"><?php echo intval($s_stats->op_today); ?></div></div>
        </div>
        <div class="stat-box" onclick="showStatHistory('ordered')">
            <div class="stat-ico" style="background:#fef3c7; color:#d97706;"><span class="material-symbols-outlined">assignment</span></div>
            <div class="stat-info"><div class="stat-l">Orders Placed</div><div class="stat-n"><?php echo intval($o_stats->ord_today); ?></div></div>
        </div>
        <div class="stat-box" onclick="showStatHistory('returned')">
            <div class="stat-ico" style="background:#fee2e2; color:#dc2626;"><span class="material-symbols-outlined">keyboard_return</span></div>
            <div class="stat-info"><div class="stat-l">Returns</div><div class="stat-n"><?php echo intval($s_stats->ret_today); ?></div></div>
        </div>
    </div>

    <div class="tabs no-print">
        <button class="tab active" onclick="goTab('stock', this)">Live Stock</button>
        <button class="tab" onclick="goTab('orders', this)">Orders</button>
        <button class="tab" onclick="goTab('history', this)">History</button>
    </div>
    
    <div id="tab-stock" class="box">
        <div class="card card-st no-print">
            <h3 style="margin-top:0; border-bottom:1px solid #bbf7d0; padding-bottom:15px; margin-bottom:20px; font-size:16px; color:#14532d;">Stock Entry</h3>
            <form id="frm_st">
                <div class="stock-grid">
                    <div class="d-2 f-rec"><label>Received On</label><input type="date" name="received_date" value="<?php echo date('Y-m-d'); ?>"></div>
                    <div class="d-2 f-inv"><label>Invoice No.</label><input name="invoice_no" placeholder="INV..." autocomplete="off"></div>
                    
                    <div class="d-4 f-pty sbm-wrap">
                        <label>Party Name</label>
                        <input name="party_name" class="sbm-lookup" data-type="party" autocomplete="off" placeholder="Type to search...">
                        <div class="sbm-suggestions"></div>
                    </div>
                    
                    <div class="d-2 f-idt"><label>Invoice Date</label><input type="date" name="invoice_date"></div>
                    <div class="d-2 f-bnd"><label>Bundles</label><select name="num_bundles"><?php for($i=1;$i<=30;$i++)echo "<option>$i</option>";?></select></div>

                    <div class="d-3 f-trp sbm-wrap">
                        <label>Transporter</label>
                        <input name="transporter" class="sbm-lookup" data-type="transporter" autocomplete="off" placeholder="Type to search...">
                        <div class="sbm-suggestions"></div>
                    </div>
                    <div class="d-3 f-lr"><label>LR/Way Bill No.</label><input name="lr_number"></div>
                    <div class="d-3 f-itm sbm-wrap">
                        <label>Item</label>
                        <input name="item_name" class="sbm-lookup" data-type="item" autocomplete="off" placeholder="Type to search...">
                        <div class="sbm-suggestions"></div>
                    </div>
                    <div class="d-3 f-rem"><label>Remarks</label><input name="remarks" placeholder="Optional..."></div>

                    <div class="d-12 f-btn btn-row">
                        <button type="button" class="btn" onclick="saveStock()">Save Stock Entry</button>
                        <button type="button" class="btn btn-clr" onclick="document.getElementById('frm_st').reset()">Clear</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="filters no-print">
            <input id="fs_txt" class="f-in f-search" placeholder="Search All (Item, Party, ID)..." onkeyup="filt('stock')">
            <input type="date" id="fs_d1" class="f-in" onchange="filt('stock')">
            <input type="date" id="fs_d2" class="f-in" onchange="filt('stock')">
            <select id="fs_sort" class="f-in" onchange="filt('stock')">
                <option value="desc">Newest First</option>
                <option value="asc">Oldest First</option>
            </select>
        </div>

        <div class="grid" id="gr_stock"></div>
        <div class="pagination" id="pg_stock"></div>
    </div>

    <div id="tab-orders" class="box" style="display:none">
        <div class="sub-tabs">
            <button class="st-btn active" onclick="switchOrd('place', this)">Place Order</button>
            <button class="st-btn red-tab" onclick="switchOrd('return', this)">Return Order</button>
        </div>

        <div id="view-place" class="ord-view">
            <div class="card card-ord no-print">
                <h3 style="margin-top:0; border-bottom:1px solid #bbf7d0; padding-bottom:15px; margin-bottom:20px; font-size:16px; color:#14532d;">Place Order</h3>
                <form id="frm_ord_place">
                    <input type="hidden" name="order_type" value="place">
                    <div class="stock-grid">
                        <div class="d-3 o-itm sbm-wrap">
                            <label style="color:#14532d">Item</label>
                            <input name="item_name" class="sbm-lookup" data-type="item" autocomplete="off" placeholder="Type to search...">
                            <div class="sbm-suggestions"></div>
                        </div>
                        
                        <div class="d-3 o-pty sbm-wrap">
                            <label style="color:#14532d">Party</label>
                            <input name="party_name" class="sbm-lookup" data-type="party" autocomplete="off" placeholder="Type to search...">
                            <div class="sbm-suggestions"></div>
                        </div>
                        
                        <div class="d-3 o-bnd"><label style="color:#14532d">Bundles</label><select name="num_bundles"><?php for($i=1;$i<=100;$i++)echo "<option>$i</option>";?></select></div>
                        <div class="d-3 o-by"><label style="color:#14532d">By</label><select name="ordered_by" onchange="addP(this)"><?php foreach($people as $p)echo"<option>$p</option>";?><option value="new">+ New</option></select></div>
                        
                        <div class="d-12 o-rem"><label style="color:#14532d">Remarks</label><input name="remarks" placeholder="Order notes..."></div>
                        <div class="d-12 o-btn btn-row one-col">
                            <button type="button" class="btn" style="width:100%" onclick="saveOrd('place')">Place Order</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div id="view-return" class="ord-view" style="display:none">
            <div class="card card-ord no-print" style="border-color:#fca5a5; background:#fef2f2;">
                <h3 style="margin-top:0; border-bottom:1px solid #fca5a5; padding-bottom:15px; margin-bottom:20px; font-size:16px; color:#991b1b;">Return Order</h3>
                <form id="frm_ord_return">
                    <input type="hidden" name="order_type" value="return">
                    <div class="stock-grid">
                        <div class="d-2 r-inv"><label style="color:#991b1b">Invoice No.</label><input name="invoice_no"></div>
                        <div class="d-4 r-pty sbm-wrap">
                            <label style="color:#991b1b">Party Name</label>
                            <input name="party_name" class="sbm-lookup" data-type="party" autocomplete="off" placeholder="Type to search...">
                            <div class="sbm-suggestions"></div>
                        </div>
                        
                        <div class="d-4 r-trp sbm-wrap">
                            <label style="color:#991b1b">Transporter</label>
                            <input name="transporter" class="sbm-lookup" data-type="transporter" autocomplete="off" placeholder="Type to search...">
                            <div class="sbm-suggestions"></div>
                        </div>
                        <div class="d-2 r-bnd"><label style="color:#991b1b">Bundles</label><select name="num_bundles"><?php for($i=1;$i<=100;$i++)echo "<option>$i</option>";?></select></div>
                        
                        <div class="d-3 r-itm sbm-wrap">
                            <label style="color:#991b1b">Item</label>
                            <input name="item_name" class="sbm-lookup" data-type="item" autocomplete="off" placeholder="Type to search...">
                            <div class="sbm-suggestions"></div>
                        </div>
                        <div class="d-3 r-lr"><label style="color:#991b1b">LR/Way Bill</label><input name="lr_number"></div>
                        
                        <div class="d-3 r-rem"><label style="color:#991b1b">Remarks</label><input name="remarks" placeholder="Return notes..."></div>
                        <div class="d-3 r-btn btn-row one-col">
                            <button type="button" class="btn bx-rt" style="width:100%" onclick="saveOrd('return')">Place Return Order</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="filters no-print">
            <input id="fo_txt" class="f-in f-search" placeholder="Search Orders..." onkeyup="filt('orders')">
            <input type="date" id="fo_d1" class="f-in" onchange="filt('orders')">
            <input type="date" id="fo_d2" class="f-in" onchange="filt('orders')">
            <select id="fo_who" class="f-in" onchange="filt('orders')"><option value="All">All People</option><?php foreach($people as $p)echo"<option>$p</option>";?></select>
        </div>
        <div class="grid" id="gr_orders"></div>
        <div class="pagination" id="pg_orders"></div>
    </div>

    <div id="tab-history" class="box" style="display:none">
        <div class="filters no-print">
            <input id="fh_txt" class="f-in f-search" placeholder="Search History..." onkeyup="filt('history')">
            <input type="date" id="fh_d1" class="f-in" onchange="filt('history')">
            <input type="date" id="fh_d2" class="f-in" onchange="filt('history')">
            <select id="fh_type" class="f-in" onchange="filt('history')"><option value="All">All</option><option>Opened</option><option>Returned</option><option>Deleted</option></select>
        </div>
        <div class="grid" id="gr_history"></div>
        <div class="pagination" id="pg_history"></div>
    </div>
</div>

<div class="ovl" id="mod"><div class="mod"><div class="m-hd" id="m_head"></div><div class="m-bd" id="m_con"></div></div></div>
<div class="ovl" id="cnf"><div class="mod" style="max-width:350px;text-align:center;padding:30px;"><h3 style="margin-top:0" id="c_h">Confirm Action</h3><div id="c_t" style="margin-bottom:20px;font-weight:600;color:#333;"></div><div style="display:flex;gap:10px;"><button class="btn-xs" style="flex:1;background:#f1f5f9;padding:12px;color:#333" onclick="closeM(true)">Cancel</button><button class="btn-xs bx-op" style="flex:1;padding:12px" id="c_y">Confirm</button></div></div></div>

<div class="ovl" id="del_mod">
    <div class="mod" style="max-width:400px;text-align:left;padding:25px;">
        <h3 style="margin-top:0;color:#dc2626;border-bottom:1px solid #fecaca;padding-bottom:10px">Delete Entry?</h3>
        <p style="font-size:13px;color:#64748b;margin-bottom:15px">Why are you deleting this entry?</p>
        <form id="del_frm">
            <div class="rd-grp">
                <label><input type="radio" name="reason" value="Wrong Entry" checked onclick="togOth(false)"> Wrong Entry</label>
                <label><input type="radio" name="reason" value="Duplicate Entry" onclick="togOth(false)"> Duplicate Entry</label>
                <label><input type="radio" name="reason" value="Others" onclick="togOth(true)"> Others</label>
            </div>
            <input id="del_oth" name="other_reason" placeholder="Type reason..." style="display:none;width:100%;margin-bottom:15px">
            <div style="display:flex;gap:10px;justify-content:flex-end">
                <button type="button" class="btn-xs" style="background:#f1f5f9;color:#333;padding:10px 20px" onclick="closeM(true)">Cancel</button>
                <button type="button" class="btn-xs bx-rt" style="padding:10px 20px" onclick="doDel()">DELETE</button>
            </div>
        </form>
    </div>
</div>

<div class="ovl" id="note_mod">
    <div class="mod" style="max-width:400px;text-align:left;padding:25px;">
        <h3 style="margin-top:0;margin-bottom:15px;font-size:16px;">Edit Note</h3>
        <textarea id="note_txt" placeholder="Enter note here..."></textarea>
        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:15px;">
             <button type="button" class="btn-xs" style="background:#f1f5f9;color:#333;padding:10px 20px" onclick="closeM(true)">Cancel</button>
             <button type="button" class="btn-xs bx-op" style="padding:10px 20px" onclick="saveNote()">Save</button>
        </div>
    </div>
</div>

<div class="ovl" id="exp_mod">
    <div class="mod" style="max-width:450px;">
        <div class="m-hd"><h3 style="margin:0">Export to Excel</h3><button onclick="closeExp()" class="ico-btn"><span class="material-symbols-outlined">close</span></button></div>
        <div class="m-bd">
            <div style="color:#64748b;font-size:12px;margin-bottom:10px;font-weight:600">QUICK SELECT</div>
            <div class="exp-grid">
                <button class="exp-btn" onclick="setExp(1)">Last Month</button>
                <button class="exp-btn" onclick="setExp(3)">Last 3 Months</button>
                <button class="exp-btn" onclick="setExp(6)">Last 6 Months</button>
            </div>
            <div style="color:#64748b;font-size:12px;margin-bottom:10px;font-weight:600">DATE RANGE</div>
            <div class="d-inputs">
                <div><label>From</label><input type="date" id="ex_from"></div>
                <div><label>To</label><input type="date" id="ex_to" value="<?php echo date('Y-m-d'); ?>"></div>
            </div>
            <button class="btn" style="margin-top:10px;width:100%" onclick="doExp()">DOWNLOAD EXCEL</button>
        </div>
    </div>
</div>

<script>
var currOrdType = 'place';

function goTab(id, b) { 
    document.querySelectorAll('.box').forEach(e=>e.style.display='none'); 
    document.getElementById('tab-'+id).style.display='block'; 
    document.querySelectorAll('.tab').forEach(e=>e.classList.remove('active')); 
    b.classList.add('active'); 
    
    // Reset Grid Load logic
    if(id == 'orders') loadGrid('orders', 1);
    else loadGrid(id, 1);
}

function switchOrd(type, btn) {
    currOrdType = type;
    document.querySelectorAll('.ord-view').forEach(e=>e.style.display='none');
    document.getElementById('view-'+type).style.display='block';
    document.querySelectorAll('.st-btn').forEach(e=>e.classList.remove('active'));
    btn.classList.add('active');
    loadGrid('orders', 1);
}

function addP(s) { if(s.value=='new'){ var n=prompt("Name:"); if(n){var o=document.createElement('option');o.text=n;s.add(o,s.options[s.length-1]);s.value=n;}}}

// MODAL HANDLING
function closeM(force=false) { 
    if(force) {
        document.getElementById('cnf').style.display='none';
        document.getElementById('note_mod').style.display='none';
        document.getElementById('del_mod').style.display='none';
    } else {
        document.getElementById('mod').style.display='none'; 
        document.body.classList.remove('modal-open');
    }
}

function ask(msg, cb, isRed) { 
    var m = document.querySelector('#cnf .mod'); m.classList.remove('red-theme');
    document.getElementById('c_h').innerText = isRed ? "Confirm Action" : "Confirm Action";
    
    if(isRed) {
        if(msg.includes("Return") || msg.includes("return")) document.getElementById('c_h').innerText = "Return?";
        else if(msg.includes("Delete") || msg.includes("DELETE")) document.getElementById('c_h').innerText = "Delete?"; 
        
        m.classList.add('red-theme');
    }
    
    document.getElementById('c_t').innerText=msg; 
    
    var btnTxt = "CONFIRM";
    if(msg.includes("Delete") || msg.includes("DELETE")) btnTxt = "DELETE";
    else if(msg.includes("return") || msg.includes("Return")) btnTxt = "RETURN";
    
    document.getElementById('c_y').innerText= btnTxt;
    document.getElementById('c_y').onclick=function(){cb(); closeM(true);}; 
    document.getElementById('cnf').style.display='flex'; 
}

// EXPORT LOGIC
function openExp() { document.getElementById('exp_mod').style.display='flex'; document.body.classList.add('modal-open'); }
function closeExp() { document.getElementById('exp_mod').style.display='none'; document.body.classList.remove('modal-open'); }
function setExp(m) {
    var d = new Date(); d.setMonth(d.getMonth() - m); d.setDate(1);
    document.getElementById('ex_from').value = d.toISOString().split('T')[0];
    document.getElementById('ex_to').value = new Date().toISOString().split('T')[0];
}
function doExp() {
    var f = document.getElementById('ex_from').value;
    var t = document.getElementById('ex_to').value;
    if(!f || !t) return alert("Select Date Range");
    window.location.href = ajaxurl + '?action=sbm_export_excel&from='+f+'&to='+t;
    closeExp();
}

var timers = {};
function filt(type) {
    clearTimeout(timers[type]);
    timers[type] = setTimeout(function() {
        loadGrid(type, 1);
    }, 400); 
}

function loadGrid(type, page) {
    var gridId = 'gr_' + type;
    var pgId = 'pg_' + type;
    document.getElementById(gridId).innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:#94a3b8">Loading...</div>';

    var data = { action: 'sbm_get_grid_data', grid_type: type, page: page };

    if(type == 'stock') {
        data.search = document.getElementById('fs_txt').value;
        data.d1 = document.getElementById('fs_d1').value;
        data.d2 = document.getElementById('fs_d2').value;
        data.sort = document.getElementById('fs_sort').value;
    } else if(type == 'orders') {
        data.search = document.getElementById('fo_txt').value;
        data.d1 = document.getElementById('fo_d1').value;
        data.d2 = document.getElementById('fo_d2').value;
        data.filter_opt = document.getElementById('fo_who').value;
        data.order_sub_type = currOrdType;
    } else if(type == 'history') {
        data.search = document.getElementById('fh_txt').value;
        data.d1 = document.getElementById('fh_d1').value;
        data.d2 = document.getElementById('fh_d2').value;
        data.filter_opt = document.getElementById('fh_type').value;
    }

    jQuery.post(ajaxurl, data, function(res) {
        if(!res.success) { document.getElementById(gridId).innerHTML = 'Error'; return; }
        
        var rows = res.data.rows;
        var html = '';
        
        if(rows.length === 0) {
            html = '<div style="grid-column:1/-1;text-align:center;padding:40px;color:#94a3b8">No records found.</div>';
        } else {
            rows.forEach(r => {
                var remMatch = '';
                // Search match display logic
                if(data.search) {
                    var s = data.search.toLowerCase();
                    if(r.remarks && r.remarks.toLowerCase().includes(s)) remMatch = `<div class="t-rem">Matches remark: "${r.remarks}"</div>`;
                    else if(r.bundle_note && r.bundle_note.toLowerCase().includes(s)) remMatch = `<div class="t-rem">Matches note: "${r.bundle_note}"</div>`;
                }

                if(type === 'stock') {
                    var details = r.details || [];
                    var total = details.length;
                    var bid = (total > 1) ? r.min_bid + ' - ' + r.max_bid : r.min_bid;
                    var json = JSON.stringify(details).replace(/'/g, "&apos;").replace(/"/g, "&quot;");
                    var rec = new Date(r.received_date).toLocaleDateString('en-GB');

                    html += `
                    <div class='tile item' onclick='popGrp(this, false)'>
                        <div class='h-dat' style='display:none'>${json}</div>
                        <div class='t-head'><span class='bid'>${bid}</span><span class='st-green'>In Stock (${total})</span></div>
                        <div class='t-body'><div class='t-main'>${r.party_name}</div><div class='t-sub'>${r.item_name}</div>${remMatch}<div class='t-meta'><span>Inv: <b>${r.invoice_no}</b></span><span>Received: ${rec}</span></div></div>
                    </div>`;
                } else if(type === 'orders') {
                    var closed = r.is_closed == 1;
                    var st = (closed) ? ['Closed','gray'] : ( (r.status=='Completed') ? ['Completed','green'] : ['Pending','orange'] );
                    var date_display = new Date(r.order_date).toLocaleDateString('en-GB') + ' ' + new Date(r.order_date).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
                    
                    var isRet = (currOrdType == 'return');
                    var subTxt = isRet ? `Inv: ${r.invoice_no || '-'}` : `By: ${r.ordered_by}`;
                    
                    if(isRet) {
                        st = ['', '']; 
                        date_display = `<span style='color:#dc2626;font-weight:900;display:block;font-size:10px;line-height:1'>RETURN</span>` + date_display;
                    }
                    
                    var clk = isRet ? `popRet(${JSON.stringify(r).replace(/'/g, "&apos;").replace(/"/g, "&quot;")})` : `loadTimeline(${r.id})`;

                    html += `
                    <div class='tile ord' onclick='${clk}'>
                        <div class='t-head'>
                            <span class='bid h'>ORD-${r.id}</span>
                            <span style='color:${st[1]};font-weight:700;font-size:11px;text-align:right'>${st[0]} <span style='color:#94a3b8;font-weight:500'>${date_display}</span></span>
                        </div>
                        <div class='t-body'><div class='t-main'>${r.party_name}</div><div class='t-sub'>${r.item_name}</div>${remMatch}<div class='t-meta'><span>Bundles: ${r.num_bundles}</span><span>${subTxt}</span></div></div>
                    </div>`;
                } else if(type === 'history') {
                    var details = r.details || [];
                    var total = details.length;
                    var bid = (total > 1) ? details[0].bundle_id + ' - ' + details[total-1].bundle_id : details[0].bundle_id;
                    var op_c = 0; var ret_c = 0; var del_c = 0;
                    details.forEach(d => { 
                        if(d.status == 'Opened') op_c++; 
                        if(d.status == 'Returned') ret_c++;
                        if(d.status == 'Deleted') del_c++;
                    });
                    
                    var status_label = [];
                    if(op_c > 0) status_label.push("Opened ("+op_c+")");
                    if(ret_c > 0) status_label.push("<span style='color:red'>Returned ("+ret_c+")</span>");
                    if(del_c > 0) status_label.push("<span style='color:red;font-weight:900'>DELETED ("+del_c+")</span>");
                    if(status_label.length === 0) status_label.push("History");
                    
                    var json = JSON.stringify(details).replace(/'/g, "&apos;").replace(/"/g, "&quot;");
                    var rec = new Date(r.received_date).toLocaleDateString('en-GB');

                    html += `
                    <div class='tile h-item' onclick='popGrp(this, true)'>
                        <div class='h-dat' style='display:none'>${json}</div>
                        <div class='t-head'><span class='bid h'>${bid}</span><span style='color:#64748b;font-weight:700;font-size:11px'>${status_label.join(', ')}</span></div>
                        <div class='t-body'><div class='t-main'>${r.party_name}</div><div class='t-sub'>${r.item_name} (${total})</div>${remMatch}<div class='t-meta'><span>Inv: ${r.invoice_no}</span><span>Received: ${rec}</span></div></div>
                    </div>`;
                }
            });
        }
        document.getElementById(gridId).innerHTML = html;
        renderPagination(page, Math.ceil(res.data.total / res.data.limit), pgId, type);
    });
}

function renderPagination(curr, total, targetId, type) {
    if(total <= 1) { document.getElementById(targetId).innerHTML = ''; return; }
    var html = '';
    if(curr > 1) html += `<button class="pg-btn" onclick="loadGrid('${type}', ${curr-1})"><< Pre</button>`;
    if (total <= 7) {
        for(var i=1; i<=total; i++) html += btn(i, curr, type);
    } else {
        if (curr < 5) {
            for(var i=1; i<=5; i++) html += btn(i, curr, type);
            html += `<span class="pg-dots">...</span>`;
            html += btn(total, curr, type);
        } else if (curr > total - 4) {
            html += btn(1, curr, type);
            html += `<span class="pg-dots">...</span>`;
            for(var i=total-4; i<=total; i++) html += btn(i, curr, type);
        } else {
            html += btn(1, curr, type);
            html += `<span class="pg-dots">...</span>`;
            html += btn(curr-1, curr, type);
            html += btn(curr, curr, type);
            html += btn(curr+1, curr, type);
            html += `<span class="pg-dots">...</span>`;
            html += btn(total, curr, type);
        }
    }
    if(curr < total) html += `<button class="pg-btn" onclick="loadGrid('${type}', ${curr+1})">Next >></button>`;
    document.getElementById(targetId).innerHTML = html;
}

function btn(num, curr, type) {
    var cls = (num === curr) ? 'pg-btn active' : 'pg-btn';
    return `<button class="${cls}" onclick="loadGrid('${type}', ${num})">${num}</button>`;
}

// RETURN ORDER DETAILS POPUP
function popRet(r) {
    document.getElementById('m_head').innerHTML = `
        <h3 style="margin:0;font-size:18px;display:flex;align-items:center;gap:10px">${r.party_name} <span style="font-weight:400;font-size:14px;color:#dc2626">(RETURN ORDER)</span></h3>
        <div class="hd-acts">
            <button onclick="togEd()" class="ico-btn" title="Edit Metadata"><span class="material-symbols-outlined">edit</span></button>
            <button onclick="delOrd(${r.id})" class="ico-btn" style="color:#dc2626" title="Delete"><span class="material-symbols-outlined">delete</span></button>
            <button onclick="closeM()" class="ico-btn"><span class="material-symbols-outlined">close</span></button>
        </div>
    `;

    var date = new Date(r.order_date).toLocaleDateString('en-GB');
    
    var html = `
        <div style="display:flex; justify-content:space-between; color:#64748b; margin-bottom:15px; font-weight:600; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
            <span>${r.item_name}</span>
            <span style="font-size:12px; color:#333;">Date: ${date}</span>
        </div>
        
        <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:10px; background:#fef2f2; padding:15px; border-radius:8px; border:1px solid #fecaca; margin-bottom:20px;">
            <div><span class='p-lbl'>Invoice</span><span class='p-val'>${r.invoice_no || '-'}</span></div>
            <div><span class='p-lbl'>Bundles</span><span class='p-val'>${r.num_bundles}</span></div>
            <div><span class='p-lbl'>Transport</span><span class='p-val'>${r.transporter || '-'}</span></div>
            <div><span class='p-lbl'>LR/Way Bill</span><span class='p-val'>${r.lr_number || '-'}</span></div>
            <div style="grid-column:span 2"><span class='p-lbl'>Remarks</span><span class='p-val'>${r.remarks || '-'}</span></div>
        </div>
        
        <div id="ed_box" style="display:none; margin-bottom:20px; background:#fff; padding:15px; border-radius:10px; border:1px solid #bdbebf;">
            <div class="stock-grid" style="gap:10px; align-items:end;">
                <div class="d-6 m-span-6 sbm-wrap"><label>Invoice No.</label><input id="e_inv" value="${r.invoice_no || ''}"></div>
                <div class="d-6 m-span-6 sbm-wrap"><label>Party Name</label><input id="e_pty" class="sbm-lookup" data-type="party" value="${r.party_name}">
                <div class="sbm-suggestions"></div></div>
                
                <div class="d-4 m-span-6 sbm-wrap"><label>Transporter</label><input id="e_trp" class="sbm-lookup" data-type="transporter" value="${r.transporter || ''}">
                <div class="sbm-suggestions"></div></div>
                <div class="d-4 m-span-6 sbm-wrap"><label>LR Number</label><input id="e_lr" value="${r.lr_number || ''}"></div>
                
                <div class="d-4 m-span-6 sbm-wrap"><label>Item</label><input id="e_itm" class="sbm-lookup" data-type="item" value="${r.item_name}">
                <div class="sbm-suggestions"></div></div>
                <div class="d-4 m-span-6 sbm-wrap"><label>Bundles</label><input id="e_cnt" value="${r.num_bundles}"></div>
                <div class="d-8 m-span-6 sbm-wrap"><label>Remarks</label><input id="e_rem" value="${r.remarks || ''}"></div>
                
                <div class="d-12 m-span-6"><button class="btn-xs bx-op" style="width:100%; height:42px; font-size:14px;" onclick="saveOrdEd(${r.id})">Save Changes</button></div>
            </div>
        </div>
    `;
    
    document.getElementById('m_con').innerHTML = html;
    document.getElementById('mod').style.display = 'flex';
    document.body.classList.add('modal-open');
    initPopupAutocomplete();
}

// LIVE STOCK DETAILS POPUP
var delIds = ""; 
var noteId = 0; 

function popGrp(el, isHist) {
    var data = JSON.parse(el.querySelector('.h-dat').innerText);
    var f = data[0]; 
    var mod = document.querySelector('#mod .mod'); mod.classList.remove('red-theme');
    
    var anyActionTaken = data.some(d => d.status !== 'In Stock');
    var editBtn = (!anyActionTaken && !isHist) 
        ? `<button onclick="togEd()" class="ico-btn" title="Edit Metadata"><span class="material-symbols-outlined">edit</span></button>` : '';
        
    var delBtn = (!anyActionTaken && !isHist)
        ? `<button onclick="openDel('${data.map(d=>d.id).join(',')}')" class="ico-btn" style="color:#dc2626" title="Delete Entry"><span class="material-symbols-outlined">delete</span></button>` : '';
    
    document.getElementById('m_head').innerHTML = `
        <h3 style="margin:0;font-size:18px;display:flex;align-items:center;gap:10px">${f.party_name} <span style="font-weight:400;font-size:14px;color:#64748b">(${data.length})</span></h3>
        <div class="hd-acts">${delBtn} ${editBtn}<button onclick="closeM()" class="ico-btn"><span class="material-symbols-outlined">close</span></button></div>
    `;

    var rDate = new Date(f.received_date).toLocaleDateString('en-GB');
    var iDate = f.invoice_date ? new Date(f.invoice_date).toLocaleDateString('en-GB') : '-';
    var lr = f.lr_number ? f.lr_number : '';
    var tr = f.transporter ? f.transporter : '';
    var rm = f.remarks ? f.remarks : '-';
    var actHead = !isHist ? '<th style="text-align:right;padding:8px">Action</th>' : '';
    
    var html = `
        <div style="display:flex; justify-content:space-between; color:#64748b; margin-bottom:15px; font-weight:600; border-bottom:1px solid #f1f5f9; padding-bottom:10px;">
            <span>${f.item_name}</span>
            <span style="font-size:12px; color:#333;">Received On: ${rDate}</span>
        </div>
        
        <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:10px; background:#f8fafc; padding:15px; border-radius:8px; border:1px solid #e2e8f0; margin-bottom:20px;">
            <div><span class='p-lbl'>Invoice</span><span class='p-val'>${f.invoice_no}</span></div>
            <div><span class='p-lbl'>Inv Date</span><span class='p-val'>${iDate}</span></div>
            <div><span class='p-lbl'>Transport</span><span class='p-val'>${tr || '-'}</span></div>
            <div><span class='p-lbl'>LR/Way Bill</span><span class='p-val'>${lr || '-'}</span></div>
            <div style="grid-column:span 2"><span class='p-lbl'>Remarks</span><span class='p-val'>${rm}</span></div>
        </div>
        
        <div id="ed_box" style="display:none; margin-bottom:20px; background:#f0fdf4; padding:15px; border-radius:10px; border:1px solid #bbf7d0;">
            <div class="stock-grid" style="gap:10px; align-items:end;">
                <div class="d-6 m-span-3"><label>Invoice Date</label><input type="date" id="e_idt" value="${f.invoice_date}"></div>
                <div class="d-6 m-span-3"><label>Invoice Number</label><input id="e_inv" value="${f.invoice_no}"></div>
                <div class="d-6 m-span-3 sbm-wrap"><label>Party Name</label><input id="e_pty" class="sbm-lookup" data-type="party" value="${f.party_name}"><div class="sbm-suggestions"></div></div>
                <div class="d-6 m-span-3"><label>LR Number</label><input id="e_lr" value="${lr}"></div>
                <div class="d-4 m-span-2 sbm-wrap"><label>Transporter</label><input id="e_trp" class="sbm-lookup" data-type="transporter" value="${tr}"><div class="sbm-suggestions"></div></div>
                <div class="d-4 m-span-2"><label>Bundles</label><input id="e_cnt" value="${data.length}" readonly style="background:#e2e8f0;color:#64748b"></div>
                <div class="d-4 m-span-2 sbm-wrap"><label>Item</label><input id="e_itm" class="sbm-lookup" data-type="item" value="${f.item_name}"><div class="sbm-suggestions"></div></div>
                <div class="d-4 m-span-6"><label>Remarks</label><input id="e_rem" value="${f.remarks}"></div>
                <div class="d-8 m-span-6"><button class="btn-xs bx-op" style="width:100%; height:42px; font-size:14px;" onclick="saveEd(${f.id})">Save Changes</button></div>
            </div>
        </div>

        <h4 style="margin:0 0 10px 0; color:#333; font-size:13px; text-transform:uppercase;">Bundle List</h4>
        <div style="max-height:250px; overflow-y:auto; border:1px solid #e2e8f0; border-radius:6px;">
            <table class="b-tbl" style="width:100%;border-collapse:collapse;font-size:12px"><thead><tr style="border-bottom:1px solid #ddd"><th style="text-align:left;padding:8px">Bundle ID</th><th style="text-align:left;padding:8px">Status</th>${!isHist?'<th style="text-align:right;padding:8px">Action</th>':''}</tr></thead><tbody>
    `;
    data.forEach(d => {
        var act = ""; 
        var stTxt = ""; 
        var dtTxt = "";
        var col = "#333";
        var note = d.bundle_note ? d.bundle_note : '-';

        if(d.status === 'In Stock') {
            act = `<div class="act-wrap">
                <button class="btn-xs" style="background:#e2e8f0;color:#333;padding:4px 8px" onclick="addNote(${d.id}, '${d.bundle_note?d.bundle_note.replace(/'/g, "\\'") : ''}')" title="Edit Note"><span class="material-symbols-outlined" style="font-size:16px">edit_note</span></button>
                <button class="btn-xs bx-op" onclick="markOne(${d.id})">Open</button> 
                <button class="btn-xs bx-rt" onclick="markRet(${d.id})">Return</button>
            </div>`;
            stTxt = "In Stock";
            var t = new Date(d.created_at);
            dtTxt = `(${t.toLocaleDateString('en-GB')} ${t.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'})})`;
        } else {
            var t = new Date(d.opened_date);
            stTxt = d.status;
            dtTxt = `(${t.toLocaleDateString('en-GB')} ${t.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'})})`;
            if(d.status==='Returned') col = '#dc2626';
            else if(d.status==='Deleted') col = '#dc2626';
            else col = '#16a34a';
        }

        var delHtml = (d.status==='Deleted' && d.delete_reason) ? `<div style="font-size:10px;color:#dc2626;margin-top:2px;font-weight:bold">Reason: ${d.delete_reason}</div>` : '';
        var actCell = !isHist ? `<td class="b-act-cell" style="vertical-align:middle;text-align:right;border-bottom:1px solid #eee;padding:8px">${act}</td>` : '';
        var statusHtml = `<div class="b-st-cell"><span style="color:${col};font-weight:bold">${stTxt}</span> <span class="b-date" style="color:${col};font-size:11px;font-weight:400;opacity:0.7">${dtTxt}</span></div>`;
        var noteHtml = `<span style="color:#666;">${note}</span>`;
        
        html += `<tr><td style="padding:8px;border-bottom:1px solid #eee;vertical-align:middle"><b>${d.bundle_id}</b>${delHtml}</td><td style="border-bottom:1px solid #eee;padding:8px;vertical-align:middle">${statusHtml}</td><td style="border-bottom:1px solid #eee;padding:8px;vertical-align:middle">${noteHtml}</td>${actCell}</tr>`;
    });
    html += `</tbody></table></div>`;
    
    if(!isHist && !anyActionTaken) {
        var allIds = data.map(d=>d.id).join(',');
        html += `<div style="margin-top:20px; border-top:1px solid #eee; padding-top:15px;">
            <button class="btn-xs bx-op" style="width:100%; padding:12px;" onclick="markAll('${allIds}')">OPEN ALL</button>
        </div>`;
    }
    document.getElementById('m_con').innerHTML = html;
    document.getElementById('mod').style.display = 'flex';
    document.body.classList.add('modal-open');
    initPopupAutocomplete();
}

function initPopupAutocomplete() {
    // Only init inputs inside the popup that haven't been inited
    document.querySelector('#mod').querySelectorAll('.sbm-lookup').forEach(setupAutocomplete);
}

function addNote(id, old) {
    noteId = id;
    document.getElementById('note_txt').value = (old === 'null' || !old) ? '' : old;
    document.getElementById('note_mod').style.display = 'flex';
}

function saveNote() {
    var n = document.getElementById('note_txt').value;
    if(noteId) {
        jQuery.post(ajaxurl, {action:'sbm_update', type:'inv', id:noteId, note_update:'true', note:n}, function(res){
            if(res.success) location.reload(); 
        });
    }
}

// DELETE LOGIC
function openDel(ids) {
    delIds = ids;
    document.getElementById('del_frm').reset();
    togOth(false);
    document.getElementById('del_mod').style.display = 'flex';
}
function togOth(show) { document.getElementById('del_oth').style.display = show ? 'block' : 'none'; }
function doDel() {
    var form = new FormData(document.getElementById('del_frm'));
    form.append('action', 'sbm_update');
    form.append('type', 'inv');
    form.append('delete_batch', 'true');
    form.append('ids', delIds);
    
    jQuery.ajax({
        url: ajaxurl, type: 'POST', data: form, processData: false, contentType: false,
        success: function(res) { if(res.success) location.reload(); else alert('Error'); }
    });
}
function delOrd(id) {
    ask("Are you sure you want to DELETE this order?", ()=>{ 
        jQuery.post(ajaxurl, {action:'sbm_update', type:'ord', id:id, delete_order:'true'}, ()=>location.reload());
    }, true);
}

// ORDER TIMELINE & EDIT
function loadTimeline(id) {
    document.getElementById('m_head').innerHTML = '<h3 style="margin:0">Loading...</h3>';
    document.getElementById('m_con').innerHTML = '<div style="padding:20px;text-align:center">Loading...</div>';
    document.getElementById('mod').style.display = 'flex';
    document.body.classList.add('modal-open');
    var mod = document.querySelector('#mod .mod'); mod.classList.remove('red-theme');

    jQuery.post(ajaxurl, {action:'sbm_get_timeline', oid:id}, function(res) {
        if(!res.success) { document.getElementById('m_con').innerHTML = "Error"; return; }
        var d = res.data;
        
        var editBtn = (d.timeline.length === 0 && d.stats.status !== 'Completed') 
            ? `<button onclick="togOrdEd()" class="ico-btn" title="Edit Order"><span class="material-symbols-outlined">edit</span></button>` : '';
        
        var delBtn = `<button onclick="delOrd(${d.order.id})" class="ico-btn" style="color:#dc2626;margin-left:10px;" title="Delete Order"><span class="material-symbols-outlined">delete</span></button>`;
            
        document.getElementById('m_head').innerHTML = `
            <h3 style="margin:0;font-size:18px;display:flex;align-items:center;gap:10px">${d.order.party_name}</h3>
            <div class="hd-acts">${editBtn}${delBtn}<button onclick="closeM()" class="ico-btn"><span class="material-symbols-outlined">close</span></button></div>
        `;

        var ordDt = new Date(d.order.order_date).toLocaleString();
        
        var html = `
            <div style="font-weight:700; color:#333; font-size:14px; margin-bottom:10px">${d.order.item_name}</div>
            
            <div id="ord_ed_box" style="display:none; background:#f0fdf4; padding:15px; border-radius:8px; margin-bottom:15px; border:1px solid #bbf7d0;">
                <div class="stock-grid" style="gap:10px; margin-bottom:10px;">
                    <div class="d-12 m-span-6"><label>Party Name</label><input id="eo_pty" class="sbm-lookup" data-type="party" value="${d.order.party_name}"><div class="sbm-suggestions"></div></div>
                    
                    <div class="d-4 m-span-2"><label>Item</label><input id="eo_itm" class="sbm-lookup" data-type="item" value="${d.order.item_name}"><div class="sbm-suggestions"></div></div>
                    <div class="d-4 m-span-2"><label>Bundles</label><input type="number" id="eo_num" value="${d.order.num_bundles}"></div>
                    <div class="d-4 m-span-2"><label>Remarks</label><input id="eo_rem" value="${d.order.remarks}"></div>
                    
                    <div class="d-12 m-span-6"><button class="btn-xs bx-op" style="width:100%;padding:10px" onclick="saveOrdEd(${d.order.id})">Update Order</button></div>
                </div>
            </div>

            <div style="font-size:12px;color:#666;background:#f8fafc;padding:10px;border-radius:4px;margin-bottom:15px;">Note: ${d.order.remarks || 'No remarks'}</div>
            <div class="vt"><div class="vt-item"><div class="vt-dot start"></div><div class="vt-head">Order Placed: ${d.stats.ordered} Bundles</div><div class="vt-sub">${ordDt}</div></div>`;
        
        if(d.timeline.length == 0) html += `<div class="vt-item" style="border-left:none"><div style="font-size:12px;color:#999;padding:10px 0;">No new stock received since order time.</div></div>`;

        d.timeline.forEach(t => {
            var retTxt = (t.returned > 0) ? `<div class="vt-ret" style="color:#dc2626;font-size:11px;font-weight:700">${t.returned} Returned</div>` : '';
            var delTxt = (t.deleted > 0) ? `<div class="vt-ret" style="color:#dc2626;font-size:11px;font-weight:700">${t.deleted} Deleted</div>` : '';
            var rDate = new Date(t.date).toLocaleDateString('en-GB');
            var invTxt = `Inv: ${t.inv} | ${rDate}`;
            var bids = t.bids ? `<div class="vt-bids">${t.bids.join(', ')}</div>` : '';
            html += `<div class="vt-item"><div class="vt-dot excess"></div><div class="vt-head">Received: ${t.count} Bundles</div><div class="vt-sub">${invTxt}</div>${bids}${retTxt}${delTxt}</div>`;
        });
        
        html += `</div>`; 
        var col = d.stats.status==='Completed'?'green':'orange';
        if(d.stats.status==='Closed Manually') col='gray';
        if(d.stats.status==='Deleted') col='red';
        
        html += `<div style="background:#f1f5f9; padding:15px; border-radius:8px; margin-top:10px; text-align:center;"><div style="font-weight:800; color:${col}; font-size:16px; margin-bottom:5px;">${d.stats.status}</div><div style="font-size:12px; color:#64748b;">Received: <b>${d.stats.received}</b> / ${d.stats.ordered}</div></div>`;
        if(d.order.is_closed != 1 && d.stats.status !== 'Completed' && d.stats.status !== 'Deleted') {
            html += `<button class="btn-xs" style="width:100%; margin-top:15px; background:#e2e8f0; color:#333; padding:12px;" onclick="manClose(${d.order.id})">Manual Close</button>`;
        }
        document.getElementById('m_con').innerHTML = html;
        if(d.stats.status === 'Completed' && d.order.status !== 'Completed') location.reload();
        
        // Init autocomplete for editable fields if opened
        initPopupAutocomplete();
    });
}

function togOrdEd() { var b = document.getElementById('ord_ed_box'); b.style.display = (b.style.display==='none') ? 'block' : 'none'; }
function togEd() { var b = document.getElementById('ed_box'); b.style.display = (b.style.display==='none') ? 'block' : 'none'; }

function saveOrdEd(id) {
    var d = { 
        action:'sbm_update', type:'ord', id:id, 
        pty:document.getElementById( document.getElementById('e_pty') ? 'e_pty' : 'eo_pty' ).value, 
        itm:document.getElementById( document.getElementById('e_itm') ? 'e_itm' : 'eo_itm' ).value, 
        num:document.getElementById( document.getElementById('e_cnt') ? 'e_cnt' : 'eo_num' ).value, 
        rem:document.getElementById( document.getElementById('e_rem') ? 'e_rem' : 'eo_rem' ).value 
    };
    
    if(document.getElementById('e_inv')) d.inv = document.getElementById('e_inv').value;
    if(document.getElementById('e_trp')) d.trp = document.getElementById('e_trp').value;
    if(document.getElementById('e_lr')) d.lr = document.getElementById('e_lr').value;

    jQuery.post(ajaxurl, d, ()=>location.reload());
}

function showStatHistory(type) {
    document.getElementById('m_head').innerHTML = `<h3 style="margin:0">Last 5 Days - ${type.charAt(0).toUpperCase() + type.slice(1)}</h3><button onclick="closeM()" class="ico-btn" style="margin-left:auto"><span class="material-symbols-outlined">close</span></button>`;
    document.getElementById('m_con').innerHTML = '<div style="text-align:center;padding:20px">Loading...</div>';
    document.getElementById('mod').style.display = 'flex';
    document.body.classList.add('modal-open');
    var mod = document.querySelector('#mod .mod'); mod.classList.remove('red-theme');

    jQuery.post(ajaxurl, {action:'sbm_get_stats_history', metric:type}, function(res) {
        if(!res.success) { document.getElementById('m_con').innerHTML = "Error"; return; }
        var html = `<table class="b-tbl" style="width:100%;border-collapse:collapse;"><thead><tr><th style="text-align:left">Date</th><th style="text-align:right">Count</th></tr></thead><tbody>`;
        res.data.forEach(r => { html += `<tr><td style="padding:10px;border-bottom:1px solid #eee">${r.date}</td><td style="padding:10px;text-align:right;border-bottom:1px solid #eee;font-weight:bold">${r.count}</td></tr>`; });
        html += `</tbody></table>`;
        document.getElementById('m_con').innerHTML = html;
    });
}

function saveStock() { var fd = new FormData(document.getElementById('frm_st')); if(!fd.get('invoice_no')) return alert("Missing Data"); ask("Save Stock Entry?", ()=>{ fd.append('action','sbm_save_stock'); jQuery.ajax({url:ajaxurl, type:'POST', data:fd, processData:false, contentType:false, success:function(res){ if(res.success) location.reload(); else if(res.data.type=='dup'){ if(confirm(res.data.msg)){fd.append('force','true'); jQuery.ajax({url:ajaxurl,type:'POST',data:fd,processData:false,contentType:false,success:()=>location.reload()})} } }}); }, false); }
function saveOrd(type='place', force=false) { 
    var formId = (type === 'return') ? 'frm_ord_return' : 'frm_ord_place';
    var fd=new FormData(document.getElementById(formId)); 
    fd.append('action','sbm_save_order'); 
    if(force) fd.append('force', 'true');

    if(!force && type === 'place') {
         ask("Place Order?", ()=>{ 
             jQuery.post(ajaxurl, Object.fromEntries(fd), function(res){ 
                 if(res.success) location.reload(); 
                 else if(res.data.type === 'dup_ord') {
                     ask(res.data.msg, () => saveOrd('place', true), false);
                 }
                 else alert("Error: "+res.data); 
             }); 
         }, false); 
    } else {
        var msg = (type === 'return') ? "Return? Do you want to place this return order?" : "Place Order?";
        var isRet = (type === 'return');
        if(type === 'return' && !force) {
             ask(msg, ()=>{ 
                 jQuery.post(ajaxurl, Object.fromEntries(fd), function(res){ 
                     if(res.success) location.reload(); else alert("Error: "+res.data); 
                 }); 
             }, isRet);
        } else {
             jQuery.post(ajaxurl, Object.fromEntries(fd), function(res){ 
                 if(res.success) location.reload(); else alert("Error: "+res.data); 
             });
        }
    }
}
function markOne(id) { ask("Open Bundle?", ()=>{ jQuery.post(ajaxurl, {action:'sbm_update', type:'inv', id:id, open:'true'}, ()=>location.reload()); }, false); }
function markRet(id) { ask("Return? are you sure want to return?", ()=>{ jQuery.post(ajaxurl, {action:'sbm_update', type:'inv', id:id, ret:'true'}, ()=>location.reload()); }, true); }
function markAll(ids) { ask("Open ALL?", ()=>{ var p=ids.split(',').map(id=>jQuery.post(ajaxurl,{action:'sbm_update',type:'inv',id:id,open:'true'})); Promise.all(p).then(()=>location.reload()); }, false); }
function saveEd(id) { var d = {action:'sbm_update', type:'inv', id:id, inv:document.getElementById('e_inv').value, pty:document.getElementById('e_pty').value, itm:document.getElementById('e_itm').value, trp:document.getElementById('e_trp').value, lr:document.getElementById('e_lr').value, idt:document.getElementById('e_idt').value, rem:document.getElementById('e_rem').value }; jQuery.post(ajaxurl, d, ()=>location.reload()); }
function manClose(id) { ask("Stop Tracking?", ()=>jQuery.post(ajaxurl,{action:'sbm_update',type:'ord',id:id,manual_close:'true'},()=>location.reload()), false); }

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.sbm-lookup').forEach(setupAutocomplete);
    loadGrid('stock', 1);
});

function setupAutocomplete(inp) {
    var box = inp.nextElementSibling;
    var type = inp.getAttribute('data-type');
    var timer;

    // Remove existing event listeners if any (by cloning)
    var newInp = inp.cloneNode(true);
    inp.parentNode.replaceChild(newInp, inp);
    inp = newInp;
    
    // Re-select box because cloning might have broken reference
    box = inp.nextElementSibling;

    inp.addEventListener('focus', function() {
        if(inp.value.length === 0) {
            jQuery.post(ajaxurl, {action: 'sbm_get_suggestions', mode: 'top', type: type}, function(res) {
                if(res.success && (res.data.top.length > 0 || res.data.rest.length > 0)) {
                    showSuggestions(res.data, box, inp, true);
                }
            });
        }
    });

    inp.addEventListener('input', function() {
        clearTimeout(timer);
        var val = inp.value.trim();
        if (val.length < 2) {
            box.style.display = 'none';
            return;
        }
        timer = setTimeout(function() {
            jQuery.post(ajaxurl, {action: 'sbm_get_suggestions', term: val, mode: 'search', type: type}, function(res) {
                if(res.success && res.data.length > 0) {
                    showSuggestions(res.data, box, inp, false);
                } else {
                    box.style.display = 'none';
                }
            });
        }, 300);
    });

    document.addEventListener('click', function(e) {
        if (!inp.contains(e.target) && !box.contains(e.target)) {
            box.style.display = 'none';
        }
    });
}

function showSuggestions(data, box, inp, isTop) {
    var html = '';
    if(isTop) {
        if(data.top.length > 0) {
            html += '<div class="sbm-div">MOST USED (TOP 5)</div>';
            data.top.forEach(function(item) {
                html += `<div class="sbm-suggestion-item" onclick="setVal(this, '${item}')"><strong>${item}</strong></div>`;
            });
        }
        if(data.rest.length > 0) {
            html += '<div class="sbm-div">OTHERS</div>';
            data.rest.forEach(function(item) {
                html += `<div class="sbm-suggestion-item" onclick="setVal(this, '${item}')">${item}</div>`;
            });
        }
    } else {
        data.forEach(function(item) {
            var display = item;
            if(inp.value.length > 0) {
                var regex = new RegExp('('+inp.value+')', 'gi');
                display = item.replace(regex, '<strong>$1</strong>');
            }
            html += `<div class="sbm-suggestion-item" onclick="setVal(this, '${item}')">${display}</div>`;
        });
    }
    box.innerHTML = html;
    box.style.display = 'block';
}

function setVal(el, val) {
    var wrapper = el.closest('.sbm-wrap');
    var inp = wrapper.querySelector('input');
    inp.value = val;
    wrapper.querySelector('.sbm-suggestions').style.display = 'none';
}
</script>