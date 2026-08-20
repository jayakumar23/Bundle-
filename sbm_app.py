#!/usr/bin/env python3
"""Anantha Silks Inventory — Flask port of sakthi-manager (no PHP required)."""
import json
import os
import sqlite3
from datetime import datetime, timedelta
from functools import wraps

from flask import Flask, g, jsonify, request, Response, render_template_string

DB_PATH = os.path.join(os.path.dirname(os.path.abspath(__file__)), "sbm.sqlite")
PEOPLE_DEFAULT = ["Rajaram", "Sakthi Siva"]

app = Flask(__name__)
app.config["JSON_SORT_KEYS"] = False


def get_db():
    if "db" not in g:
        g.db = sqlite3.connect(DB_PATH)
        g.db.row_factory = sqlite3.Row
        g.db.execute("PRAGMA foreign_keys=ON")
    return g.db


@app.teardown_appcontext
def close_db(_e=None):
    db = g.pop("db", None)
    if db is not None:
        db.close()


def init_db():
    db = sqlite3.connect(DB_PATH)
    db.executescript(
        """
        CREATE TABLE IF NOT EXISTS sbm_inventory (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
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
            opened_date DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS sbm_orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_type VARCHAR(20) DEFAULT 'place',
            order_date DATETIME,
            party_name VARCHAR(150),
            item_name VARCHAR(150),
            num_bundles INTEGER,
            ordered_by VARCHAR(100),
            invoice_no VARCHAR(50),
            transporter VARCHAR(100),
            lr_number VARCHAR(100),
            remarks TEXT,
            status VARCHAR(20) DEFAULT 'Pending',
            is_closed INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS sbm_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(150) UNIQUE
        );
        CREATE TABLE IF NOT EXISTS sbm_transporters (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(150) UNIQUE
        );
        CREATE TABLE IF NOT EXISTS sbm_parties (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(150) UNIQUE
        );
        CREATE TABLE IF NOT EXISTS sbm_options (
            key TEXT PRIMARY KEY,
            value TEXT
        );
        """
    )
    db.commit()
    db.close()


def now_sql():
    return datetime.now().strftime("%Y-%m-%d %H:%M:%S")


def today():
    return datetime.now().strftime("%Y-%m-%d")


def auto_add(db, val, typ):
    if not val:
        return
    val = val.strip()
    table = {"item": "sbm_items", "transporter": "sbm_transporters", "party": "sbm_parties"}.get(typ)
    if not table:
        return
    db.execute(f"INSERT OR IGNORE INTO {table} (name) VALUES (?)", (val,))


def wp_json(success, data=None):
    if success:
        return jsonify({"success": True, "data": data})
    return jsonify({"success": False, "data": data})


def get_people(db):
    row = db.execute("SELECT value FROM sbm_options WHERE key='sbm_order_people'").fetchone()
    if not row:
        return list(PEOPLE_DEFAULT)
    try:
        return json.loads(row[0])
    except Exception:
        return list(PEOPLE_DEFAULT)


def save_people(db, people):
    db.execute(
        "INSERT INTO sbm_options(key,value) VALUES('sbm_order_people',?) ON CONFLICT(key) DO UPDATE SET value=excluded.value",
        (json.dumps(people),),
    )


