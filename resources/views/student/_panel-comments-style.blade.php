body { margin: 0; font-family: {{ $pdf ? "'DejaVu Sans'" : 'Arial, Helvetica' }}, sans-serif; font-size: {{ $pdf ? '9pt' : '13px' }}; color: #111; }
table { width: 100%; border-collapse: collapse; }
table.head td { border: 0; padding: 0; vertical-align: middle; text-align: center; }
td.seal { width: 70px; } td.seal img { width: 64px; height: 64px; }
td.school { line-height: 1.35; } .name { font-size: 1.35em; font-weight: bold; letter-spacing: .5px; }
h1 { margin: 14px 0 4px; text-align: center; font-size: 1.15em; }
h2 { margin: 22px 0 6px; font-size: 1.05em; } h2 .n { font-weight: normal; }
table.grid td { border: 1px solid #1e293b; padding: 4px 7px; vertical-align: top; }
table.list { margin-top: 8px; } table.list tr { page-break-inside: avoid; }
tr.th td { font-weight: bold; text-align: center; }
td.c { text-align: center; } td.r { text-align: right; } td.row { height: 22px; }
.sm { color: #555; font-size: .85em; }
.quote { margin: 3px 0; padding: 1px 6px; border-left: 3px solid #d4a017; background: #fffbe6; font-style: italic; }
.empty { margin: 8px 0; color: #444; }
