<?php
$file = 'c:/xampp/htdocs/bondhutravel/admin/resort/bookings.php';
$content = file_get_contents($file);

$start_tag = '<style>';
$end_tag = '</style>';

$start_pos = strpos($content, $start_tag);
$end_pos = strpos($content, $end_tag);

if ($start_pos !== false && $end_pos !== false) {
    $new_css = <<<'EOD'
<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family: 'Plus Jakarta Sans', sans-serif;
}

body{
    background:#f8fafc;
    color: var(--slate-800);
}

/* PAGE */

.page {
    padding: 30px;
}

/* TOPBAR */
.page-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 20px;
}

.page-title h1 {
    font-size: 32px;
    font-weight: 800;
    color: var(--dark);
    margin: 0 0 6px 0;
    letter-spacing: -0.5px;
}

.page-title p {
    color: var(--slate-600);
    font-size: 14px;
    margin: 0;
}

/* SEARCH */
.search-form {
    display: flex;
    align-items: center;
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid var(--slate-200);
    min-width: 320px;
    height: 48px;
    transition: all 0.2s ease;
}

.search-form:focus-within {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
}

.search-form input {
    flex: 1;
    border: none;
    outline: none;
    padding: 0 16px;
    font-size: 14px;
    background: none;
    color: var(--slate-800);
}

.search-form button {
    width: 48px;
    height: 48px;
    border: none;
    background: var(--primary);
    color: #fff;
    cursor: pointer;
    font-size: 15px;
    transition: all 0.2s ease;
}

.search-form button:hover {
    background: var(--primary-hover);
}

/* FILTERS */
.filters {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-btn {
    padding: 10px 18px;
    border-radius: 10px;
    text-decoration: none !important;
    font-weight: 600;
    font-size: 14px;
    border: 1px solid var(--slate-200);
    background: #fff !important;
    color: var(--slate-600) !important;
    transition: all 0.2s ease;
}

.filter-btn:hover {
    background: var(--slate-50) !important;
    color: var(--primary) !important;
}

.filter-btn.active {
    background: var(--primary) !important;
    color: #fff !important;
    border-color: var(--primary) !important;
    box-shadow: 0 4px 12px rgba(37,99,235,0.2);
}

.filter-btn.active:hover {
    color: #fff !important;
}

/* TABLE CARD */
.table-card {
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    border: 1px solid var(--slate-200);
}

.table-responsive {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

table thead {
    background: var(--slate-50);
}

table thead th {
    color: var(--slate-600);
    padding: 16px 20px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid var(--slate-200);
    white-space: nowrap;
}

table tbody tr {
    border-bottom: 1px solid var(--slate-100);
    transition: all 0.2s ease;
}

table tbody tr:hover {
    background: var(--slate-50);
}

table tbody td {
    padding: 16px 20px;
    color: var(--slate-700);
    vertical-align: middle;
    font-size: 14px;
}

/* CUSTOMER */
.customer-name {
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 3px;
}

.customer-phone {
    color: var(--slate-400);
    font-size: 12px;
    font-weight: 600;
}

/* ROOM */
.room-box {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 220px;
}

.room-item {
    background: var(--slate-50);
    border: 1px solid var(--slate-200);
    border-left: 4px solid var(--primary);
    border-radius: 10px;
    padding: 8px 12px;
    transition: all 0.2s ease;
}

.room-item:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.04);
}

.room-name {
    font-size: 13px;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 4px;
}

.room-price {
    font-size: 13px;
    font-weight: 700;
    color: var(--primary);
}

/* STATUS */
.status {
    padding: 6px 12px;
    border-radius: 50px;
    font-size: 12px;
    font-weight: 700;
    text-transform: capitalize;
    display: inline-block;
}

.pending {
    background: #fef3c7;
    color: #d97706;
}

.confirmed {
    background: #d1fae5;
    color: #059669;
}

.cancelled {
    background: #fee2e2;
    color: #dc2626;
}