@app.route("/")
def index():
    db = get_db()
    people = get_people(db)
    d_today = today()
    s = db.execute(
        """
        SELECT
            SUM(CASE WHEN status='In Stock' THEN 1 ELSE 0 END) as godown,
            SUM(CASE WHEN status='Opened' AND date(opened_date)=? THEN 1 ELSE 0 END) as op_today,
            SUM(CASE WHEN received_date=? THEN 1 ELSE 0 END) as arr_today,
            SUM(CASE WHEN status='Returned' AND date(opened_date)=? THEN 1 ELSE 0 END) as ret_today
        FROM sbm_inventory
        """,
        (d_today, d_today, d_today),
    ).fetchone()
    o = db.execute(
        "SELECT SUM(CASE WHEN date(order_date)=? AND order_type='place' THEN 1 ELSE 0 END) as ord_today FROM sbm_orders",
        (d_today,),
    ).fetchone()
    godown = int(s["godown"] or 0)
    op_today = int(s["op_today"] or 0)
    arr_today = int(s["arr_today"] or 0)
    ret_today = int(s["ret_today"] or 0)
    ord_today = int(o["ord_today"] or 0)
    opts30 = "".join(f"<option>{i}</option>" for i in range(1, 31))
    opts100 = "".join(f"<option>{i}</option>" for i in range(1, 101))
    people_opts = "".join(f"<option>{p}</option>" for p in people)
    ui_path = os.path.join(
        os.path.dirname(__file__), "wp-content/plugins/sakthi-manager/inventory_ui.php"
    )
    with open(ui_path, encoding="utf-8") as f:
        html = f.read()
    # strip php guard + stats
    start = html.find("<link rel=")
    html = html[start:]
    html = html.replace("<?php echo intval($s_stats->godown); ?>", str(godown))
    html = html.replace("<?php echo intval($s_stats->arr_today); ?>", str(arr_today))
    html = html.replace("<?php echo intval($s_stats->op_today); ?>", str(op_today))
    html = html.replace("<?php echo intval($o_stats->ord_today); ?>", str(ord_today))
    html = html.replace("<?php echo intval($s_stats->ret_today); ?>", str(ret_today))
    html = html.replace("<?php echo date('Y-m-d'); ?>", d_today)
    html = html.replace('<?php for($i=1;$i<=30;$i++)echo "<option>$i</option>";?>', opts30)
    html = html.replace('<?php for($i=1;$i<=100;$i++)echo "<option>$i</option>";?>', opts100)
    html = html.replace('<?php foreach($people as $p)echo"<option>$p</option>";?>', people_opts)
    html = html.replace('<?php foreach($people as $p)echo"<option>$p</option>";?><option value="new">+ New</option>', people_opts + '<option value="new">+ New</option>')
    page = f"""<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Anantha Silks Inventory</title>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>var ajaxurl = "/ajax";</script>
</head>
<body>
{html}
</body></html>"""
    return page


def form():
    # merge POST and GET
    d = request.values.to_dict(flat=True)
    return d


@app.route("/ajax", methods=["GET", "POST"])
def ajax():
    action = request.values.get("action")
    handlers = {
        "sbm_save_stock": save_stock,
        "sbm_save_order": save_order,
        "sbm_update": update,
        "sbm_get_timeline": get_timeline,
        "sbm_get_grid_data": get_grid_data,
        "sbm_get_stats_history": get_stats_history,
        "sbm_get_suggestions": get_suggestions,
        "sbm_export_excel": export_excel,
    }
    fn = handlers.get(action)
    if not fn:
        return wp_json(False, "Unknown action")
    return fn()


def save_stock():
    db = get_db()
    p = form()
    inv = (p.get("invoice_no") or "").strip()
    if not inv or not p.get("party_name") or not p.get("received_date"):
        return wp_json(False, "Missing Fields")
    if p.get("force") != "true":
        c = db.execute("SELECT COUNT(*) FROM sbm_inventory WHERE invoice_no=?", (inv,)).fetchone()[0]
        if c > 0:
            return wp_json(False, {"type": "dup", "msg": f"Invoice '{inv}' exists ({c} bundles). Add more?"})
    auto_add(db, p.get("item_name"), "item")
    auto_add(db, p.get("transporter"), "transporter")
    auto_add(db, p.get("party_name"), "party")
    num = int(p.get("num_bundles") or 1)
    last = db.execute("SELECT MAX(id) FROM sbm_inventory").fetchone()[0] or 0
    year_short = datetime.now().strftime("%y")
    ts = now_sql()
    for i in range(1, num + 1):
        next_id = last + i
        bid = f"SF-{year_short}{str(next_id).zfill(3)}"
        db.execute(
            """INSERT INTO sbm_inventory
            (bundle_id, invoice_no, party_name, invoice_date, received_date, transporter, lr_number, item_name, remarks, created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?)""",
            (
                bid,
                inv,
                p.get("party_name"),
                p.get("invoice_date"),
                p.get("received_date"),
                p.get("transporter"),
                p.get("lr_number"),
                p.get("item_name"),
                p.get("remarks"),
                ts,
            ),
        )
    db.commit()
    return wp_json(True, "Saved!")


