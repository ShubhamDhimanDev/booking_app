{{-- Blog theme. Everything is scoped to .blog / .bl-* so the site header and footer are unaffected. --}}
<style>
    .blog {
        margin-top: 25px;
        --ink:#1d1a2b; --muted:#59546e; --paper:#fbf8f3; --card:#fff;
        --night:#1b1638; --night-2:#2a2152; --gold:#c9962e; --gold-dk:#8a6212; --gold-soft:#f6ebcf;
        --line:#e8e1d3; --r:16px;
        --serif:"Iowan Old Style","Palatino Linotype",Palatino,Georgia,serif;
        --sans:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;
        display:block; font-family:var(--sans); color:var(--ink); background:var(--paper); line-height:1.75; font-size:18px;
    }
    html { scroll-behavior:smooth; scroll-padding-top:84px; }
    .blog :where(h1,h2,h3,p,ul,ol,figure,blockquote) { margin:0; padding:0; }
    .blog img { max-width:100%; height:auto; display:block; }
    .blog a { color:var(--gold-dk); text-underline-offset:3px; }
    .blog a:hover { color:var(--night); }
    .blog :focus-visible { outline:3px solid #c9962e; outline-offset:2px; border-radius:4px; }
    .bl-skip { position:absolute; left:-999px; top:8px; background:#c9962e; color:#1b1638; padding:8px 14px; border-radius:8px; z-index:99; }
    .bl-skip:focus { left:8px; }
    .bl-wrap { max-width:1180px; margin:0 auto; padding:0 24px; }
    .bl-muted { color:var(--muted); }
    .bl-preview { background:#b45309; color:#fff; text-align:center; font-size:.9rem; padding:8px 16px; }

    .blog .bl-btn { display:inline-block; padding:13px 24px; border-radius:999px; font:600 .95rem var(--sans); text-decoration:none; border:0; cursor:pointer; transition:transform .15s; }
    .blog .bl-btn:hover { transform:translateY(-2px); }
    .blog .bl-btn-gold, .blog .bl-btn-gold:hover { background:var(--gold); color:var(--night); }
    .blog .bl-btn-whatsapp, .blog .bl-btn-whatsapp:hover { background:#1fa855; color:#fff; }
    .blog .bl-btn-outline, .blog .bl-btn-outline:hover { border:1.5px solid var(--night); color:var(--night); }

    /* Hero */
    .bl-hero { background:radial-gradient(1100px 480px at 85% -10%,#4b3a8f,transparent 60%),linear-gradient(160deg,var(--night),var(--night-2)); color:#fff; padding:36px 0 72px; }
    .bl-crumbs ol { display:flex; flex-wrap:wrap; gap:6px; list-style:none; font-size:.84rem; opacity:.8; margin-bottom:34px; }
    .bl-crumbs li + li::before { content:"›"; margin-right:6px; opacity:.6; }
    .blog .bl-crumbs a { color:#fff; text-decoration:none; }
    .blog .bl-crumbs a:hover { color:var(--gold); }
    .bl-hero-grid { display:grid; grid-template-columns:1fr; gap:52px; align-items:center; }
    .bl-hero-grid.has-image { grid-template-columns:1.25fr 1fr; }
    .bl-eyebrow { display:inline-block; font-size:.76rem; letter-spacing:2px; text-transform:uppercase; color:var(--gold); font-weight:700; margin-bottom:16px; }
    .blog h1 { font:500 clamp(2.1rem,4.4vw,3.3rem)/1.12 var(--serif); margin-bottom:20px; color:#fff; }
    .blog h1 em { color:var(--gold); }
    .bl-lead { font-size:1.14rem; opacity:.9; margin-bottom:26px !important; max-width:640px; }
    .bl-byline { display:flex; flex-wrap:wrap; gap:8px 18px; font-size:.86rem; opacity:.8; margin-bottom:28px; }
    .blog .bl-byline a, .blog .bl-lead a { color:var(--gold); }
    .bl-hero-img { border-radius:20px; overflow:hidden; border:1px solid rgba(255,255,255,.15); box-shadow:0 30px 60px rgba(0,0,0,.35); aspect-ratio:16/9; background:var(--night-2); }
    .bl-hero-img img { width:100%; height:100%; object-fit:cover; }

    /* Layout + table of contents */
    .bl-layout { display:grid; grid-template-columns:260px minmax(0,1fr); gap:56px; padding-top:64px; padding-bottom:8px; }
    .bl-layout.no-toc { grid-template-columns:minmax(0,860px); justify-content:center; }
    .bl-toc { position:sticky; top:92px; align-self:start; max-height:calc(100vh - 112px); overflow:auto; background:var(--card); border:1px solid var(--line); border-radius:var(--r); padding:22px; }
    .blog .bl-toc h2 { font:700 .76rem var(--sans); letter-spacing:2px; text-transform:uppercase; color:var(--gold-dk); margin-bottom:12px; }
    .bl-toc ol { list-style:none; counter-reset:t; font-size:.9rem; line-height:1.45; }
    .bl-toc li { counter-increment:t; margin-bottom:10px; }
    .blog .bl-toc li a { color:var(--muted); text-decoration:none; display:flex; gap:8px; }
    .bl-toc li a::before { content:counter(t,decimal-leading-zero); color:var(--gold); font-weight:700; font-size:.78rem; padding-top:2px; }
    .blog .bl-toc li a:hover, .blog .bl-toc li a.on { color:var(--ink); font-weight:600; }
    .blog .bl-toc .bl-btn { display:block; text-align:center; margin-top:16px; padding:11px; font-size:.88rem; }

    .bl-article { min-width:0; overflow-wrap:break-word; }
    .bl-section { margin-bottom:72px; }
    .blog .bl-article h2 { font:500 clamp(1.7rem,3vw,2.25rem)/1.2 var(--serif); margin-bottom:16px; color:var(--ink); }
    .blog .bl-article h3 { font:700 1.18rem/1.4 var(--sans); margin:28px 0 10px; }
    .blog .bl-article p { margin-bottom:16px; }

    .bl-prose h2:not(:first-child) { margin-top:40px; }
    .bl-prose ul, .bl-prose ol { padding-left:24px !important; margin-bottom:16px !important; }
    .bl-prose li { margin-bottom:8px; }
    .bl-prose img { border-radius:var(--r); margin:20px auto; height:auto !important; }
    .bl-prose blockquote { border-left:4px solid var(--gold); padding:4px 20px !important; margin:20px 0 !important; font:italic 1.15rem/1.6 var(--serif); color:var(--muted); }
    .bl-prose table { width:100%; border-collapse:collapse; background:var(--card); margin-bottom:16px; }
    .bl-prose td, .bl-prose th { border:1px solid var(--line); padding:10px 14px; }
    .bl-prose pre { background:var(--night); color:#fff; padding:18px; border-radius:var(--r); overflow-x:auto; font-size:.9rem; }

    .bl-takeaways { background:var(--gold-soft); border-radius:var(--r); padding:28px 30px; border-left:5px solid var(--gold); }
    .blog .bl-article .bl-takeaways h2 { font:700 .8rem var(--sans); letter-spacing:2px; text-transform:uppercase; color:var(--gold-dk); margin-bottom:12px; }
    .bl-takeaways ul { padding-left:20px !important; }
    .bl-takeaways li { margin-bottom:8px; }

    .bl-compare { display:grid; grid-template-columns:1fr auto 1fr; gap:16px; align-items:center; margin:24px 0; }
    .bl-q { border-radius:14px; padding:18px 20px; font:1.06rem/1.45 var(--serif); }
    .bl-q b { display:block; font:700 .7rem var(--sans); letter-spacing:1.5px; text-transform:uppercase; margin-bottom:6px; }
    .bl-q.weak { background:#f1ece2; color:var(--muted); }
    .bl-q.weak b { color:#a33; }
    .bl-q.strong { background:var(--night); color:#fff; }
    .bl-q.strong b { color:var(--gold); }
    .bl-compare .bl-to { color:var(--gold); font-size:1.6rem; }

    .bl-cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:16px; margin-top:20px; }
    .bl-card { background:var(--card); border:1px solid var(--line); border-radius:var(--r); padding:24px; }
    .bl-card .bl-n { font:500 2.4rem/1 var(--serif); color:var(--gold); margin-bottom:8px; }
    .blog .bl-article .bl-card h3 { margin:0 0 6px; font-size:1.05rem; }
    .blog .bl-article .bl-card p { margin:0; color:var(--muted); font-size:.95rem; }

    .bl-groups { display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-top:22px; }
    .bl-group { background:var(--card); border:1px solid var(--line); border-radius:var(--r); padding:26px; border-top:4px solid var(--gold); }
    .blog .bl-article .bl-group h3 { margin:0 0 12px; display:flex; align-items:center; gap:10px; }
    .bl-group h3 span { font-size:1.3rem; }
    .bl-group ol { padding-left:24px !important; }
    .bl-group li { margin-bottom:10px; font:1.04rem/1.5 var(--serif); }

    .bl-tip { display:flex; gap:14px; background:var(--gold-soft); border-radius:var(--r); padding:18px 22px; margin-top:22px; }
    .blog .bl-article .bl-tip p { margin:0; }

    .bl-tree { background:var(--night); border-radius:22px; padding:30px; color:#fff; margin:22px 0; }
    .bl-leaves { display:flex; flex-wrap:wrap; gap:10px 8px; justify-content:center; list-style:none; max-width:560px; margin:0 auto !important; }
    .bl-leaves li { background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.16); padding:7px 14px; border-radius:999px; font-size:.86rem; }
    .bl-trunk { height:40px; width:2px; margin:8px auto; background:linear-gradient(var(--gold),transparent); }
    .blog .bl-article .bl-root { background:var(--gold); color:var(--night); text-align:center; border-radius:12px; padding:14px; font-weight:700; letter-spacing:1px; margin:0; }

    .bl-cc { display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-top:20px; }
    .bl-cc > div { background:var(--card); border:1px solid var(--line); border-radius:var(--r); padding:26px; }
    .blog .bl-article .bl-cc h3 { margin:0 0 10px; font-size:1.05rem; }
    .bl-cc ul { list-style:none; }
    .bl-cc li { padding:9px 0 9px 28px; border-bottom:1px dashed var(--line); position:relative; color:var(--muted); font-size:.97rem; }
    .bl-cc li:last-child { border:0; }
    .bl-cc li::before { position:absolute; left:0; font-weight:700; }
    .bl-cc .yes li::before { content:"✓"; color:#2c7a45; }
    .bl-cc .no li::before { content:"✕"; color:#a33; }

    .bl-steps { list-style:none; counter-reset:s; display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:16px; margin-top:22px !important; }
    .bl-steps li { counter-increment:s; background:var(--card); border:1px solid var(--line); border-radius:var(--r); padding:22px; }
    .bl-steps li::before { content:counter(s); display:grid; place-items:center; width:40px; height:40px; border-radius:50%; background:var(--night); color:var(--gold); font:600 1.05rem var(--serif); margin-bottom:12px; }
    .blog .bl-article .bl-steps h3 { margin:0 0 4px; font-size:1rem; }
    .blog .bl-article .bl-steps p { margin:0; color:var(--muted); font-size:.92rem; line-height:1.55; }

    .bl-table-wrap { overflow-x:auto; margin-top:20px; border:1px solid var(--line); border-radius:var(--r); }
    .bl-table { width:100%; border-collapse:collapse; background:var(--card); font-size:.95rem; }
    .bl-table caption { text-align:left; padding:14px 18px; font-weight:600; color:var(--muted); font-size:.85rem; background:var(--card); }
    .bl-table th, .bl-table td { padding:14px 18px; text-align:left; border-top:1px solid var(--line); vertical-align:top; }
    .bl-table thead th { background:var(--night); color:#fff; font-weight:600; border:0; }
    .bl-table tbody th { font-weight:600; }

    .bl-figure img { border-radius:var(--r); margin:0 auto; }
    .bl-figure figcaption { text-align:center; color:var(--muted); font-size:.88rem; margin-top:10px; }
    .bl-video { aspect-ratio:16/9; border-radius:var(--r); overflow:hidden; background:var(--night); }
    .bl-video iframe { width:100%; height:100%; border:0; }

    .bl-about { background:linear-gradient(160deg,var(--night),var(--night-2)); color:#fff; border-radius:24px; padding:40px; display:grid; grid-template-columns:auto 1fr; gap:36px; align-items:center; }
    .bl-about.no-photo { grid-template-columns:1fr; }
    .blog .bl-article .bl-about h2 { color:#fff; }
    .bl-about .bl-about-text { opacity:.88; }
    .blog .bl-about a { color:var(--gold); }
    .bl-avatar { width:140px; height:140px; border-radius:50%; background:#fff; overflow:hidden; display:grid; place-items:center; box-shadow:0 0 0 8px rgba(201,150,46,.2); }
    .bl-avatar img { width:100%; height:100%; object-fit:contain; padding:12px; }
    .bl-stats { display:flex; gap:30px; flex-wrap:wrap; margin:18px 0; }
    .bl-stats b { display:block; font:500 2rem/1 var(--serif); color:var(--gold); }
    .bl-stats span { font-size:.8rem; opacity:.75; }
    .blog .bl-article .bl-note { font-size:.78rem; opacity:.65; margin:0; }

    .bl-faq details { background:var(--card); border:1px solid var(--line); border-radius:14px; margin-bottom:10px; }
    .bl-faq summary { cursor:pointer; list-style:none; padding:18px 22px; display:flex; justify-content:space-between; gap:16px; align-items:center; }
    .bl-faq summary::-webkit-details-marker { display:none; }
    .blog .bl-article .bl-faq summary h3 { margin:0; font-size:1.02rem; }
    .bl-faq summary::after { content:"+"; color:var(--gold); font-size:1.4rem; transition:transform .2s; flex-shrink:0; }
    .bl-faq details[open] summary::after { transform:rotate(45deg); }
    .bl-faq .bl-answer { padding:0 22px 2px; color:var(--muted); }

    .bl-related { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-top:20px; }
    .blog .bl-related a { display:block; background:var(--card); border:1px solid var(--line); border-radius:var(--r); padding:22px; text-decoration:none; color:var(--ink); transition:border-color .15s,transform .15s; }
    .blog .bl-related a:hover { border-color:var(--gold); transform:translateY(-2px); }
    .bl-related b { display:block; margin-bottom:4px; line-height:1.45; }
    .bl-related span { color:var(--muted); font-size:.9rem; }

    .bl-cta { text-align:center; background:radial-gradient(700px 260px at 50% 0%,var(--gold-soft),transparent 70%); border:1px solid var(--line); border-radius:24px; padding:56px 28px; }
    .bl-cta .bl-row { display:flex; gap:12px; justify-content:center; flex-wrap:wrap; margin-top:24px; }
    .blog .bl-article .bl-cta .bl-disclaimer { font-size:.8rem; color:var(--muted); margin:22px 0 0; }

    .bl-tags { display:flex; flex-wrap:wrap; gap:8px; list-style:none; margin-bottom:56px !important; }
    .blog .bl-tags a, .blog .bl-chips a { display:inline-block; border:1px solid var(--line); background:var(--card); border-radius:999px; padding:6px 14px; font-size:.86rem; text-decoration:none; color:var(--muted); }
    .blog .bl-tags a:hover, .blog .bl-chips a:hover { border-color:var(--gold); color:var(--ink); }
    .blog .bl-chips a.on { background:var(--night); border-color:var(--night); color:#fff; }

    /* Comments */
    .bl-comment { background:var(--card); border:1px solid var(--line); border-radius:var(--r); padding:18px 22px; margin-bottom:12px; }
    .bl-comment .bl-meta { font-size:.82rem; color:var(--muted); margin-bottom:6px !important; }
    .bl-comment .bl-meta b { color:var(--ink); font-size:.95rem; margin-right:8px; }
    .blog .bl-article .bl-comment .bl-body { margin:0; font-size:.98rem; }
    .bl-comment.reply { margin:12px 0 0 24px; background:var(--gold-soft); }
    .bl-badge { background:var(--night); color:var(--gold); border-radius:999px; padding:2px 8px; font-size:.7rem; font-weight:700; margin-right:8px; }
    .bl-form { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-top:20px; }
    .bl-form .full { grid-column:1 / -1; }
    .bl-form label { display:block; font-weight:600; font-size:.9rem; margin-bottom:4px; }
    .bl-form input, .bl-form textarea, .bl-search input { width:100%; padding:11px 14px; border:1px solid #d6cdbb; border-radius:12px; font:inherit; font-size:1rem; background:#fff; color:var(--ink); }
    .bl-hp { position:absolute; left:-9999px; }
    .bl-error { color:#b91c1c; font-size:.85rem; }
    .bl-success { background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; padding:14px 18px; border-radius:12px; font-weight:600; }

    /* Listing */
    .bl-list-hero { background:radial-gradient(900px 360px at 85% -20%,#4b3a8f,transparent 60%),linear-gradient(160deg,var(--night),var(--night-2)); color:#fff; padding:56px 0; }
    .bl-list-hero p { opacity:.85; max-width:640px; }
    .bl-toolbar { display:flex; flex-wrap:wrap; gap:16px; justify-content:space-between; align-items:center; padding-top:32px; }
    .bl-chips { display:flex; flex-wrap:wrap; gap:8px; }
    .bl-search { display:flex; gap:8px; min-width:min(320px,100%); }
    .blog .bl-search .bl-btn { padding:10px 18px; }
    .bl-posts { display:grid; grid-template-columns:repeat(3,1fr); gap:24px; padding-top:32px; padding-bottom:16px; }
    .bl-post { background:var(--card); border:1px solid var(--line); border-radius:var(--r); overflow:hidden; display:flex; flex-direction:column; position:relative; transition:transform .15s,border-color .15s; }
    .bl-post:hover { transform:translateY(-3px); border-color:var(--gold); }
    .bl-thumb { aspect-ratio:16/9; background:linear-gradient(160deg,var(--night),var(--night-2)); }
    .bl-thumb img { width:100%; height:100%; object-fit:cover; }
    .bl-post-body { padding:22px; display:flex; flex-direction:column; gap:8px; flex:1; }
    .blog .bl-post h2, .blog .bl-article .bl-post h3 { font:500 1.3rem/1.3 var(--serif); margin:0; }
    .blog .bl-post h2 a, .blog .bl-post h3 a { color:var(--ink); text-decoration:none; }
    .bl-post h2 a::after, .bl-post h3 a::after { content:""; position:absolute; inset:0; }
    .blog .bl-article .bl-post p { margin:0; }
    .bl-post .bl-summary { color:var(--muted); font-size:.95rem; line-height:1.6; }
    .bl-post .bl-kicker { font-size:.72rem; letter-spacing:1.5px; text-transform:uppercase; color:var(--gold-dk); font-weight:700; }
    .bl-post .bl-date { font-size:.82rem; color:var(--muted); margin-top:auto; }
    .bl-pages { display:flex; justify-content:center; align-items:center; gap:16px; padding:24px 0 56px; font-size:.95rem; }
    .bl-end { padding-bottom:56px; }

    .bl-mbar { display:none; }

    @media (max-width:1000px) {
        .bl-layout, .bl-layout.no-toc { grid-template-columns:minmax(0,1fr); gap:40px; }
        .bl-toc { position:static; max-height:none; }
        .bl-hero-grid.has-image { grid-template-columns:1fr; }
        .bl-related, .bl-posts { grid-template-columns:1fr 1fr; }
    }
    @media (max-width:680px) {
        .blog { font-size:17px; }
        .bl-groups, .bl-cc, .bl-related, .bl-posts, .bl-form, .bl-compare { grid-template-columns:1fr; }
        .bl-compare .bl-to { transform:rotate(90deg); text-align:center; }
        .bl-about { grid-template-columns:1fr; text-align:center; padding:30px; }
        .bl-avatar { margin:0 auto; }
        .bl-stats { justify-content:center; }
        .bl-search { width:100%; }
        .bl-mbar { display:flex; position:fixed; bottom:0; left:0; right:0; gap:8px; padding:10px 12px; background:rgba(27,22,56,.97); z-index:40; }
        .blog .bl-mbar .bl-btn { flex:1; display:flex; align-items:center; justify-content:center; text-align:center; padding:11px 10px; font-size:.85rem; line-height:1.3; }
        .blog .bl-mbar .bl-btn-gold { flex:2; }
        body:has(.bl-mbar) { padding-bottom:70px; }
    }
    @media (prefers-reduced-motion:reduce) { html { scroll-behavior:auto; } .blog * { transition:none !important; } }
</style>
