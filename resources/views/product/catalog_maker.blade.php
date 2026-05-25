<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CatalogCraft — Product Catalog Builder</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=Fraunces:ital,opsz,wght@0,9..144,300;0,9..144,600;0,9..144,700;1,9..144,400&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #f4f5f7;
    --surface: #ffffff;
    --surface2: #f8f9fb;
    --surface3: #f0f2f5;
    --border: #e4e7ec;
    --border-strong: #d0d5dd;
    --accent: #2563eb;
    --accent-light: #eff4ff;
    --accent-hover: #1d4ed8;
    --text: #101828;
    --text-muted: #667085;
    --text-dim: #98a2b3;
    --success: #12b76a;
    --warning: #f79009;
    --danger: #f04438;
    --radius: 12px;
    --radius-sm: 8px;
    --radius-xs: 6px;
    --shadow-sm: 0 1px 3px rgba(16,24,40,0.08), 0 1px 2px rgba(16,24,40,0.04);
    --shadow: 0 4px 8px -2px rgba(16,24,40,0.1), 0 2px 4px -2px rgba(16,24,40,0.06);
    --shadow-lg: 0 12px 24px -4px rgba(16,24,40,0.12), 0 4px 8px -2px rgba(16,24,40,0.06);
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    font-size: 14px;
    -webkit-font-smoothing: antialiased;
  }

  /* ── APP HEADER ── */
  .app-header {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 0 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 58px;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: var(--shadow-sm);
  }

  .logo {
    font-family: 'Fraunces', serif;
    font-size: 20px;
    font-weight: 700;
    color: var(--accent);
    letter-spacing: -0.3px;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .logo-icon {
    width: 30px; height: 30px;
    background: var(--accent);
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    color: white;
    font-size: 15px;
  }
  .logo span { color: var(--text); }

  /* ── STEPPER ── */
  .stepper {
    display: flex;
    align-items: center;
    gap: 2px;
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 40px;
    padding: 4px;
  }
  .step-item {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 6px 14px;
    border-radius: 30px;
    cursor: pointer;
    transition: all 0.18s ease;
    user-select: none;
  }
  .step-item:hover:not(.active) { background: var(--surface3); }
  .step-num {
    width: 20px; height: 20px;
    border-radius: 50%;
    background: var(--border);
    color: var(--text-muted);
    display: flex; align-items: center; justify-content: center;
    font-size: 10px; font-weight: 700;
    transition: all 0.18s;
    flex-shrink: 0;
  }
  .step-label { font-size: 12px; color: var(--text-muted); font-weight: 600; white-space: nowrap; }
  .step-item.active { background: var(--accent); box-shadow: 0 2px 8px rgba(37,99,235,0.3); }
  .step-item.active .step-num { background: rgba(255,255,255,0.25); color: white; }
  .step-item.active .step-label { color: white; }
  .step-item.done .step-num { background: #d1fae5; color: var(--success); }
  .step-item.done .step-label { color: var(--text-muted); }

  /* ── LAYOUT ── */
  .app-body {
    display: grid;
    grid-template-columns: 360px 1fr;
    height: calc(100vh - 58px);
    overflow: hidden;
  }

  /* ── SIDEBAR ── */
  .sidebar {
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    overflow: hidden;
  }
  .sidebar-inner {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
    scrollbar-width: thin;
    scrollbar-color: var(--border) transparent;
  }
  .sidebar-footer {
    padding: 14px 20px;
    border-top: 1px solid var(--border);
    display: flex;
    gap: 8px;
    background: var(--surface);
  }

  /* ── PANELS ── */
  .panel { display: none; }
  .panel.active { display: block; animation: slideUp 0.22s ease; }
  @keyframes slideUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }

  .panel-header { margin-bottom: 18px; }
  .panel-title { font-family: 'Fraunces', serif; font-size: 18px; font-weight: 600; color: var(--text); line-height: 1.2; margin-bottom: 3px; }
  .panel-desc { color: var(--text-muted); font-size: 12px; line-height: 1.5; }

  /* ── FORM ELEMENTS ── */
  .field { margin-bottom: 14px; }
  .field-label { font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.07em; margin-bottom: 6px; display: block; }

  select, input[type=text], input[type=number] {
    width: 100%;
    background: var(--surface);
    border: 1px solid var(--border-strong);
    border-radius: var(--radius-xs);
    color: var(--text);
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px;
    padding: 8px 12px;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
    -webkit-appearance: none;
  }
  select { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%2398a2b3' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 11px center; padding-right: 30px; cursor: pointer; }
  select:focus, input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
  input::placeholder { color: var(--text-dim); }

  /* CHIP GROUP */
  .chip-group { display: flex; flex-wrap: wrap; gap: 6px; }
  .chip { padding: 5px 12px; border-radius: 20px; border: 1.5px solid var(--border-strong); background: var(--surface); color: var(--text-muted); font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.15s; user-select: none; }
  .chip:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-light); }
  .chip.selected { background: var(--accent); border-color: var(--accent); color: white; box-shadow: 0 2px 6px rgba(37,99,235,0.25); }

  /* PRODUCT LIST */
  .product-list { display: flex; flex-direction: column; gap: 4px; max-height: 260px; overflow-y: auto; scrollbar-width: thin; scrollbar-color: var(--border) transparent; }
  .product-item { display: flex; align-items: center; gap: 10px; padding: 9px 11px; border-radius: var(--radius-xs); border: 1.5px solid var(--border); background: var(--surface); cursor: pointer; transition: all 0.14s; }
  .product-item:hover { border-color: var(--accent); background: var(--accent-light); }
  .product-item.selected { border-color: var(--accent); background: var(--accent-light); }
  .product-item input[type=checkbox] { accent-color: var(--accent); width: 14px; height: 14px; flex-shrink: 0; cursor: pointer; }
  .product-thumb { width: 34px; height: 34px; border-radius: var(--radius-xs); background: var(--surface3); display: flex; align-items: center; justify-content: center; font-size: 17px; flex-shrink: 0; border: 1px solid var(--border); overflow: hidden;}
  .product-thumb img { width: 100%; height: 100%; object-fit: cover; }
  .product-info { flex: 1; min-width: 0; }
  .product-name { font-size: 12px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--text); }
  .product-meta { font-size: 11px; color: var(--text-muted); }
  .product-price { font-size: 12px; font-weight: 700; color: var(--accent); white-space: nowrap; }
  .selected-count { font-size: 11px; color: var(--text-muted); margin-top: 6px; }
  .selected-count b { color: var(--accent); }

  /* TOGGLE */
  .toggle-row { display: flex; align-items: center; justify-content: space-between; padding: 9px 0; border-bottom: 1px solid var(--border); }
  .toggle-row:last-child { border-bottom: none; }
  .toggle-info { flex: 1; padding-right: 12px; }
  .toggle-name { font-size: 13px; font-weight: 600; color: var(--text); }
  .toggle-desc { font-size: 11px; color: var(--text-muted); margin-top: 1px; }
  .toggle { position: relative; width: 34px; height: 19px; flex-shrink: 0; }
  .toggle input { opacity: 0; width: 0; height: 0; }
  .toggle-track { position: absolute; inset: 0; background: var(--border-strong); border-radius: 20px; cursor: pointer; transition: background 0.18s; }
  .toggle-track::after { content: ''; position: absolute; left: 3px; top: 3px; width: 13px; height: 13px; border-radius: 50%; background: white; transition: all 0.18s; box-shadow: 0 1px 3px rgba(0,0,0,0.15); }
  .toggle input:checked + .toggle-track { background: var(--accent); }
  .toggle input:checked + .toggle-track::after { transform: translateX(15px); }

  /* LAYOUT CARDS */
  .layout-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
  .layout-card { border: 2px solid var(--border); border-radius: var(--radius-xs); padding: 10px 6px 8px; cursor: pointer; text-align: center; transition: all 0.15s; background: var(--surface2); }
  .layout-card:hover { border-color: var(--accent); background: var(--accent-light); }
  .layout-card.selected { border-color: var(--accent); background: var(--accent-light); }
  .layout-preview { height: 48px; display: grid; gap: 3px; margin-bottom: 6px; }
  .lp-cell { background: var(--border-strong); border-radius: 2px; }
  .layout-card.selected .lp-cell { background: var(--accent); opacity: 0.4; }
  .lp-label { font-size: 10px; color: var(--text-muted); font-weight: 600; }
  .layout-card.selected .lp-label { color: var(--accent); }

  /* SECTION */
  .section-sep { border: none; border-top: 1px solid var(--border); margin: 16px 0; }
  .section-head { font-size: 11px; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 10px; display: flex; align-items: center; gap: 6px; }
  .section-head::after { content: ''; flex: 1; height: 1px; background: var(--border); }

  /* COLOR SWATCHES */
  .color-swatch-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
  .color-swatch { width: 26px; height: 26px; border-radius: 50%; cursor: pointer; border: 2px solid transparent; transition: all 0.14s; outline: 2px solid transparent; outline-offset: 2px; }
  .color-swatch:hover { transform: scale(1.1); }
  .color-swatch.selected { outline-color: var(--accent); transform: scale(1.12); }
  input[type=color] { width: 26px; height: 26px; border-radius: 50%; border: 2px solid var(--border-strong); padding: 1px; background: none; cursor: pointer; }

  /* RANGE */
  .range-row { display: flex; align-items: center; gap: 10px; }
  input[type=range] { flex: 1; accent-color: var(--accent); cursor: pointer; }
  .range-val { min-width: 36px; text-align: right; font-size: 12px; color: var(--accent); font-weight: 700; }

  /* SEARCH BOX */
  .search-box { position: relative; margin-bottom: 8px; }
  .search-box input { padding-left: 32px; }
  .search-icon { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); width: 14px; height: 14px; color: var(--text-dim); pointer-events: none; }

  /* BADGE */
  .badge { display: inline-flex; align-items: center; justify-content: center; background: var(--accent); color: white; font-size: 10px; font-weight: 700; border-radius: 10px; min-width: 18px; height: 18px; padding: 0 5px; }

  /* BUTTONS */
  .btn { padding: 9px 16px; border-radius: var(--radius-xs); border: none; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.15s; display: inline-flex; align-items: center; gap: 6px; }
  .btn-primary { background: var(--accent); color: white; flex: 1; justify-content: center; box-shadow: 0 2px 6px rgba(37,99,235,0.3); }
  .btn-primary:hover { background: var(--accent-hover); transform: translateY(-1px); }
  .btn-ghost { background: var(--surface); color: var(--text-muted); border: 1.5px solid var(--border-strong); }
  .btn-ghost:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-light); }
  .btn-print { background: var(--accent); color: white; font-size: 13px; padding: 9px 18px; border-radius: var(--radius-xs); box-shadow: 0 2px 8px rgba(37,99,235,0.3); }
  .btn-print:hover { background: var(--accent-hover); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(37,99,235,0.4); }

  .prod-list-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }

  /* ── PREVIEW PANE ── */
  .preview-pane { background: #e8edf5; display: flex; flex-direction: column; overflow: hidden; }
  .preview-toolbar { background: var(--surface); border-bottom: 1px solid var(--border); padding: 10px 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-shrink: 0; box-shadow: var(--shadow-sm); }
  .preview-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--text-muted); display: flex; align-items: center; gap: 7px; }
  .live-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--success); box-shadow: 0 0 0 2px rgba(18,183,106,0.2); animation: pulse 2s infinite; }
  @keyframes pulse { 0%,100% { box-shadow: 0 0 0 2px rgba(18,183,106,0.2); } 50% { box-shadow: 0 0 0 5px rgba(18,183,106,0.1); } }

  .preview-scroll { flex: 1; overflow-y: auto; padding: 28px 24px; display: flex; justify-content: center; align-items: flex-start; scrollbar-width: thin; scrollbar-color: var(--border-strong) transparent; }

  /* ── CATALOG PAGE ── */
  #catalog-page { background: white; width: 794px; min-height: 1123px; box-shadow: var(--shadow-lg), 0 0 0 1px rgba(0,0,0,0.05); display: flex; flex-direction: column; font-family: 'Plus Jakarta Sans', sans-serif; position: relative; border-radius: 3px; overflow: hidden; transition: width 0.3s, min-height 0.3s; }

  .cat-header { padding: 18px 28px 14px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; border-bottom: 2px solid #111; }
  .cat-company { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.14em; color: #888; margin-bottom: 3px; }
  .cat-title { font-size: 22px; font-weight: 700; color: #111; line-height: 1.15; font-family: 'Fraunces', serif; }
  .cat-tagline { font-size: 11px; color: #888; margin-top: 2px; }
  .cat-header-right { text-align: right; font-size: 11px; color: #666; line-height: 1.8; }

  .cat-body { flex: 1; padding: 22px 28px; }

  .cat-grid { display: grid; gap: 16px; }
  .cat-grid.cols-1 { grid-template-columns: 1fr; }
  .cat-grid.cols-2 { grid-template-columns: repeat(2, 1fr); }
  .cat-grid.cols-3 { grid-template-columns: repeat(3, 1fr); }
  .cat-grid.cols-4 { grid-template-columns: repeat(4, 1fr); }

  .cat-card { border: 1px solid #e4e7ec; border-radius: 8px; overflow: hidden; background: #fff; }
  .cat-card-img { width: 100%; aspect-ratio: 1; background: #f8f9fb; display: flex; align-items: center; justify-content: center; font-size: 36px; border-bottom: 1px solid #e4e7ec; overflow: hidden;}
  .cat-card-img img { width: 100%; height: 100%; object-fit: cover; }
  .cat-card-body { padding: 12px; }
  .cat-card-brand { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #888; margin-bottom: 3px; }
  .cat-card-name { font-weight: 700; color: #101828; margin-bottom: 6px; line-height: 1.3; }
  .cat-card-price { font-weight: 700; color: #101828; }
  .cat-card-desc { font-size: 11px; color: #667085; margin-top: 4px; line-height: 1.45; }
  .cat-card-badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 5px; }
  .cat-meta-row { display: flex; flex-wrap: wrap; gap: 4px 10px; margin-top: 5px; font-size: 10px; color: #98a2b3; }

  .cat-list { display: flex; flex-direction: column; gap: 10px; }
  .cat-list-row { display: grid; grid-template-columns: 72px 1fr auto; gap: 14px; align-items: center; padding: 12px; border: 1px solid #e4e7ec; border-radius: 8px; }
  .cat-list-img { width: 72px; height: 72px; background: #f8f9fb; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 26px; border: 1px solid #e4e7ec; overflow: hidden;}
  .cat-list-img img { width: 100%; height: 100%; object-fit: cover; }

  .cat-footer { padding: 12px 28px; display: flex; align-items: center; justify-content: space-between; font-size: 10px; color: #aaa; flex-shrink: 0; border-top: 2px solid #111; }
  .cat-watermark { position: absolute; bottom: 70px; right: 28px; font-size: 64px; font-weight: 900; color: rgba(0,0,0,0.04); letter-spacing: 4px; font-family: 'Fraunces', serif; transform: rotate(-15deg); pointer-events: none; user-select: none; }

  .empty-state { padding: 60px 20px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 10px; }
  .empty-icon { font-size: 44px; opacity: 0.25; }
  .empty-title { font-weight: 700; color: #98a2b3; font-size: 15px; }
  .empty-desc { font-size: 12px; color: #c0c8d8; }

  ::-webkit-scrollbar { width: 5px; height: 5px; }
  ::-webkit-scrollbar-track { background: transparent; }
  ::-webkit-scrollbar-thumb { background: var(--border-strong); border-radius: 3px; }
  ::-webkit-scrollbar-thumb:hover { background: var(--text-dim); }
</style>
</head>
<body>

<header class="app-header">
  <div class="logo">
    <div class="logo-icon">📋</div>
    Catalog<span>Craft</span>
  </div>
  <nav class="stepper">
    <div class="step-item active" onclick="goStep(1)"><div class="step-num">1</div><span class="step-label">Products</span></div>
    <div class="step-item" onclick="goStep(2)"><div class="step-num">2</div><span class="step-label">Layout</span></div>
    <div class="step-item" onclick="goStep(3)"><div class="step-num">3</div><span class="step-label">Style</span></div>
    <div class="step-item" onclick="goStep(4)"><div class="step-num">4</div><span class="step-label">Info Fields</span></div>
    <div class="step-item" onclick="goStep(5)"><div class="step-num">5</div><span class="step-label">Header / Footer</span></div>
  </nav>
  <button class="btn btn-print" onclick="triggerPrint()">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
    Print / Export PDF
  </button>
</header>

<div class="app-body">
  <aside class="sidebar">
    <div class="sidebar-inner">

      <!-- STEP 1 -->
      <div class="panel active" id="panel-1">
        <div class="panel-header">
          <div class="panel-title">Select Products</div>
          <div class="panel-desc">Filter by category and brand, then pick products for your catalog.</div>
        </div>
        <div class="field"><label class="field-label">Category</label>
          <select id="sel-category" onchange="filterSubcat()">
            <option value="">All Categories</option>
            @foreach($categories as $id => $name)
                <option value="{{ $name }}">{{ $name }}</option>
            @endforeach
          </select>
        </div>
        <div class="field"><label class="field-label">Sub-Category</label><select id="sel-subcat" onchange="filterProducts()"><option value="">All Sub-Categories</option></select></div>
        <div class="field"><label class="field-label">Brand</label><select id="sel-brand" onchange="filterProducts()"><option value="">All Brands</option>
            @foreach($brands as $brand)
                <option value="{{ $brand }}">{{ $brand }}</option>
            @endforeach
        </select></div>
        <div class="field">
          <label class="field-label">Search</label>
          <div class="search-box">
            <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="search-products" placeholder="Search by name or brand…" oninput="filterProducts()">
          </div>
        </div>
        <div class="field">
          <div class="prod-list-header">
            <label class="field-label" style="margin:0">Products <span class="badge" id="prod-count-badge">0</span></label>
            <div style="display:flex;gap:6px;">
              <button class="btn btn-ghost" style="padding:3px 10px;font-size:11px;" onclick="selectAll()">All</button>
              <button class="btn btn-ghost" style="padding:3px 10px;font-size:11px;" onclick="clearAll()">Clear</button>
            </div>
          </div>
          <div class="product-list" id="product-list"></div>
          <div class="selected-count" id="selected-count">Selected: <b>0</b> products</div>
        </div>
      </div>

      <!-- STEP 2 -->
      <div class="panel" id="panel-2">
        <div class="panel-header"><div class="panel-title">Page Layout</div><div class="panel-desc">Display style, columns, page size, and spacing.</div></div>
        <div class="field">
          <label class="field-label">Display Style</label>
          <div class="layout-grid">
            <div class="layout-card selected" onclick="setLayout('grid',this)">
              <div class="layout-preview" style="grid-template-columns:1fr 1fr;grid-template-rows:1fr 1fr;"><div class="lp-cell"></div><div class="lp-cell"></div><div class="lp-cell"></div><div class="lp-cell"></div></div>
              <div class="lp-label">Grid</div>
            </div>
            <div class="layout-card" onclick="setLayout('list',this)">
              <div class="layout-preview" style="grid-template-columns:1fr;grid-template-rows:repeat(3,1fr);"><div class="lp-cell"></div><div class="lp-cell"></div><div class="lp-cell"></div></div>
              <div class="lp-label">List</div>
            </div>
            <div class="layout-card" onclick="setLayout('magazine',this)">
              <div class="layout-preview" style="grid-template-columns:2fr 1fr;grid-template-rows:1fr 1fr;"><div class="lp-cell" style="grid-row:span 2"></div><div class="lp-cell"></div><div class="lp-cell"></div></div>
              <div class="lp-label">Magazine</div>
            </div>
          </div>
        </div>
        <div class="field"><label class="field-label">Columns (grid mode)</label>
          <div class="chip-group" id="col-chips">
            <div class="chip" onclick="setCols(1,this)">1 Col</div>
            <div class="chip selected" onclick="setCols(2,this)">2 Cols</div>
            <div class="chip" onclick="setCols(3,this)">3 Cols</div>
            <div class="chip" onclick="setCols(4,this)">4 Cols</div>
          </div>
        </div>
        <div class="field"><label class="field-label">Page Size</label>
          <select id="sel-pagesize">
            <option value="A4">A4 (210 × 297 mm)</option>
            <option value="letter">US Letter (8.5 × 11 in)</option>
            <option value="A3">A3 (297 × 420 mm)</option>
            <option value="A5">A5 (148 × 210 mm)</option>
          </select>
        </div>
        <div class="field"><label class="field-label">Orientation</label>
          <div class="chip-group" id="ori-chips">
            <div class="chip selected" onclick="setOrientation('portrait',this)">◻ Portrait</div>
            <div class="chip" onclick="setOrientation('landscape',this)">▭ Landscape</div>
          </div>
        </div>
        <div class="field"><label class="field-label">Margins</label>
          <div class="chip-group" id="margin-chips">
            <div class="chip" onclick="setMargin('narrow',this)">Narrow</div>
            <div class="chip selected" onclick="setMargin('normal',this)">Normal</div>
            <div class="chip" onclick="setMargin('wide',this)">Wide</div>
          </div>
        </div>
        <div class="field"><label class="field-label">Card Gap</label>
          <div class="range-row">
            <input type="range" min="4" max="32" value="16" id="spacing-range" oninput="setSpacing(this.value)">
            <span class="range-val" id="spacing-val">16px</span>
          </div>
        </div>
      </div>

      <!-- STEP 3 -->
      <div class="panel" id="panel-3">
        <div class="panel-header"><div class="panel-title">Typography & Style</div><div class="panel-desc">Fonts, colors, and visual treatment.</div></div>
        <div class="field"><label class="field-label">Heading Font</label>
          <select id="sel-hfont" onchange="updateStyle()">
            <option value="'Fraunces',serif">Fraunces (Elegant)</option>
            <option value="Georgia,serif">Georgia (Classic)</option>
            <option value="'Times New Roman',serif">Times New Roman</option>
            <option value="Helvetica,sans-serif">Helvetica (Clean)</option>
            <option value="'Trebuchet MS',sans-serif">Trebuchet MS</option>
          </select>
        </div>
        <div class="field"><label class="field-label">Body Font</label>
          <select id="sel-bfont" onchange="updateStyle()">
            <option value="'Plus Jakarta Sans',sans-serif">Plus Jakarta Sans</option>
            <option value="Arial,sans-serif">Arial</option>
            <option value="Verdana,sans-serif">Verdana</option>
            <option value="Georgia,serif">Georgia</option>
          </select>
        </div>
        <div class="field"><label class="field-label">Product Name Size</label>
          <div class="range-row">
            <input type="range" min="9" max="20" value="13" id="name-size" oninput="document.getElementById('name-size-val').textContent=this.value+'px';updateStyle()">
            <span class="range-val" id="name-size-val">13px</span>
          </div>
        </div>
        <div class="field"><label class="field-label">Price Size</label>
          <div class="range-row">
            <input type="range" min="9" max="22" value="14" id="price-size" oninput="document.getElementById('price-size-val').textContent=this.value+'px';updateStyle()">
            <span class="range-val" id="price-size-val">14px</span>
          </div>
        </div>
        <div class="field"><label class="field-label">Accent / Header Color</label>
          <div class="color-swatch-row" id="accent-swatches">
            <div class="color-swatch" style="background:#111111;border:1px solid #ccc;" onclick="setAccent('#111111',this)"></div>
            <div class="color-swatch selected" style="background:#2563eb;" onclick="setAccent('#2563eb',this)"></div>
            <div class="color-swatch" style="background:#e53935;" onclick="setAccent('#e53935',this)"></div>
            <div class="color-swatch" style="background:#2e7d32;" onclick="setAccent('#2e7d32',this)"></div>
            <div class="color-swatch" style="background:#f57c00;" onclick="setAccent('#f57c00',this)"></div>
            <div class="color-swatch" style="background:#7c3aed;" onclick="setAccent('#7c3aed',this)"></div>
            <div class="color-swatch" style="background:#0891b2;" onclick="setAccent('#0891b2',this)"></div>
            <input type="color" value="#2563eb" id="custom-accent" onchange="setAccent(this.value,null)" title="Custom">
          </div>
        </div>
        <div class="field"><label class="field-label">Card Background</label>
          <div class="color-swatch-row" id="bg-swatches">
            <div class="color-swatch selected" style="background:#ffffff;border:1.5px solid #d0d5dd;" onclick="setBg('#ffffff',this)"></div>
            <div class="color-swatch" style="background:#fafaf8;border:1px solid #e0e0d8;" onclick="setBg('#fafaf8',this)"></div>
            <div class="color-swatch" style="background:#f0f4ff;" onclick="setBg('#f0f4ff',this)"></div>
            <div class="color-swatch" style="background:#f0fdf4;" onclick="setBg('#f0fdf4',this)"></div>
            <div class="color-swatch" style="background:#fff7ed;" onclick="setBg('#fff7ed',this)"></div>
            <input type="color" value="#ffffff" id="custom-bg" onchange="setBg(this.value,null)" title="Custom">
          </div>
        </div>
        <div class="field"><label class="field-label">Card Style</label>
          <div class="chip-group" id="card-style-chips">
            <div class="chip selected" onclick="setCardStyle('border',this)">Bordered</div>
            <div class="chip" onclick="setCardStyle('shadow',this)">Shadow</div>
            <div class="chip" onclick="setCardStyle('flat',this)">Flat</div>
            <div class="chip" onclick="setCardStyle('minimal',this)">Minimal</div>
          </div>
        </div>
        <div class="field"><label class="field-label">Border Radius</label>
          <div class="range-row">
            <input type="range" min="0" max="20" value="8" id="radius-range" oninput="document.getElementById('radius-val').textContent=this.value+'px';updateStyle()">
            <span class="range-val" id="radius-val">8px</span>
          </div>
        </div>
        <div class="field"><label class="field-label">Image Style</label>
          <div class="chip-group" id="img-style-chips">
            <div class="chip selected" onclick="setImgStyle('square',this)">Square</div>
            <div class="chip" onclick="setImgStyle('rounded',this)">Rounded</div>
            <div class="chip" onclick="setImgStyle('circle',this)">Circle</div>
            <div class="chip" onclick="setImgStyle('none',this)">No Image</div>
          </div>
        </div>
        <hr class="section-sep">
        <div class="section-head">Options</div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Category Badge</div><div class="toggle-desc">Pill label on each card</div></div><label class="toggle"><input type="checkbox" id="tog-badge" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Alternate Row Colors</div><div class="toggle-desc">Subtle stripe in list view</div></div><label class="toggle"><input type="checkbox" id="tog-stripe" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Draft Watermark</div><div class="toggle-desc">Faint background text</div></div><label class="toggle"><input type="checkbox" id="tog-watermark" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
      </div>

      <!-- STEP 4 -->
      <div class="panel" id="panel-4">
        <div class="panel-header"><div class="panel-title">Info Fields</div><div class="panel-desc">Choose what product details to show on each card.</div></div>
        <div class="section-head">Core Details</div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Product Name</div></div><label class="toggle"><input type="checkbox" id="f-name" checked onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Brand</div></div><label class="toggle"><input type="checkbox" id="f-brand" checked onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Price</div></div><label class="toggle"><input type="checkbox" id="f-price" checked onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">SKU / Item Code</div></div><label class="toggle"><input type="checkbox" id="f-sku" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Barcode (EAN/UPC)</div></div><label class="toggle"><input type="checkbox" id="f-barcode" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <hr class="section-sep">
        <div class="section-head">Extended Info</div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Short Description</div></div><label class="toggle"><input type="checkbox" id="f-desc" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Weight / Dimensions</div></div><label class="toggle"><input type="checkbox" id="f-weight" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Stock / Availability</div></div><label class="toggle"><input type="checkbox" id="f-stock" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">MOQ (Min. Order Qty)</div></div><label class="toggle"><input type="checkbox" id="f-moq" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Country of Origin</div></div><label class="toggle"><input type="checkbox" id="f-origin" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Material / Composition</div></div><label class="toggle"><input type="checkbox" id="f-material" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <hr class="section-sep">
        <div class="section-head">Pricing Options</div>
        <div class="field"><label class="field-label">Currency</label>
          <div class="chip-group" id="currency-chips">
            <div class="chip selected" onclick="setCurrency('₹',this)">₹ INR</div>
            <div class="chip" onclick="setCurrency('$',this)">$ USD</div>
            <div class="chip" onclick="setCurrency('€',this)">€ EUR</div>
            <div class="chip" onclick="setCurrency('£',this)">£ GBP</div>
            <div class="chip" onclick="setCurrency('¥',this)">¥ JPY</div>
          </div>
        </div>
        <div class="field"><label class="field-label">Selling Price Group</label>
          <select id="sel-price-group" onchange="changePriceGroup(this.value)">
            <option value="0">Default Retail Price</option>
            @foreach($price_groups as $id => $name)
                <option value="{{ $id }}">{{ $name }}</option>
            @endforeach
          </select>
        </div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Tax Note</div><div class="toggle-desc">"+GST" shown next to price</div></div><label class="toggle"><input type="checkbox" id="f-tax" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Show Discount %</div></div><label class="toggle"><input type="checkbox" id="f-discount" onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
      </div>

      <!-- STEP 5 -->
      <div class="panel" id="panel-5">
        <div class="panel-header"><div class="panel-title">Header & Footer</div><div class="panel-desc">These repeat on every printed page automatically.</div></div>
        <div class="section-head">Header</div>
        <div class="toggle-row" style="margin-bottom:10px;"><div class="toggle-info"><div class="toggle-name">Show Header</div></div><label class="toggle"><input type="checkbox" id="tog-header" checked onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="field"><label class="field-label">Company Name</label><input type="text" id="inp-company" value="{{ session('business.name') }}" oninput="renderCatalog()"></div>
        <div class="field"><label class="field-label">Catalog Title</label><input type="text" id="inp-title" value="Product Catalog 2025" oninput="renderCatalog()"></div>
        <div class="field"><label class="field-label">Tagline</label><input type="text" id="inp-tagline" value="Quality Products at Competitive Prices" oninput="renderCatalog()"></div>
        <div class="field">
          <label class="field-label">Contact Info (right side)</label>
          <input type="text" id="inp-contact" value="Tel: {{ session('business.mobile') }}" oninput="renderCatalog()">
          <input type="text" id="inp-email" value="{{ session('business.email') }}" oninput="renderCatalog()" style="margin-top:6px;">
          <input type="text" id="inp-website" value="" oninput="renderCatalog()" style="margin-top:6px;">
        </div>
        <hr class="section-sep">
        <div class="section-head">Footer</div>
        <div class="toggle-row" style="margin-bottom:10px;"><div class="toggle-info"><div class="toggle-name">Show Footer</div></div><label class="toggle"><input type="checkbox" id="tog-footer" checked onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="field"><label class="field-label">Footer Left Text</label><input type="text" id="inp-footer-left" value="All prices are subject to change without notice." oninput="renderCatalog()"></div>
        <div class="field"><label class="field-label">Footer Center Text</label><input type="text" id="inp-footer-center" placeholder="Optional…" oninput="renderCatalog()"></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Page Number</div></div><label class="toggle"><input type="checkbox" id="tog-pagenum" checked onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
        <div class="toggle-row"><div class="toggle-info"><div class="toggle-name">Print Date</div></div><label class="toggle"><input type="checkbox" id="tog-date" checked onchange="renderCatalog()"><span class="toggle-track"></span></label></div>
      </div>

    </div>
    <div class="sidebar-footer">
      <button class="btn btn-ghost" id="btn-back" onclick="prevStep()" style="display:none">← Back</button>
      <button class="btn btn-primary" id="btn-next" onclick="nextStep()">Next Step →</button>
    </div>
  </aside>

  <!-- PREVIEW -->
  <main class="preview-pane">
    <div class="preview-toolbar">
      <div class="preview-label"><div class="live-dot"></div>Live Preview</div>
      <div style="display:flex;align-items:center;gap:10px;">
        <span style="font-size:11px;color:var(--text-muted);" id="product-summary">0 products selected</span>
        <button class="btn btn-print" onclick="triggerPrint()" style="padding:8px 16px;font-size:12px;">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
          Print / PDF
        </button>
      </div>
    </div>
    <div class="preview-scroll">
      <div id="catalog-page">
        <div id="cat-header-section"></div>
        <div class="cat-body" id="cat-body-section"></div>
        <div id="cat-footer-section"></div>
        <div class="cat-watermark" id="cat-watermark" style="display:none">DRAFT</div>
      </div>
    </div>
  </main>
</div>

<script>
const SUBCATS = @json($subcategories);
const ALL_PRODUCTS = @json($products);
const PRICE_GROUPS = @json($price_groups);

let currentStep=1,filteredProducts=[...ALL_PRODUCTS],selectedIds=new Set();
let selectedPriceGroup="0";
let config={layout:'grid',cols:2,accentColor:'#2563eb',bgColor:'#ffffff',cardStyle:'border',imgStyle:'square',hFont:"'Fraunces',serif",bFont:"'Plus Jakarta Sans',sans-serif",nameSize:13,priceSize:14,borderRadius:8,spacing:16,margin:'normal',currency:'₹',orientation:'portrait'};

function getProductPrice(p) {
  if (selectedPriceGroup !== "0" && p.group_prices && p.group_prices[selectedPriceGroup] !== undefined) {
    return p.group_prices[selectedPriceGroup];
  }
  return p.price;
}

function changePriceGroup(val) {
  selectedPriceGroup = val;
  renderProductList();
  renderCatalog();
}

function goStep(n){
  document.querySelectorAll('.panel').forEach(p=>p.classList.remove('active'));
  document.getElementById(`panel-${n}`).classList.add('active');
  document.querySelectorAll('.step-item').forEach((el,i)=>{
    el.classList.remove('active','done');
    if(i+1<n)el.classList.add('done');
    if(i+1===n)el.classList.add('active');
  });
  currentStep=n;
  document.getElementById('btn-back').style.display=n>1?'':'none';
  document.getElementById('btn-next').textContent=n===5?'✓ Done':'Next Step →';
}
function nextStep(){if(currentStep<5)goStep(currentStep+1);}
function prevStep(){if(currentStep>1)goStep(currentStep-1);}

function filterSubcat(){
  const cat=document.getElementById('sel-category').value;
  const ssel=document.getElementById('sel-subcat');
  ssel.innerHTML='<option value="">All Sub-Categories</option>';
  // Find category ID from name
  const categories = @json($categories);
  let catId = null;
  for(let id in categories){
      if(categories[id] === cat){
          catId = id;
          break;
      }
  }
  if(catId && SUBCATS[catId]) SUBCATS[catId].forEach(s=>ssel.innerHTML+=`<option>${s}</option>`);
  filterProducts();
}

function filterProducts(){
  const cat=document.getElementById('sel-category').value;
  const sub=document.getElementById('sel-subcat').value;
  const brand=document.getElementById('sel-brand').value;
  const q=document.getElementById('search-products').value.toLowerCase();
  filteredProducts=ALL_PRODUCTS.filter(p=>
    (!cat||p.category===cat)&&(!sub||p.subcategory===sub)&&
    (!brand||p.brand===brand)&&
    (!q||p.name.toLowerCase().includes(q)||p.brand.toLowerCase().includes(q))
  );
  renderProductList();renderCatalog();
}

function renderProductList(){
  const list=document.getElementById('product-list');
  list.innerHTML='';
  document.getElementById('prod-count-badge').textContent=filteredProducts.length;
  filteredProducts.forEach(p=>{
    const checked=selectedIds.has(p.id);
    const div=document.createElement('div');
    div.className='product-item'+(checked?' selected':'');
    const thumb = p.image ? `<img src="/uploads/img/${p.image}" alt="">` : p.emoji;
    div.innerHTML=`<input type="checkbox" ${checked?'checked':''} onclick="event.stopPropagation();toggleProduct('${p.id}',this)">
      <div class="product-thumb">${thumb}</div>
      <div class="product-info"><div class="product-name">${p.name}</div><div class="product-meta">${p.brand} · ${p.subcategory}</div></div>
      <div class="product-price">${config.currency}${Number(getProductPrice(p)).toLocaleString('en-IN')}</div>`;
    div.onclick=()=>{const cb=div.querySelector('input');cb.checked=!cb.checked;toggleProduct(p.id,cb);};
    list.appendChild(div);
  });
  updateSelectedCount();
}

function toggleProduct(id,cb){
  if(cb.checked)selectedIds.add(id);else selectedIds.delete(id);
  cb.closest('.product-item')?.classList.toggle('selected',cb.checked);
  updateSelectedCount();renderCatalog();
}
function updateSelectedCount(){
  document.getElementById('selected-count').innerHTML=`Selected: <b>${selectedIds.size}</b> products`;
  document.getElementById('product-summary').textContent=`${selectedIds.size} product${selectedIds.size!==1?'s':''} selected`;
}
function selectAll(){filteredProducts.forEach(p=>selectedIds.add(p.id));renderProductList();renderCatalog();}
function clearAll(){filteredProducts.forEach(p=>selectedIds.delete(p.id));renderProductList();renderCatalog();}

function setLayout(val,el){config.layout=val;document.querySelectorAll('.layout-card').forEach(c=>c.classList.remove('selected'));el.classList.add('selected');renderCatalog();}
function setCols(n,el){config.cols=n;chipSelect(el,'col-chips');renderCatalog();}
function setOrientation(v,el){
  config.orientation=v;chipSelect(el,'ori-chips');
  const page=document.getElementById('catalog-page');
  if(v==='landscape'){page.style.width='1060px';page.style.minHeight='794px';}
  else{page.style.width='794px';page.style.minHeight='1123px';}
}
function setMargin(v,el){
  config.margin=v;chipSelect(el,'margin-chips');
  document.getElementById('cat-body-section').style.padding={narrow:'12px 18px',normal:'22px 28px',wide:'32px 48px'}[v];
}
function setSpacing(v){config.spacing=parseInt(v);document.getElementById('spacing-val').textContent=v+'px';renderCatalog();}
function setAccent(color,el){
  config.accentColor=color;
  if(el){document.querySelectorAll('#accent-swatches .color-swatch').forEach(s=>s.classList.remove('selected'));el.classList.add('selected');}
  renderCatalog();
}
function setBg(color,el){
  config.bgColor=color;
  if(el){document.querySelectorAll('#bg-swatches .color-swatch').forEach(s=>s.classList.remove('selected'));el.classList.add('selected');}
  document.getElementById('catalog-page').style.background=color;
}
function setCardStyle(v,el){config.cardStyle=v;chipSelect(el,'card-style-chips');renderCatalog();}
function setImgStyle(v,el){config.imgStyle=v;chipSelect(el,'img-style-chips');renderCatalog();}
function updateStyle(){
  config.hFont=document.getElementById('sel-hfont').value;
  config.bFont=document.getElementById('sel-bfont').value;
  config.nameSize=parseInt(document.getElementById('name-size').value);
  config.priceSize=parseInt(document.getElementById('price-size').value);
  config.borderRadius=parseInt(document.getElementById('radius-range').value);
  renderCatalog();
}
function setCurrency(v,el){config.currency=v;chipSelect(el,'currency-chips');renderProductList();renderCatalog();}
function chipSelect(el,groupId){document.querySelectorAll(`#${groupId} .chip`).forEach(c=>c.classList.remove('selected'));el.classList.add('selected');}

function renderCatalog(){
  const products=ALL_PRODUCTS.filter(p=>selectedIds.has(p.id));

  // ── HEADER ──
  const showHdr=document.getElementById('tog-header')?.checked??true;
  const hEl=document.getElementById('cat-header-section');
  if(showHdr){
    const company=document.getElementById('inp-company')?.value||'';
    const title=document.getElementById('inp-title')?.value||'';
    const tagline=document.getElementById('inp-tagline')?.value||'';
    const contact=document.getElementById('inp-contact')?.value||'';
    const email=document.getElementById('inp-email')?.value||'';
    const website=document.getElementById('inp-website')?.value||'';
    hEl.innerHTML=`<div class="cat-header" style="border-color:${config.accentColor};font-family:${config.bFont}">
      <div>
        <div class="cat-company" style="color:${config.accentColor}">${company}</div>
        <div class="cat-title" style="font-family:${config.hFont}">${title}</div>
        ${tagline?`<div class="cat-tagline">${tagline}</div>`:''}
      </div>
      <div class="cat-header-right">${contact?`<div>${contact}</div>`:''}${email?`<div>${email}</div>`:''}${website?`<div>${website}</div>`:''}</div>
    </div>`;
  }else{hEl.innerHTML='';}

  // ── BODY ──
  const bodyEl=document.getElementById('cat-body-section');
  bodyEl.style.fontFamily=config.bFont;
  const s={
    name:document.getElementById('f-name')?.checked??true,
    brand:document.getElementById('f-brand')?.checked??true,
    price:document.getElementById('f-price')?.checked??true,
    sku:document.getElementById('f-sku')?.checked??false,
    barcode:document.getElementById('f-barcode')?.checked??false,
    desc:document.getElementById('f-desc')?.checked??false,
    weight:document.getElementById('f-weight')?.checked??false,
    stock:document.getElementById('f-stock')?.checked??false,
    moq:document.getElementById('f-moq')?.checked??false,
    origin:document.getElementById('f-origin')?.checked??false,
    material:document.getElementById('f-material')?.checked??false,
    tax:document.getElementById('f-tax')?.checked??false,
    discount:document.getElementById('f-discount')?.checked??false,
    badge:document.getElementById('tog-badge')?.checked??false,
    stripe:document.getElementById('tog-stripe')?.checked??false,
  };

  if(products.length===0){
    bodyEl.innerHTML=`<div class="empty-state"><div class="empty-icon">📋</div><div class="empty-title">No products selected</div><div class="empty-desc">Go to Step 1 to add products to your catalog</div></div>`;
  }else if(config.layout==='list'){
    bodyEl.innerHTML=`<div class="cat-list">${products.map((p,i)=>{
      const bg=s.stripe&&i%2===0?'background:#f8f9fb;':'';
      const thumb = p.image ? `<img src="/uploads/img/${p.image}" alt="">` : p.emoji;
      const isAvailable = p.stock === 'In Stock' || (typeof p.stock === 'number' && p.stock > 0);
      const stockColor = isAvailable ? '#12b76a' : '#f04438';
      const stockText = (p.stock === 'In Stock' || p.stock === 'Out of Stock') ? p.stock : (isAvailable ? `In Stock (${p.stock})` : 'Out of Stock');
      return `<div class="cat-list-row" style="${bg}border-radius:${config.borderRadius}px;">
        ${config.imgStyle!=='none'?`<div class="cat-list-img" style="border-radius:${config.imgStyle==='circle'?'50%':config.borderRadius+'px'}">${thumb}</div>`:''}
        <div>
          ${s.brand?`<div class="cat-card-brand" style="color:${config.accentColor}">${p.brand}</div>`:''}
          ${s.name?`<div class="cat-card-name" style="font-size:${config.nameSize}px;font-family:${config.hFont}">${p.name}</div>`:''}
          ${s.desc?`<div class="cat-card-desc">${p.desc}</div>`:''}
          <div class="cat-meta-row">
            ${s.sku?`<span>SKU: <b>${p.sku}</b></span>`:''}
            ${s.weight?`<span>⚖️ ${p.weight}</span>`:''}
            ${s.stock?`<span style="color:${stockColor}">● ${stockText}</span>`:''}
            ${s.moq?`<span>MOQ: ${p.moq}</span>`:''}
            ${s.origin?`<span>🌍 ${p.origin}</span>`:''}
            ${s.material?`<span>${p.material}</span>`:''}
          </div>
        </div>
        <div style="text-align:right;white-space:nowrap;padding-left:8px;">
          ${s.price?`<div class="cat-card-price" style="font-size:${config.priceSize}px;color:${config.accentColor}">${config.currency}${Number(getProductPrice(p)).toLocaleString('en-IN')}${s.tax?'<span style="font-size:9px;color:#98a2b3;font-weight:400"> +GST</span>':''}</div>`:''}
          ${s.discount?`<div style="font-size:11px;color:#f04438;margin-top:2px;">-15% off</div>`:''}
          ${s.barcode?`<div style="font-size:9px;color:#c0c8d8;margin-top:4px;font-family:monospace">${p.barcode}</div>`:''}
        </div>
      </div>`;
    }).join('')}</div>`;
  }else{
    const gClass=config.layout==='magazine'?'':'cols-'+config.cols;
    const gStyle=config.layout==='magazine'?'grid-template-columns:2fr 1fr 1fr;':'';
    const csMap={
      border:`border:1px solid #e4e7ec;box-shadow:none;`,
      shadow:`border:none;box-shadow:0 2px 10px rgba(16,24,40,0.1);`,
      flat:`border:none;box-shadow:none;background:#f8f9fb;`,
      minimal:`border:none;border-bottom:1.5px solid #e4e7ec;border-radius:0;box-shadow:none;`,
    };
    const cs=csMap[config.cardStyle]||csMap.border;
    bodyEl.innerHTML=`<div class="cat-grid ${gClass}" style="gap:${config.spacing}px;${gStyle}">${products.map((p,idx)=>{
      const big=config.layout==='magazine'&&idx===0;
      const br=config.cardStyle==='minimal'?0:config.borderRadius;
      const thumb = p.image ? `<img src="/uploads/img/${p.image}" alt="">` : p.emoji;
      const isAvailable = p.stock === 'In Stock' || (typeof p.stock === 'number' && p.stock > 0);
      const stockColor = isAvailable ? '#12b76a' : '#f04438';
      const stockText = (p.stock === 'In Stock' || p.stock === 'Out of Stock') ? p.stock : (isAvailable ? `In Stock (${p.stock})` : 'Out of Stock');
      return `<div class="cat-card" style="${cs}border-radius:${br}px;background:${config.bgColor};${big?'grid-row:span 2;':''}">
        ${config.imgStyle!=='none'?`<div class="cat-card-img" style="font-size:${big?48:32}px;aspect-ratio:${big?'4/3':'1'};${config.imgStyle==='circle'?'border-radius:50%;margin:10px auto;width:calc(100% - 20px);':''}">${thumb}</div>`:''}
        <div class="cat-card-body" style="padding:${big?14:10}px;">
          ${s.badge?`<span class="cat-card-badge" style="background:${config.accentColor}18;color:${config.accentColor};border:1px solid ${config.accentColor}30">${p.subcategory}</span>`:''}
          ${s.brand?`<div class="cat-card-brand" style="color:${config.accentColor}">${p.brand}</div>`:''}
          ${s.name?`<div class="cat-card-name" style="font-size:${config.nameSize}px;font-family:${config.hFont}">${p.name}</div>`:''}
          ${s.desc?`<div class="cat-card-desc">${p.desc}</div>`:''}
          <div class="cat-meta-row">
            ${s.sku?`<span>SKU: ${p.sku}</span>`:''}
            ${s.barcode?`<span style="font-family:monospace">${p.barcode}</span>`:''}
            ${s.weight?`<span>⚖️ ${p.weight}</span>`:''}
            ${s.stock?`<span style="color:${stockColor}">● ${stockText}</span>`:''}
            ${s.moq?`<span>MOQ: ${p.moq}</span>`:''}
            ${s.origin?`<span>🌍 ${p.origin}</span>`:''}
            ${s.material?`<span>${p.material}</span>`:''}
          </div>
          ${s.price?`<div style="margin-top:8px;display:flex;align-items:baseline;gap:6px;">
            <div class="cat-card-price" style="font-size:${config.priceSize}px;color:${config.accentColor}">${config.currency}${Number(getProductPrice(p)).toLocaleString('en-IN')}</div>
            ${s.tax?`<span style="font-size:9px;color:#98a2b3">+GST</span>`:''}
            ${s.discount?`<span style="font-size:11px;color:#f04438;font-weight:600">-15%</span>`:''}
          </div>`:''}
        </div>
      </div>`;
    }).join('')}</div>`;
  }

  // ── FOOTER ──
  const showFtr=document.getElementById('tog-footer')?.checked??true;
  const fEl=document.getElementById('cat-footer-section');
  if(showFtr){
    const fl=document.getElementById('inp-footer-left')?.value||'';
    const fc=document.getElementById('inp-footer-center')?.value||'';
    const showPg=document.getElementById('tog-pagenum')?.checked??true;
    const showDt=document.getElementById('tog-date')?.checked??true;
    const ds=new Date().toLocaleDateString('en-IN',{day:'2-digit',month:'short',year:'numeric'});
    fEl.innerHTML=`<div class="cat-footer" style="border-color:${config.accentColor};font-family:${config.bFont}">
      <span>${fl}</span><span>${fc}</span>
      <span style="display:flex;gap:8px;align-items:center;">
        ${showDt?`<span>${ds}</span>`:''}
        ${showDt&&showPg?`<span style="color:#d0d5dd">|</span>`:''}
        ${showPg?`<span>Page 1</span>`:''}
      </span>
    </div>`;
  }else{fEl.innerHTML='';}

  const wm=document.getElementById('cat-watermark');
  if(wm)wm.style.display=document.getElementById('tog-watermark')?.checked?'':'none';
}

function triggerPrint(){
  const pageSize=document.getElementById('sel-pagesize')?.value||'A4';
  const orient=config.orientation==='landscape'?' landscape':'';
  const accentColor=config.accentColor;
  const bgColor=config.bgColor;
  const hFont=config.hFont;
  const bFont=config.bFont;
  const spacing=config.spacing;
  const cardRadius=config.borderRadius;
  const nameSize=config.nameSize;
  const priceSize=config.priceSize;
  const currency=config.currency;

  const headerHTML=document.getElementById('cat-header-section').innerHTML;
  const footerHTML=document.getElementById('cat-footer-section').innerHTML;
  const bodyHTML=document.getElementById('cat-body-section').innerHTML;
  const bodyPad=document.getElementById('cat-body-section').style.padding||'22px 28px';
  const gridCols=config.cols;
  const layout=config.layout;
  const cardStyle=config.cardStyle;

  const csMap={
    border:`border:1px solid #e4e7ec;box-shadow:none;`,
    shadow:`border:none;box-shadow:0 2px 10px rgba(16,24,40,0.1);`,
    flat:`border:none;box-shadow:none;background:#f8f9fb;`,
    minimal:`border:none;border-bottom:1.5px solid #e4e7ec;border-radius:0;box-shadow:none;`,
  };

  const pw=window.open('','_blank','width=960,height=800');
  pw.document.write(`<!DOCTYPE html><html><head>
<meta charset="UTF-8"><title>Catalog Print</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,300;9..144,600;9..144,700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:white;-webkit-print-color-adjust:exact;print-color-adjust:exact;}

/* Header and footer repeat on every page via fixed positioning */
.print-running-header{
  position:fixed;top:0;left:0;right:0;
  background:white;z-index:9999;
  -webkit-print-color-adjust:exact;print-color-adjust:exact;
}
.print-running-footer{
  position:fixed;bottom:0;left:0;right:0;
  background:white;z-index:9999;
  -webkit-print-color-adjust:exact;print-color-adjust:exact;
}

/* Table approach for consistent spacing on every page */
table { width: 100%; border-collapse: collapse; }
.header-spacer { height: 90px; } 
.footer-spacer { height: 60px; }

.print-content{
  padding:${bodyPad};
  width: 100%;
}

@page{
  size:${pageSize}${orient};
  margin:0;
}

/* Catalog header */
.cat-header{padding:14px 28px 12px;display:flex;align-items:center;justify-content:space-between;border-bottom:2px solid ${accentColor};font-family:${bFont};}
.cat-company{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.14em;color:${accentColor};margin-bottom:2px;}
.cat-title{font-size:20px;font-weight:700;color:#111;font-family:${hFont};}
.cat-tagline{font-size:11px;color:#888;margin-top:2px;}
.cat-header-right{text-align:right;font-size:11px;color:#666;line-height:1.8;}

/* Catalog footer */
.cat-footer{padding:10px 28px;display:flex;align-items:center;justify-content:space-between;border-top:2px solid ${accentColor};font-size:10px;color:#aaa;font-family:${bFont};}

/* Grid */
.cat-grid{display:grid;gap:${spacing}px;}
.cat-grid.cols-1{grid-template-columns:1fr;}
.cat-grid.cols-2{grid-template-columns:repeat(2,1fr);}
.cat-grid.cols-3{grid-template-columns:repeat(3,1fr);}
.cat-grid.cols-4{grid-template-columns:repeat(4,1fr);}
.cat-grid[style*="2fr 1fr 1fr"]{grid-template-columns:2fr 1fr 1fr;}

/* Cards */
.cat-card{overflow:hidden;break-inside:avoid;background:${bgColor};${csMap[cardStyle]||csMap.border}border-radius:${cardStyle==='minimal'?0:cardRadius}px;}
.cat-card-img{width:100%;aspect-ratio:1;background:#f8f9fb;display:flex;align-items:center;justify-content:center;font-size:36px;border-bottom:1px solid #e4e7ec;}
.cat-card-body{padding:10px 12px;}
.cat-card-brand{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:${accentColor};margin-bottom:3px;}
.cat-card-name{font-weight:700;color:#101828;margin-bottom:6px;line-height:1.3;font-family:${hFont};font-size:${nameSize}px;}
.cat-card-price{font-weight:700;color:${accentColor};font-size:${priceSize}px;margin-top:8px;}
.cat-card-desc{font-size:11px;color:#667085;margin-top:4px;line-height:1.45;}
.cat-card-img img { width: 100%; height: 100%; object-fit: cover; }
.cat-meta-row{display:flex;flex-wrap:wrap;gap:4px 10px;margin-top:5px;font-size:10px;color:#98a2b3;}
.cat-card-badge{display:inline-block;padding:2px 8px;border-radius:4px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:5px;}

/* List */
.cat-list{display:flex;flex-direction:column;gap:10px;}
.cat-list-row{display:grid;grid-template-columns:72px 1fr auto;gap:14px;align-items:center;padding:12px;border:1px solid #e4e7ec;border-radius:${cardRadius}px;break-inside:avoid;}
.cat-list-img{width:72px;height:72px;background:#f8f9fb;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:26px;border:1px solid #e4e7ec;}
.cat-list-img img { width: 100%; height: 100%; object-fit: cover; }

/* Page number counter */
@page { counter-increment: page; }
.page-num::after { content: counter(page); }

.no-print{display:none!important;}
@media print{.no-print{display:none!important;}}
</style>
</head><body>

<div class="print-running-header">${headerHTML}</div>
<div class="print-running-footer">${footerHTML}</div>

<table>
  <thead><tr><td><div class="header-spacer"></div></td></tr></thead>
  <tbody>
    <tr>
      <td>
        <div class="print-content">${bodyHTML}</div>
      </td>
    </tr>
  </tbody>
  <tfoot><tr><td><div class="footer-spacer"></div></td></tr></tfoot>
</table>

<div class="no-print" style="position:fixed;top:12px;right:12px;z-index:99999;">
  <button onclick="window.print()" style="padding:10px 24px;background:#2563eb;color:white;border:none;border-radius:8px;font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 4px 14px rgba(37,99,235,0.4);">
    🖨️ Print / Save as PDF
  </button>
</div>

<script>window.onload=function(){setTimeout(()=>window.print(),900);};<\/script>
</body></html>`);
  pw.document.close();
}

// Init
renderProductList();
renderCatalog();
setTimeout(()=>{
  ALL_PRODUCTS.slice(0,8).forEach(p=>selectedIds.add(p.id));
  renderProductList();renderCatalog();
},80);
</script>
</body>
</html>
