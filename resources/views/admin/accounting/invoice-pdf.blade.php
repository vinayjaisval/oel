<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $number }}</title>
<style>
@page{size:A4;margin:12mm}
body{font:9pt/1.4 "DejaVu Sans",sans-serif;color:#334155}
h2,h4,.brand b{color:#1e2a78;margin:0}
.brand,.parties>div:first-child{float:left;width:49%}
.brand img,.brand b{display:block}
.inv-meta{text-align:right}
.inv-top{padding-bottom:12px;border-bottom:2px solid #1e2a78}
.parties,.inv-top{clear:both;margin-bottom:14px}
.parties>div:last-child{margin-left:51%}
table{clear:both;border-collapse:collapse;width:100%}
td,th{padding:6px;border-bottom:1px solid #e7eaf3;text-align:left}
th,.inv-note{background:#f5f7fb}
.n{text-align:right;white-space:nowrap}
ul{padding:0;margin:0}
li{display:inline;font-size:8pt}
li:after{content:"  "}
.totals{margin:12px 0 12px auto;width:280px;text-align:right}
.totals span{float:left}
.totals .g{border-top:1px solid #1e2a78;font-size:12pt}
.inv-note,.inv-foot{padding:10px;font-size:8pt}
.inv-foot{text-align:center}
</style>
</head>
<body>
@include('admin.accounting.invoice-body',['pdfMode'=>true])
</body>
</html>