.refunded {
    background: #f3e8ff;
    color: #7e22ce;
}

/* ACTIONS */
.actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.btn {
    padding: 8px 14px;
    border-radius: 8px;
    text-decoration: none !important;
    color: #fff !important;
    font-size: 12px;
    font-weight: 700;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-approve {
    background: var(--success) !important;
    color: #fff !important;
}

.btn-approve:hover {
    background: #059669 !important;
}

.btn-reject {
    background: var(--danger) !important;
    color: #fff !important;
}

.btn-reject:hover {
    background: #dc2626 !important;
}

.btn-refund {
    background: #8b5cf6 !important;
    color: #fff !important;
}

.btn-refund:hover {
    background: #7c3aed !important;
}

.btn-invoice {
    background: var(--slate-700) !important;
    color: #fff !important;
}

.btn-invoice:hover {
    background: var(--slate-800) !important;
}

/* PAGINATION */
.pagination {
    padding: 20px;
    display: flex;
    justify-content: center;
    gap: 8px;
}

.pagination a {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    background: var(--slate-100);
    color: var(--slate-700);
    font-weight: 700;
    font-size: 14px;
    transition: all 0.2s ease;
}

.pagination a:hover {
    background: var(--primary);
    color: #fff;
}

.pagination a.active {
    background: var(--primary);
    color: #fff;
}

/* EMPTY */
.empty {
    padding: 80px 20px;
    text-align: center;
}

.empty i {
    font-size: 55px;
    color: var(--slate-300);
    margin-bottom: 15px;
}

.empty h2 {
    color: var(--slate-700);
    margin-bottom: 8px;
    font-weight: 800;
}

.empty p {
    color: var(--slate-400);
}

/* MODAL */
.confirm-modal {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 20000;
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}

.confirm-box {
    width: 100%;
    max-width: 460px;
    background: #fff;
    border-radius: 24px;
    padding: 30px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    border: 1px solid var(--slate-200);
    animation: popup 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes popup {
    from {
        transform: scale(0.9) translateY(20px);
        opacity: 0;
    }
    to {
        transform: scale(1) translateY(0);
        opacity: 1;
    }
}

.confirm-box h2 {
    margin: 0 0 20px 0;
    font-size: 24px;
    font-weight: 800;
    color: var(--dark);
}

.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--slate-600);
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    height: 48px;
    border: 1px solid var(--slate-200);
    border-radius: 12px;
    padding: 0 16px;
    outline: none;
    font-size: 14px;
    color: var(--slate-800);
    background: var(--slate-50);
    transition: all 0.2s ease;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: var(--primary);
    background: #fff;
}

.form-group textarea {
    height: auto !important;
    padding: 12px 16px !important;
}

.form-group select option {
    background: #fff !important;
    color: var(--dark) !important;
}

.form-group input[readonly] {
    background: var(--slate-100) !important;
    color: var(--slate-500) !important;
    cursor: not-allowed;
}

.modal-actions {
    display: flex;
    gap: 12px;
    margin-top: 24px;
}

.cancel-btn,
.submit-btn {
    flex: 1;
    height: 48px;
    border: none;
    border-radius: 12px;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.cancel-btn {
    background: var(--slate-100);
    color: var(--slate-700);
}

.cancel-btn:hover {
    background: var(--slate-200);
}

.submit-btn {
    background: var(--success);
    color: #fff;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
}

.submit-btn:hover {
    background: #059669;
    box-shadow: 0 6px 15px rgba(16, 185, 129, 0.3);
}

/* LUXURY INVOICE MODAL */
.invoice-modal {
    position: fixed;
    inset: 0;
    background: rgba(2, 6, 23, 0.82);
    display: none;
    justify-content: center;
    align-items: center;
    padding: 25px;
    z-index: 999999;
    backdrop-filter: blur(10px);
}

.invoice-box {
    width: 100%;
    max-width: 900px;
    background: #fff;
    border-radius: 24px;
    overflow: hidden;
    animation: invoicePopup 0.35s ease;
    max-height: 95vh;
    overflow-y: auto;
    box-shadow: 0 25px 80px rgba(0, 0, 0, 0.35);
}

@keyframes invoicePopup {
    from {
        transform: translateY(40px) scale(0.92);
        opacity: 0;
    }
    to {
        transform: translateY(0) scale(1);
        opacity: 1;
    }
}

.invoice-topbar {
    background: #fff;
    color: var(--dark);
    padding: 40px;
    border-bottom: 2px solid var(--slate-100);
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 20px;
}

.resort-name {
    font-size: 28px;
    font-weight: 800;
    color: var(--primary) !important;
    margin-bottom: 4px;
}

.resort-sub {
    line-height: 1.6;
    color: var(--slate-600) !important;
    font-size: 14px;
}

.invoice-body {
    padding: 35px;
}

.invoice-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 24px;
    margin-bottom: 30px;
}

