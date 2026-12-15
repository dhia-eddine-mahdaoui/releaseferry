<?php
header("Content-Security-Policy: default-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header("Referrer-Policy: no-referrer");
?><!doctype html><html lang="en"><head><meta charset="utf-8"><title>Releaseferry · Compatibility</title><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="/style.css"><script defer src="/studio.js"></script></head><body>
<header><div class="wrap"><b class="brand"><svg width="36" height="30" viewBox="0 0 36 30" fill="currentColor"><path d="M0 5h26l-8 6H0zm0 9h19l-7 6H0zM1 24h23l12-10-5 13H6z"/></svg>Releaseferry</b><span class="divider">/</span><span>Compatibility lab</span><button id="import">Compare files</button></div></header>
<main class="wrap"><div class="top"><div><small>Release review &nbsp; / &nbsp; <span id="source">WordPress → Laravel</span></small><h1 id="title">Network notices</h1></div><div class="actions"><button id="run">↻ &nbsp; Replay</button><button id="download" class="primary" disabled>Export JSON ↓</button></div></div>
<p role="alert" id="error" hidden></p>
<section class="summary" id="summary" aria-live="polite"><span>Replaying captured responses…</span></section>
<div class="layout"><aside><section class="card" id="matrix"></section><section class="card" id="advice"></section></aside>
<section class="card results"><div class="line"><h2>Request evidence</h2><button id="filter" disabled>Failures only</button></div><div id="rows"></div></section></div>
<footer><span id="build"></span><span>Releaseferry &nbsp; / &nbsp; Local review</span></footer></main>
<dialog><div class="line"><h2>Compare local files</h2><button id="close" aria-label="Close">×</button></div>
<p>Choose a consumer contract and two response sets. Only the fields you declare are checked. This runs on the local server without saving your uploads.</p><form>
<label>Contract<input type="file" name="contract" accept=".json" required></label><label>Known working responses<input type="file" name="baseline" accept=".json" required></label><label>Candidate responses<input type="file" name="candidate" accept=".json" required></label>
<p>Use sanitised JSON only. Combined request limit 2 MB.</p><p role="alert" id="formError"></p><button class="primary">Run comparison →</button></form></dialog></body></html>