def save_order():
    db = get_db()
    p = form()
    typ = p.get("order_type") or "place"
    ordered_by = p.get("ordered_by") or ""
    if typ == "place":
        people = get_people(db)
        if ordered_by and ordered_by not in people:
            people.append(ordered_by)
            save_people(db, people)
        if p.get("force") != "true":
            exists = db.execute(
                """SELECT COUNT(*) FROM sbm_orders
                   WHERE party_name=? AND item_name=? AND status NOT IN ('Completed','Deleted')
                   AND is_closed=0 AND order_type='place'""",
                (p.get("party_name"), p.get("item_name")),
            ).fetchone()[0]
            if exists:
                return wp_json(False, {"type": "dup_ord", "msg": "Order already exists. Do you want to place order again?"})
    auto_add(db, p.get("item_name"), "item")
    auto_add(db, p.get("party_name"), "party")
    if typ == "return":
        auto_add(db, p.get("transporter"), "transporter")
    ts = now_sql()
    db.execute(
        """INSERT INTO sbm_orders
        (order_type, order_date, party_name, item_name, num_bundles, remarks, status, is_closed, created_at,
         ordered_by, invoice_no, transporter, lr_number)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)""",
        (
            typ,
            ts,
            p.get("party_name"),
            p.get("item_name"),
            p.get("num_bundles"),
            p.get("remarks"),
            "Pending",
            0,
            ts,
            ordered_by if typ == "place" else None,
            p.get("invoice_no") if typ != "place" else None,
            p.get("transporter") if typ != "place" else None,
            p.get("lr_number") if typ != "place" else None,
        ),
    )
    db.commit()
    return wp_json(True, "Saved")


def dicts(rows):
    return [dict(r) for r in rows]


def update():
    db = get_db()
    p = form()
    _id = int(p.get("id") or 0)
    if p.get("type") == "inv":
        if p.get("note_update") == "true":
            db.execute("UPDATE sbm_inventory SET bundle_note=? WHERE id=?", (p.get("note"), _id))
            db.commit()
            return wp_json(True)
        if p.get("delete_batch") == "true":
            ids = (p.get("ids") or "").split(",")
            reason = p.get("reason")
            if reason == "Others":
                reason = p.get("other_reason")
            ts = now_sql()
            for did in ids:
                if did.strip():
                    db.execute(
                        "UPDATE sbm_inventory SET status='Deleted', delete_reason=?, opened_date=? WHERE id=?",
                        (reason, ts, int(did)),
                    )
            db.commit()
            return wp_json(True)
        if p.get("itm"):
            auto_add(db, p.get("itm"), "item")
        if p.get("trp"):
            auto_add(db, p.get("trp"), "transporter")
        if p.get("pty"):
            auto_add(db, p.get("pty"), "party")
        if p.get("batch_return") == "true":
            qty = int(p.get("qty") or 0)
            rows = db.execute(
                """SELECT id FROM sbm_inventory WHERE invoice_no=? AND item_name=? AND status='In Stock'
                   ORDER BY id DESC LIMIT ?""",
                (p.get("inv"), p.get("itm"), qty),
            ).fetchall()
            if rows:
                ts = now_sql()
                for r in rows:
                    db.execute("UPDATE sbm_inventory SET status='Returned', opened_date=? WHERE id=?", (ts, r[0]))
                db.commit()
                return wp_json(True)
            return wp_json(False, "No Stock found.")
        if p.get("open") == "true":
            db.execute("UPDATE sbm_inventory SET status='Opened', opened_date=? WHERE id=?", (now_sql(), _id))
        elif p.get("ret") == "true":
            db.execute("UPDATE sbm_inventory SET status='Returned', opened_date=? WHERE id=?", (now_sql(), _id))
        else:
            db.execute(
                """UPDATE sbm_inventory SET invoice_no=?, party_name=?, item_name=?, transporter=?, lr_number=?, invoice_date=?, remarks=?
                   WHERE id=?""",
                (p.get("inv"), p.get("pty"), p.get("itm"), p.get("trp"), p.get("lr"), p.get("idt"), p.get("rem"), _id),
            )
        db.commit()
    else:
        if p.get("delete_order") == "true":
            db.execute("UPDATE sbm_orders SET status='Deleted', is_closed=1 WHERE id=?", (_id,))
        elif p.get("manual_close"):
            db.execute("UPDATE sbm_orders SET is_closed=1, status='Completed' WHERE id=?", (_id,))
        else:
            if p.get("itm"):
                auto_add(db, p.get("itm"), "item")
            if p.get("pty"):
                auto_add(db, p.get("pty"), "party")
            if p.get("trp"):
                auto_add(db, p.get("trp"), "transporter")
            db.execute(
                """UPDATE sbm_orders SET party_name=?, item_name=?, num_bundles=?, remarks=?,
                   invoice_no=COALESCE(?, invoice_no), transporter=COALESCE(?, transporter), lr_number=COALESCE(?, lr_number)
                   WHERE id=?""",
                (p.get("pty"), p.get("itm"), p.get("num"), p.get("rem"), p.get("inv"), p.get("trp"), p.get("lr"), _id),
            )
        db.commit()
    return wp_json(True)