.info-card {
    background: var(--slate-50);
    border-radius: 16px;
    padding: 24px;
    border: 1px solid var(--slate-200);
}

.info-card h3 {
    margin: 0 0 15px 0;
    color: var(--dark);
    font-size: 16px;
    font-weight: 800;
}

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 8px 0;
    border-bottom: 1px dashed var(--slate-200);
    font-size: 13px;
}

.info-row:last-child {
    border: none;
}

.info-label {
    color: var(--slate-500);
    font-weight: 600;
}

.info-value {
    color: var(--dark);
    font-weight: 700;
}

.invoice-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    overflow: hidden;
    border-radius: 12px;
    border: 1px solid var(--slate-200);
}

.invoice-table thead {
    background: var(--dark);
}

.invoice-table th {
    color: #fff;
    padding: 16px 20px;
    text-align: left;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.invoice-table td {
    padding: 16px 20px;
    border-bottom: 1px solid var(--slate-200);
    font-size: 14px;
    color: var(--slate-700);
}

.total-section {
    margin-top: 30px;
    display: flex;
    justify-content: flex-end;
}

.total-card {
    width: 350px;
    background: var(--slate-50);
    border-radius: 16px;
    padding: 24px;
    border: 1px solid var(--slate-200);
}

.total-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    font-size: 14px;
    color: var(--slate-600);
}

.total-row strong {
    color: var(--dark);
}

.total-final {
    font-size: 20px;
    font-weight: 800;
    color: var(--success);
    border-top: 2px dashed var(--slate-300);
    padding-top: 14px;
    margin-top: 14px;
    margin-bottom: 0;
}

.invoice-footer {
    margin-top: 30px;
    background: var(--slate-50);
    color: var(--slate-700);
    padding: 30px;
    text-align: center;
    border-radius: 16px;
    border: 1px solid var(--slate-200);
}

.invoice-footer h2 {
    margin: 0 0 8px 0;
    font-size: 18px;
    font-weight: 800;
    color: var(--dark);
}

.invoice-footer p {
    color: var(--slate-500);
    font-size: 13px;
    margin: 0;
    line-height: 1.5;
}

/* MOBILE */

@media(max-width:768px){

    .invoice-topbar{
        padding:30px 22px;
    }

    .resort-name{
        font-size:28px;
    }

    .invoice-body{
        padding:20px;
    }

    .invoice-actions{
        padding:20px;
    }

    .total-card{
        width:100%;
    }

}

/* PRINT */

@media print{

    body *{
        visibility:hidden;
    }

    #invoicePrint,
    #invoicePrint *{
        visibility:visible;
    }

    #invoicePrint{

        position:absolute;
        left:0;
        top:0;

        width:100%;
    }

    .invoice-actions{
        display:none;
    }

}
</style>
EOD;

    $content = substr_replace($content, $new_css, $start_pos, $end_pos - $start_pos + strlen($end_tag));
    file_put_contents($file, $content);
    echo "SUCCESS: Style tag replaced!\n";
} else {
    echo "ERROR: Style tags not found!\n";
}
?>
