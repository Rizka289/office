<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<style>
  .kms-page .card-box { background:#fff; border:1px solid #edf0f1; border-radius:12px; padding:14px 16px; box-shadow:0 2px 10px rgba(15,42,41,.04); }
  .kms-page .kpi-card { display:flex; align-items:center; gap:12px; background:#fff; border:1px solid #edf0f1; border-radius:12px; padding:14px 16px; box-shadow:0 2px 10px rgba(15,42,41,.04); height:100%; }
  .kms-page .kpi-icon { width:44px; height:44px; border-radius:10px; flex-shrink:0; display:flex; align-items:center; justify-content:center; font-size:1.15rem; }
  .kms-page .bg-a { background:var(--brand-light,#eaf4f0); color:var(--brand,#2f7a57); }
  .kms-page .bg-b { background:#e3effb; color:#1f5f9e; }
  .kms-page .bg-c { background:#fff3dd; color:#b7791f; }
  .kms-page .bg-d { background:#dff3e6; color:#1f7a45; }
  .kms-page .target-card { background:linear-gradient(135deg,#f3faf6,#fff); border:1px solid #d6ebe0; border-radius:12px; padding:16px 18px; }
  .kms-page .target-card .progress { height:12px; border-radius:8px; background:#e6efe9; }
  .kms-page .tier { display:inline-flex; align-items:center; gap:6px; border:1px solid #dfe7e3; border-radius:20px; padding:3px 10px; font-size:.8rem; margin:2px 4px 2px 0; background:#fff; }
  .kms-page .tier.on { background:var(--brand,#2f7a57); border-color:var(--brand,#2f7a57); color:#fff; }
  .kms-page .table-wrap { background:#fff; border-radius:12px; border:1px solid #edf0f1; box-shadow:0 2px 10px rgba(15,42,41,.04); overflow:hidden; }
  .kms-page .table-wrap h6 { padding:12px 16px 0; margin:0; font-weight:700; }
  .kms-page table thead th { background:var(--brand-light,#f1f7f4); color:var(--brand-dark,#1f5a3f); font-size:.76rem; text-transform:uppercase; letter-spacing:.03em; font-weight:700; white-space:nowrap; border:none; padding:.75rem 1rem; }
  .kms-page table tbody td, .kms-page table tfoot td { padding:.7rem 1rem; vertical-align:middle; font-size:.88rem; border-color:#f1f3f2; }
  .kms-page table tfoot td { font-weight:700; background:#fafcfb; }
  .kms-page .empty td { padding:36px 20px; text-align:center; color:#8a938d; }
</style>