def get_timeline():
    db = get_db()
    oid = int(form().get("oid") or 0)
    order = db.execute("SELECT * FROM sbm_orders WHERE id=?", (oid,)).fetchone()
    if not order:
        return wp_json(False, "Order not found")
    order = dict(order)
    stock = dicts(
        db.execute(
            """SELECT * FROM sbm_inventory WHERE party_name=? AND item_name=? AND created_at >= ?
               ORDER BY created_at ASC, id ASC""",
            (order["party_name"], order["item_name"], order["order_date"]),
        ).fetchall()
    )
    grouped = {}
    for s in stock:
        key = f"{s['invoice_no']}|{s['received_date']}"
        if key not in grouped:
            grouped[key] = {"inv": s["invoice_no"], "date": s["received_date"], "count": 0, "returned": 0, "deleted": 0, "bids": []}
        grouped[key]["count"] += 1
        grouped[key]["bids"].append(s["bundle_id"])
        if s["status"] == "Returned":
            grouped[key]["returned"] += 1
        if s["status"] == "Deleted":
            grouped[key]["deleted"] += 1
    timeline = []
    total_received = 0
    target = int(order["num_bundles"] or 0)
    is_fulfilled = False
    for batch in grouped.values():
        if is_fulfilled and order["is_closed"] != 1:
            break
        timeline.append(batch)
        total_received += batch["count"]
        if total_received >= target:
            is_fulfilled = True
    if order["status"] == "Deleted":
        status = "Deleted"
    elif order["is_closed"] == 1:
        status = "Completed"
    elif total_received >= target:
        status = "Completed"
        if order["status"] != "Completed":
            db.execute("UPDATE sbm_orders SET status='Completed' WHERE id=?", (oid,))
            db.commit()
    elif total_received > 0:
        status = "Partial"
    else:
        status = "Pending"
    return wp_json(True, {"order": order, "timeline": timeline, "stats": {"ordered": target, "received": total_received, "status": status}})


