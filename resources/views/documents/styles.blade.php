{{-- Shared print styles for official documents (receipt, certificate, transcript, results). --}}
<style>
    @font-face { font-family: 'Kalpurush'; src: url('{{ asset('fonts/kalpurush.ttf') }}') format('truetype'); font-display: swap; }
    :root { --ink: #0f172a; --muted: #475569; --line: #cbd5e1; --soft: #f8fafc; --brand: #065f46; }
    * { box-sizing: border-box; }
    body { font-family: 'Inter', 'Kalpurush', 'Hind Siliguri', 'Noto Sans Bengali', 'DejaVu Sans', sans-serif; color: var(--ink); margin: 0; background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .lh { display: flex; align-items: center; gap: 14px; border-bottom: 3px double var(--ink); padding-bottom: 10px; margin-bottom: 14px; }
    .lh-logo { width: 64px; height: 64px; object-fit: contain; flex-shrink: 0; }
    .lh-mark { width: 64px; height: 64px; border-radius: 50%; background: var(--brand); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 700; flex-shrink: 0; }
    .lh-text { flex: 1; text-align: center; }
    .lh-name { margin: 0; font-size: 21px; font-weight: 800; letter-spacing: 0.01em; }
    .lh-name-bn { margin: 2px 0 0; font-size: 15px; font-weight: 700; color: var(--brand); }
    .lh-meta { margin: 3px 0 0; font-size: 10.5px; color: var(--muted); }
    .lh-spacer { width: 64px; flex-shrink: 0; }
    .doc-title { text-align: center; margin: 0 0 14px; }
    .doc-title span { display: inline-block; border: 1.5px solid var(--ink); padding: 4px 18px; border-radius: 999px; font-size: 12px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; background: #f1f5f9; }
    .seal { width: 92px; height: 92px; border: 2px dashed #94a3b8; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 9px; color: #94a3b8; text-align: center; text-transform: uppercase; letter-spacing: 0.05em; }
    .verify { font-size: 9px; color: var(--muted); text-align: center; margin-top: 10px; }
    .toolbar { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #f1f5f9; border-bottom: 1px solid var(--line); font-family: sans-serif; }
    .toolbar button, .toolbar a { border: 1px solid var(--ink); background: #fff; display: inline-flex; align-items: center; min-height: 44px; padding: 6px 16px; border-radius: 6px; font-size: 13px; cursor: pointer; color: var(--ink); text-decoration: none; }
    .toolbar button.primary { background: var(--brand); border-color: var(--brand); color: #fff; }
    .sign-row { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px; margin-top: 34px; }
    .sign-box { flex: 0 0 190px; text-align: center; }
    .sign-ink { height: 54px; display: flex; align-items: flex-end; justify-content: center; }
    .sign-img { max-height: 54px; max-width: 180px; object-fit: contain; mix-blend-mode: multiply; transform: rotate(-3deg); }
    .sign-line { border-top: 1px solid #334155; padding-top: 4px; display: flex; flex-direction: column; gap: 1px; }
    .sign-name { font-size: 11px; font-weight: 700; }
    .sign-label { font-size: 10.5px; color: var(--muted); }
    .sign-seal { flex: 0 0 auto; transform: rotate(-9deg); margin-bottom: -6px; }
    .watermark { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; z-index: 0; }
    .watermark img, .watermark div { width: 46%; opacity: 0.06; }
    .guilloche { background-image: repeating-radial-gradient(circle at 50% 50%, rgba(6,95,70,0.05) 0 1px, transparent 1px 7px); }
    @media print { .toolbar { display: none !important; } }
</style>
