<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>In tem QR tài sản ({{ count($labels) }} tem)</title>
    <style id="dynamic-page-style"></style>
    <style>
        :root {
            --label-w: 50mm;
            --label-h: 30mm;
            --qr-size: 20.5mm;
            --pad: 2mm;
            --gap-inner: 2mm;
            --lbl-size: 5.6pt;
            --val-size: 7.8pt;
            --cols: 1;
            --col-gap: 2mm;
            --offset-x: 0mm;
            --offset-y: 0mm;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            background: #f1f5f9;
            color: #111827;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 30;
            background: #0f172a;
            color: #fff;
            padding: 10px 18px;
            box-shadow: 0 2px 10px rgba(0,0,0,.2);
        }
        .toolbar-top {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }
        .toolbar-title {
            font-weight: 700;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .badge-count {
            background: #1d4ed8;
            color: #fff;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 999px;
        }
        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .config-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 10px;
            padding-top: 10px;
            border-top: 1px solid #1e293b;
            font-size: 12px;
        }
        .field-group {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .field-group label {
            color: #94a3b8;
            font-size: 11px;
            font-weight: 500;
        }
        .toolbar select, .toolbar input {
            background: #1e293b;
            color: #fff;
            border: 1px solid #334155;
            border-radius: 6px;
            padding: 5px 7px;
            font-size: 12px;
            height: 30px;
        }
        .toolbar input[type="number"] {
            width: 66px;
            text-align: center;
        }
        .btn {
            border: none;
            border-radius: 6px;
            padding: 0 12px;
            height: 30px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-success { background: #059669; color: #fff; }
        .btn-success:hover { background: #047857; }
        .btn-secondary { background: #334155; color: #e2e8f0; }
        .btn-secondary:hover { background: #475569; }
        .tip-bar {
            background: #1e293b;
            color: #cbd5e1;
            font-size: 11.5px;
            padding: 6px 18px;
            border-top: 1px solid #334155;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
        }

        .preview-stage {
            padding: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }
        .label-row {
            display: flex;
            gap: var(--col-gap);
            align-items: center;
        }

        .sticker {
            width: var(--label-w);
            height: var(--label-h);
            background: #ffffff;
            border-radius: 2.5mm;
            padding: var(--pad);
            display: flex;
            align-items: center;
            gap: var(--gap-inner);
            border: 1px dashed #cbd5e1;
            box-shadow: 0 1px 4px rgba(0,0,0,.08);
            overflow: hidden;
            position: relative;
        }
        .sticker-inner {
            display: flex;
            align-items: center;
            gap: var(--gap-inner);
            width: 100%;
            height: 100%;
            transform: translate(var(--offset-x), var(--offset-y));
        }

        .qr-box {
            width: var(--qr-size);
            height: var(--qr-size);
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .qr-box svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .info-box {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 1.1mm;
            line-height: 1.08;
            font-family: 'Arial Narrow', 'Roboto Condensed', 'Segoe UI', Arial, sans-serif;
        }
        .field-label {
            font-size: var(--lbl-size);
            color: #4b5563;
            font-weight: 500;
            letter-spacing: -0.01em;
        }
        .field-value {
            font-size: var(--val-size);
            color: #111827;
            font-weight: 700;
            white-space: nowrap;
            letter-spacing: -0.02em;
        }

        @media print {
            html, body {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print { display: none !important; }
            .preview-stage {
                padding: 0 !important;
                display: block !important;
                gap: 0 !important;
            }
            .sticker {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }
            .mode-thermal .label-row {
                page-break-after: always;
                break-after: page;
            }
            .mode-thermal .label-row:last-child {
                page-break-after: auto;
                break-after: auto;
            }
            .mode-a4 .preview-stage {
                display: flex !important;
                flex-wrap: wrap !important;
                flex-direction: row !important;
                align-items: flex-start !important;
                justify-content: flex-start !important;
                gap: 3mm !important;
            }
            .mode-a4 .label-row {
                display: contents !important;
            }
            .mode-a4 .sticker {
                border: 0.3pt solid #d1d5db !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body class="mode-thermal">
    <div class="toolbar no-print">
        <div class="toolbar-top">
            <div class="toolbar-title">
                <span>In tem QR tài sản (SATO CL / Máy in tem nhiệt)</span>
                <span class="badge-count" id="totalBadge">{{ count($labels) }} tem</span>
            </div>
            <div class="toolbar-actions">
                <form method="GET" action="{{ route('assets.print-qr-labels') }}" style="display:inline-flex; gap:6px; align-items:center;">
                    <input type="hidden" name="ids" value="{{ $idsParam }}">
                    <select name="qr_mode" onchange="this.form.submit()" title="Nội dung mã QR">
                        <option value="url" @selected($qrMode === 'url')>QR: Link mở trang máy</option>
                        <option value="code" @selected($qrMode === 'code')>QR: Mã IS / Asset Code</option>
                    </select>
                    <input type="text" name="inventory_date" value="{{ $customDate }}" placeholder="Ngày kiểm kê (mặc định: ngày nhận)" style="width: 190px;">
                    <button type="submit" class="btn btn-secondary">Cập nhật dữ liệu</button>
                </form>
                <button type="button" class="btn btn-success" onclick="exportBarTenderCsv()" title="Xuất CSV để in bằng BarTender / NiceLabel">⬇ Xuất CSV (BarTender/SATO)</button>
                <button type="button" class="btn btn-primary" onclick="window.print()">🖨 In tem ngay</button>
            </div>
        </div>

        <div class="config-grid">
            <div class="field-group">
                <label>Mẫu nhanh</label>
                <select id="cfgPreset" onchange="applyPreset(this.value)">
                    <option value="custom">Tùy chỉnh (SATO CL)</option>
                    <option value="50x30_1">SATO 50×30mm (1 tem/hàng)</option>
                    <option value="50x30_2">SATO 50×30mm (2 tem/hàng)</option>
                    <option value="40x25_1">SATO 40×25mm (1 tem/hàng)</option>
                    <option value="40x25_2">SATO 40×25mm (2 tem/hàng)</option>
                    <option value="35x22_3">SATO 35×22mm (3 tem/hàng)</option>
                    <option value="60x35_1">SATO 60×35mm (1 tem/hàng)</option>
                    <option value="a4">Giấy A4 (nhiều tem)</option>
                </select>
            </div>

            <div class="field-group">
                <label>Rộng (mm)</label>
                <input type="number" id="cfgW" step="0.5" min="20" max="150" value="50" oninput="applyConfig()">
            </div>

            <div class="field-group">
                <label>Cao (mm)</label>
                <input type="number" id="cfgH" step="0.5" min="15" max="100" value="30" oninput="applyConfig()">
            </div>

            <div class="field-group">
                <label>Tem/hàng</label>
                <select id="cfgCols" onchange="applyConfig()">
                    <option value="1">1 tem</option>
                    <option value="2">2 tem</option>
                    <option value="3">3 tem</option>
                    <option value="a4">Lưới A4</option>
                </select>
            </div>

            <div class="field-group">
                <label>Gap ngang (mm)</label>
                <input type="number" id="cfgColGap" step="0.5" min="0" max="15" value="2" oninput="applyConfig()">
            </div>

            <div class="field-group">
                <label>Cỡ QR (mm)</label>
                <input type="number" id="cfgQr" step="0.5" min="10" max="50" value="20.5" oninput="applyConfig()">
            </div>

            <div class="field-group">
                <label>Cỡ chữ (pt)</label>
                <input type="number" id="cfgFont" step="0.2" min="5" max="14" value="7.8" oninput="applyConfig()">
            </div>

            <div class="field-group">
                <label>Lệch X (mm)</label>
                <input type="number" id="cfgOffX" step="0.5" min="-10" max="10" value="0" oninput="applyConfig()">
            </div>

            <div class="field-group">
                <label>Lệch Y (mm)</label>
                <input type="number" id="cfgOffY" step="0.5" min="-10" max="10" value="0" oninput="applyConfig()">
            </div>

            <div class="field-group">
                <label>Số bản/máy</label>
                <input type="number" id="cfgCopies" step="1" min="1" max="10" value="1" oninput="applyConfig()">
            </div>

            <div class="field-group">
                <label>&nbsp;</label>
                <button type="button" class="btn btn-secondary" onclick="resetConfig()">Mặc định</button>
            </div>
        </div>
    </div>

    <div class="tip-bar no-print">
        <span>💡 <b>Mẹo in SATO CL từ trình duyệt:</b> Chọn máy in <b>SATO CL</b> → <b>Lề (Margins): Không (None)</b> → <b>Tỷ lệ (Scale): 100%</b>. Cấu hình của bạn tự động được lưu cho lần in sau.</span>
        <span id="saveStatus" style="color:#34d399;"></span>
    </div>

    <div class="preview-stage" id="stage"></div>

    <script>
        const STORAGE_KEY = 'assetcore_sato_qr_config_v1';
        const RAW_LABELS = @json($labels);
        const QR_MODE = @json($qrMode);

        const PRESETS = {
            '50x30_1': { w: 50, h: 30, cols: '1', colGap: 2, qr: 20.5, font: 7.8, offX: 0, offY: 0 },
            '50x30_2': { w: 50, h: 30, cols: '2', colGap: 2, qr: 20.5, font: 7.8, offX: 0, offY: 0 },
            '40x25_1': { w: 40, h: 25, cols: '1', colGap: 2, qr: 16.5, font: 6.6, offX: 0, offY: 0 },
            '40x25_2': { w: 40, h: 25, cols: '2', colGap: 2, qr: 16.5, font: 6.6, offX: 0, offY: 0 },
            '35x22_3': { w: 35, h: 22, cols: '3', colGap: 2, qr: 14.5, font: 5.8, offX: 0, offY: 0 },
            '60x35_1': { w: 60, h: 35, cols: '1', colGap: 2, qr: 25, font: 9.2, offX: 0, offY: 0 },
            'a4':      { w: 50, h: 30, cols: 'a4', colGap: 3, qr: 20.5, font: 7.8, offX: 0, offY: 0 },
        };

        function readConfigFromInputs() {
            return {
                w: parseFloat(document.getElementById('cfgW').value) || 50,
                h: parseFloat(document.getElementById('cfgH').value) || 30,
                cols: document.getElementById('cfgCols').value || '1',
                colGap: parseFloat(document.getElementById('cfgColGap').value) || 0,
                qr: parseFloat(document.getElementById('cfgQr').value) || 20.5,
                font: parseFloat(document.getElementById('cfgFont').value) || 7.8,
                offX: parseFloat(document.getElementById('cfgOffX').value) || 0,
                offY: parseFloat(document.getElementById('cfgOffY').value) || 0,
                copies: Math.max(1, parseInt(document.getElementById('cfgCopies').value, 10) || 1),
            };
        }

        function writeConfigToInputs(cfg) {
            document.getElementById('cfgW').value = cfg.w;
            document.getElementById('cfgH').value = cfg.h;
            document.getElementById('cfgCols').value = cfg.cols;
            document.getElementById('cfgColGap').value = cfg.colGap;
            document.getElementById('cfgQr').value = cfg.qr;
            document.getElementById('cfgFont').value = cfg.font;
            document.getElementById('cfgOffX').value = cfg.offX;
            document.getElementById('cfgOffY').value = cfg.offY;
            document.getElementById('cfgCopies').value = cfg.copies || 1;
        }

        function applyPreset(key) {
            if (!PRESETS[key]) return;
            const currentCopies = Math.max(1, parseInt(document.getElementById('cfgCopies').value, 10) || 1);
            writeConfigToInputs({ ...PRESETS[key], copies: currentCopies });
            applyConfig();
        }

        function resetConfig() {
            localStorage.removeItem(STORAGE_KEY);
            document.getElementById('cfgPreset').value = '50x30_1';
            writeConfigToInputs({ ...PRESETS['50x30_1'], copies: 1 });
            applyConfig(false);
            document.getElementById('saveStatus').textContent = 'Đã khôi phục mặc định';
        }

        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, s => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[s]));
        }

        function renderLabels(cfg) {
            const stage = document.getElementById('stage');
            const expanded = [];
            for (const item of RAW_LABELS) {
                for (let c = 0; c < cfg.copies; c++) {
                    expanded.push(item);
                }
            }

            document.getElementById('totalBadge').textContent = expanded.length + ' tem';

            const colsNum = cfg.cols === 'a4' ? 3 : Math.max(1, parseInt(cfg.cols, 10) || 1);
            let html = '';

            for (let i = 0; i < expanded.length; i += colsNum) {
                const slice = expanded.slice(i, i + colsNum);
                html += '<div class="label-row">';
                for (const label of slice) {
                    html += `
                        <div class="sticker">
                            <div class="sticker-inner">
                                <div class="qr-box">${label.qr_svg}</div>
                                <div class="info-box">
                                    <div>
                                        <div class="field-label">IS Code</div>
                                        <div class="field-value">${escapeHtml(label.is_code)}</div>
                                    </div>
                                    <div>
                                        <div class="field-label">Asset Code</div>
                                        <div class="field-value">${escapeHtml(label.asset_code)}</div>
                                    </div>
                                    <div>
                                        <div class="field-label">Inventory Code</div>
                                        <div class="field-value">${escapeHtml(label.inventory_date)}</div>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                }
                html += '</div>';
            }

            stage.innerHTML = html;
        }

        function applyConfig(save = true) {
            const cfg = readConfigFromInputs();
            const root = document.documentElement;
            const pad = Math.max(1.2, Math.round(cfg.h * 0.065 * 10) / 10);
            const lblSize = Math.max(4.5, Math.round(cfg.font * 0.72 * 10) / 10);

            root.style.setProperty('--label-w', cfg.w + 'mm');
            root.style.setProperty('--label-h', cfg.h + 'mm');
            root.style.setProperty('--qr-size', cfg.qr + 'mm');
            root.style.setProperty('--pad', pad + 'mm');
            root.style.setProperty('--gap-inner', pad + 'mm');
            root.style.setProperty('--val-size', cfg.font + 'pt');
            root.style.setProperty('--lbl-size', lblSize + 'pt');
            root.style.setProperty('--col-gap', cfg.colGap + 'mm');
            root.style.setProperty('--offset-x', cfg.offX + 'mm');
            root.style.setProperty('--offset-y', cfg.offY + 'mm');

            const isA4 = cfg.cols === 'a4';
            document.body.className = isA4 ? 'mode-a4' : 'mode-thermal';

            const pageStyle = document.getElementById('dynamic-page-style');
            if (isA4) {
                pageStyle.textContent = `@page { size: A4 portrait; margin: 8mm; }`;
            } else {
                const colsNum = Math.max(1, parseInt(cfg.cols, 10) || 1);
                const pageW = (cfg.w * colsNum) + (cfg.colGap * (colsNum - 1));
                pageStyle.textContent = `@page { size: ${pageW}mm ${cfg.h}mm; margin: 0; }`;
            }

            renderLabels(cfg);

            if (save) {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(cfg));
                document.getElementById('saveStatus').textContent = '✓ Đã tự lưu cấu hình SATO';
            }
        }

        function exportBarTenderCsv() {
            const headers = ['IS_Code', 'Asset_Code', 'Inventory_Code', 'QR_Content'];
            const rows = [headers.join(',')];
            const origin = window.location.origin;

            for (const item of RAW_LABELS) {
                const qrContent = QR_MODE === 'code'
                    ? `IS: ${item.is_code} | Asset: ${item.asset_code} | Date: ${item.inventory_date}`
                    : `${origin}/q/${item.id}`;
                const cols = [item.is_code, item.asset_code, item.inventory_date, qrContent]
                    .map(v => '"' + String(v ?? '').replace(/"/g, '""') + '"');
                rows.push(cols.join(','));
            }

            const blob = new Blob(['\uFEFF' + rows.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'sato_qr_labels_' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        // Load saved SATO config on page open
        (function init() {
            try {
                const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
                if (saved && saved.w && saved.h) {
                    writeConfigToInputs(saved);
                }
            } catch (e) {}
            applyConfig(false);
        })();
    </script>
</body>
</html>