def get_grid_data():
    db = get_db()
    p = form()
    typ = p.get("grid_type")
    page = int(p.get("page") or 1)
    limit = 50
    offset = (page - 1) * limit
    search = p.get("search") or ""
    d1 = p.get("d1") or ""
    d2 = p.get("d2") or ""
    sort = p.get("sort") if p.get("sort") in ("asc", "desc") else "desc"
    filter_opt = p.get("filter_opt") or "All"
    order_sub_type = p.get("order_sub_type") or "place"

    if typ == "orders":
        where = ["status != 'Deleted'", "order_type = ?"]
        args = [order_sub_type]
        if search:
            where.append("(party_name LIKE ? OR item_name LIKE ? OR ordered_by LIKE ? OR remarks LIKE ?)")
            q = f"%{search}%"
            args.extend([q, q, q, q])
        if d1:
            where.append("date(order_date) >= ?")
            args.append(d1)
        if d2:
            where.append("date(order_date) <= ?")
            args.append(d2)
        if filter_opt != "All":
            where.append("ordered_by = ?")
            args.append(filter_opt)
        w = " WHERE " + " AND ".join(where)
        total = db.execute(f"SELECT COUNT(*) FROM sbm_orders {w}", args).fetchone()[0]
        rows = dicts(db.execute(f"SELECT * FROM sbm_orders {w} ORDER BY id {sort} LIMIT ? OFFSET ?", args + [limit, offset]).fetchall())
        return wp_json(True, {"rows": rows, "total": total, "limit": limit})

    if typ == "stock":
        where = ["status = 'In Stock'"]
        args = []
        if search:
            where.append("(party_name LIKE ? OR item_name LIKE ? OR invoice_no LIKE ? OR bundle_id LIKE ? OR remarks LIKE ? OR bundle_note LIKE ?)")
            q = f"%{search}%"
            args.extend([q] * 6)
        if d1:
            where.append("received_date >= ?")
            args.append(d1)
        if d2:
            where.append("received_date <= ?")
            args.append(d2)
        w = " WHERE " + " AND ".join(where)
        total = db.execute(
            f"SELECT COUNT(*) FROM (SELECT 1 FROM sbm_inventory {w} GROUP BY invoice_no, item_name, party_name)",
            args,
        ).fetchone()[0]
        groups = dicts(
            db.execute(
                f"""SELECT invoice_no, item_name, party_name, MAX(received_date) as received_date, COUNT(*) as cnt,
                           MIN(bundle_id) as min_bid, MAX(bundle_id) as max_bid
                    FROM sbm_inventory {w} GROUP BY invoice_no, item_name, party_name
                    ORDER BY MAX(id) {sort} LIMIT ? OFFSET ?""",
                args + [limit, offset],
            ).fetchall()
        )
        final = []
        for g in groups:
            details = dicts(
                db.execute(
                    """SELECT * FROM sbm_inventory WHERE invoice_no=? AND item_name=? AND party_name=? AND status='In Stock' ORDER BY id ASC""",
                    (g["invoice_no"], g["item_name"], g["party_name"]),
                ).fetchall()
            )
            g["details"] = details
            final.append(g)
        return wp_json(True, {"rows": final, "total": total, "limit": limit})

    if typ == "history":
        where = ["status != 'In Stock'"]
        args = []
        if search:
            where.append("(party_name LIKE ? OR item_name LIKE ? OR invoice_no LIKE ? OR bundle_id LIKE ? OR remarks LIKE ? OR bundle_note LIKE ?)")
            q = f"%{search}%"
            args.extend([q] * 6)
        if d1:
            where.append("date(opened_date) >= ?")
            args.append(d1)
        if d2:
            where.append("date(opened_date) <= ?")
            args.append(d2)
        if filter_opt != "All":
            where.append("status = ?")
            args.append(filter_opt)
        w = " WHERE " + " AND ".join(where)
        total = db.execute(
            f"SELECT COUNT(*) FROM (SELECT 1 FROM sbm_inventory {w} GROUP BY invoice_no, item_name, party_name)",
            args,
        ).fetchone()[0]
        groups = dicts(
            db.execute(
                f"""SELECT invoice_no, item_name, party_name, MAX(opened_date) as last_action, MAX(received_date) as received_date
                    FROM sbm_inventory {w} GROUP BY invoice_no, item_name, party_name
                    ORDER BY last_action DESC LIMIT ? OFFSET ?""",
                args + [limit, offset],
            ).fetchall()
        )
        final = []
        for g in groups:
            details = dicts(
                db.execute(
                    """SELECT * FROM sbm_inventory WHERE invoice_no=? AND item_name=? AND party_name=? ORDER BY id ASC""",
                    (g["invoice_no"], g["item_name"], g["party_name"]),
                ).fetchall()
            )
            g["details"] = details
            final.append(g)
        return wp_json(True, {"rows": final, "total": total, "limit": limit})
    return wp_json(False, "bad type")


