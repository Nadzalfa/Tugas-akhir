<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        .cash-flow-heading { text-align: center; border-bottom: 1px solid #222; margin-bottom: 18px; }
        .cash-flow-heading p { margin: 3px 0; }
        .cash-flow-heading p:first-child { font-weight: bold; }
        .cash-flow-heading h2 { font-size: 14px; margin: 3px 0; }
        .cash-flow-table { width: 100%; border-collapse: collapse; }
        .cash-flow-table td, .cash-flow-table th { padding: 3px 5px; }
        .cash-flow-section th { text-align: left; padding-top: 0; }
        .cash-flow-subsection td { font-weight: bold; padding-top: 18px; }
        .cash-flow-amount { text-align: right; white-space: nowrap; }
        .cash-flow-total td { font-weight: bold; }
        .cash-flow-total td:first-child { text-align: center; }
        .cash-flow-spacer td { height: 12px; }
        .cash-flow-summary td { font-weight: bold; }
        .cash-flow-ending td { font-weight: bold; padding-top: 14px; }
    </style>
</head>
<body>
    @include('laporan.arus-kas')
</body>
</html>