def get_stats_history():
    db = get_db()
    metric = form().get("metric")
    data = []
    for i in range(5):
        dt = datetime.now() - timedelta(days=i)
        date = dt.strftime("%Y-%m-%d")
        d_label = dt.strftime("%d/%m/%Y")
        if metric == "arrived":
            count = db.execute("SELECT COUNT(*) FROM sbm_inventory WHERE received_date=?", (date,)).fetchone()[0]
        elif metric == "opened":
            count = db.execute("SELECT COUNT(*) FROM sbm_inventory WHERE status='Opened' AND date(opened_date)=?", (date,)).fetchone()[0]
        elif metric == "ordered":
            count = db.execute("SELECT COUNT(*) FROM sbm_orders WHERE date(order_date)=? AND order_type='place'", (date,)).fetchone()[0]
        elif metric == "returned":
            count = db.execute("SELECT COUNT(*) FROM sbm_inventory WHERE status='Returned' AND date(opened_date)=?", (date,)).fetchone()[0]
        else:
            count = 0
        data.append({"date": d_label, "count": int(count)})
    return wp_json(True, data)


def get_suggestions():
    db = get_db()
    p = form()
    term = p.get("term") or ""
    typ = p.get("type") or "party"
    mode = p.get("mode") or "search"
    if typ == "item":
        t_mas, col = "sbm_items", "item_name"
    elif typ == "transporter":
        t_mas, col = "sbm_transporters", "transporter"
    else:
        t_mas, col = "sbm_parties", "party_name"
    if mode == "top":
        top = [r[0] for r in db.execute(f"SELECT {col} as name, COUNT(*) as c FROM sbm_inventory WHERE {col} != '' GROUP BY {col} ORDER BY c DESC LIMIT 5").fetchall()]
        if top:
            placeholders = ",".join("?" * len(top))
            rest = [r[0] for r in db.execute(f"SELECT name FROM {t_mas} WHERE name NOT IN ({placeholders}) ORDER BY name ASC LIMIT 50", top).fetchall()]
        else:
            rest = [r[0] for r in db.execute(f"SELECT name FROM {t_mas} ORDER BY name ASC LIMIT 50").fetchall()]
        return wp_json(True, {"top": top, "rest": rest})
    like = f"%{term}%"
    results = [r[0] for r in db.execute(f"SELECT name FROM {t_mas} WHERE name LIKE ? ORDER BY name ASC LIMIT 15", (like,)).fetchall()]
    return wp_json(True, results)


def export_excel():
    db = get_db()
    frm = request.args.get("from")
    to = request.args.get("to")
    if not frm or not to:
        return "Invalid Dates", 400
    rows = dicts(
        db.execute(
            """SELECT i.*,
               (SELECT ordered_by || ' (' || num_bundles || ')' FROM sbm_orders
                WHERE party_name = i.party_name AND item_name = i.item_name AND date(order_date) <= i.received_date
                ORDER BY order_date DESC LIMIT 1) as order_info
               FROM sbm_inventory i WHERE received_date >= ? AND received_date <= ?
               ORDER BY received_date ASC, id ASC""",
            (frm, to),
        ).fetchall()
    )
    filename = "Inventory_Report_" + datetime.now().strftime("%Y%m%d_%H%M%S") + ".xls"
    # simple table
    headers = ["Bundle ID", "Rec. Date", "Party Name", "Invoice No", "Inv. Date", "Transporter", "LR/Way Bill", "Items", "Number of Bundles", "Status", "Bundle Note", "Ordered By", "Remarks"]
    parts = [
        '<html><head><meta charset="UTF-8"/></head><body><table border="1">',
        "<tr><th colspan='13'>Sakthi Fabrics - Inventory Report</th></tr>",
        "<tr>" + "".join(f"<th>{h}</th>" for h in headers) + "</tr>",
    ]
    for r in rows:
        parts.append(
            "<tr>"
            + "".join(
                f"<td>{r.get(k) or '-'}</td>"
                for k in [
                    "bundle_id",
                    "received_date",
                    "party_name",
                    "invoice_no",
                    "invoice_date",
                    "transporter",
                    "lr_number",
                    "item_name",
                ]
            )
            + f"<td>1</td><td>{r.get('status')}</td><td>{r.get('bundle_note') or '-'}</td><td>{r.get('order_info') or '-'}</td><td>{r.get('remarks') or '-'}</td></tr>"
        )
    parts.append("</table></body></html>")
    return Response(
        "".join(parts),
        mimetype="application/vnd.ms-excel",
        headers={"Content-Disposition": f'attachment; filename="{filename}"'},
    )


if __name__ == "__main__":
    init_db()
    app.run(host="0.0.0.0", port=8080, debug=False)
