<?php // Simple upload UI for sending files to WhatsApp via WAHA ?><!DOCTYPE html><html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>OrbitDrive</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Ccircle cx='8' cy='8' r='8' fill='%234e8cff'/%3E%3Ctext x='8' y='11' font-size='9' text-anchor='middle' fill='white'%3E🦞%3C/text%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root{--bg:#0a0a0f;--bg2:#090914;--fg:#e6eaf3;--muted:#94a3b8;--pri:#4e8cff;--pri-rgb:78,140,255;--acc:#ff6bcb;--ok:#22c55e;--err:#ef4444}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Inter,system-ui,sans-serif;color:var(--fg);background:radial-gradient(1200px 600px at 20% -10%,rgba(var(--pri-rgb),.18),transparent 60%),radial-gradient(1000px 500px at 120% 0%,rgba(255,107,203,.15),transparent 55%),var(--bg);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.wrap{width:100%;max-width:540px}
.brand{display:flex;align-items:center;gap:10px;margin-bottom:20px;color:#fff;opacity:.9;font-size:14px}
.badge{display:flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,var(--pri),var(--acc));font-size:18px}
.card{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.12);border-radius:16px;padding:28px;backdrop-filter:blur(10px)}
h1{font-size:24px;margin-bottom:8px;background:linear-gradient(135deg,var(--pri),var(--acc));-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.subtitle{color:var(--muted);font-size:14px;margin-bottom:24px}
label{display:block;font-weight:600;margin-bottom:8px;font-size:14px}
.input-group{margin-bottom:20px}
.row{display:flex;gap:8px}
select,input[type="tel"]{width:auto;padding:12px 14px;border-radius:10px;border:1px solid rgba(255,255,255,.16);background:rgba(10,10,15,.6);color:var(--fg);font-size:14px;transition:all .2s ease}
select:focus,input[type="tel"]:focus{outline:none;border-color:var(--pri);background:rgba(10,10,15,.8)}
select{cursor:pointer;flex:0 0 120px}
input[type="tel"]{flex:1 1 auto;min-width:0}
select option{background:#0a0a0f;color:var(--fg);padding:8px}
.filebox{display:flex;align-items:center;justify-content:center;min-height:100px;padding:20px;border-radius:12px;border:2px dashed rgba(255,255,255,.2);background:rgba(255,255,255,.02);cursor:pointer;text-align:center;color:var(--muted);transition:all .3s ease;margin-bottom:16px}
.filebox:hover{border-color:var(--pri);background:rgba(var(--pri-rgb),.05);color:var(--fg)}
.filebox.dragover{border-color:var(--acc);background:rgba(255,107,203,.08);transform:scale(1.02)}
.preview{display:flex;flex-direction:column;gap:8px;margin-bottom:16px;max-height:200px;overflow-y:auto}
.preview:empty{display:none}
.file-item{display:flex;align-items:center;justify-content:space-between;padding:10px 12px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:8px;font-size:13px;animation:slideIn .3s ease}
.file-name{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;margin-right:10px}
.file-size{color:var(--muted);font-size:12px;margin-right:10px}
.remove-btn{background:rgba(239,68,68,.2);color:var(--err);border:none;border-radius:6px;padding:4px 8px;cursor:pointer;font-size:12px;transition:all .2s ease}
.remove-btn:hover{background:var(--err);color:#fff}
.progress{height:6px;background:rgba(255,255,255,.08);border-radius:999px;overflow:hidden;margin-bottom:16px;opacity:0;transition:opacity .3s ease}
.progress.active{opacity:1}
.bar{height:100%;width:0;background:linear-gradient(90deg,var(--pri),#7c3aed);transition:width .3s ease}
.btn{width:100%;padding:14px;border:none;border-radius:10px;background:linear-gradient(135deg,var(--pri),#7c3aed);color:#fff;font-weight:600;font-size:15px;cursor:pointer;transition:all .3s ease;box-shadow:0 4px 20px rgba(var(--pri-rgb),.3)}
.btn:hover{transform:translateY(-2px);box-shadow:0 6px 30px rgba(var(--pri-rgb),.4)}
.btn:active{transform:translateY(0)}
.btn:disabled{opacity:.5;cursor:not-allowed;transform:none}
.msg{margin-top:12px;padding:10px 12px;border-radius:8px;font-size:13px;text-align:center;animation:slideIn .3s ease}
.msg.ok{background:rgba(34,197,94,.15);color:var(--ok);border:1px solid rgba(34,197,94,.3)}
.msg.err{background:rgba(239,68,68,.15);color:var(--err);border:1px solid rgba(239,68,68,.3)}
@keyframes slideIn{from{opacity:0;transform:translateY(-10px)}to{opacity:1;transform:translateY(0)}}
</style>
<meta name="robots" content="noindex"/>
</head>
<body>
<div class="wrap">
<div class="brand"><span class="badge">🚀</span><strong>OrbitDrive</strong></div>
<div class="card">
<h1>Send Files via WhatsApp</h1>
<p class="subtitle">Upload files and send them to any WhatsApp number</p>
<form id="uform">
<div class="input-group">
<label for="phone">Phone Number</label>
<div class="row">
<select id="country" required></select>
<input id="phone" name="phone" type="tel" inputmode="numeric" placeholder="5xxxxxxxx" required>
</div>
</div>
<div class="input-group">
<label>Upload Files</label>
<label class="filebox" id="filebox" onclick="event.preventDefault(); document.getElementById('status').textContent='Demo Mode: Uploading new files is disabled.'; document.getElementById('status').className='msg err'; document.getElementById('status').style.display='block'; setTimeout(() => document.getElementById('status').style.display='none', 3000);">
<input id="files" type="file" multiple style="display:none">
<span>Click or drag files here</span>
</label>
<div class="preview" id="preview">
    <div class="file-item">
        <span class="file-name">OrbitDrive_Showcase.mp4</span>
        <span class="file-size">12.4 MB</span>
        <button type="button" class="remove-btn" onclick="event.preventDefault(); document.getElementById('status').textContent='Demo Mode: Cannot delete files.'; document.getElementById('status').className='msg err'; document.getElementById('status').style.display='block'; setTimeout(() => document.getElementById('status').style.display='none', 3000);">✕</button>
    </div>
</div>
</div>
<div class="progress" id="progress"><div class="bar" id="pbar"></div></div>
<div class="hint" id="progressText" style="text-align:center;display:none"></div>
<button class="btn" type="submit">Send to WhatsApp</button>
<div class="msg" id="status" style="display:none"></div>
</form>
</div>
</div>
<script>
const countries = [
{code:'+1',name:'🇺🇸 USA/Canada',flag:'🇺🇸'},
{code:'+20',name:'🇪🇬 Egypt',flag:'🇪🇬'},
{code:'+27',name:'🇿🇦 South Africa',flag:'🇿🇦'},
{code:'+30',name:'🇬🇷 Greece',flag:'🇬🇷'},
{code:'+31',name:'🇳🇱 Netherlands',flag:'🇳🇱'},
{code:'+32',name:'🇧🇪 Belgium',flag:'🇧🇪'},
{code:'+33',name:'🇫🇷 France',flag:'🇫🇷'},
{code:'+34',name:'🇪🇸 Spain',flag:'🇪🇸'},
{code:'+39',name:'🇮🇹 Italy',flag:'🇮🇹'},
{code:'+40',name:'🇷🇴 Romania',flag:'🇷🇴'},
{code:'+41',name:'🇨🇭 Switzerland',flag:'🇨🇭'},
{code:'+43',name:'🇦🇹 Austria',flag:'🇦🇹'},
{code:'+44',name:'🇬🇧 UK',flag:'🇬🇧'},
{code:'+45',name:'🇩🇰 Denmark',flag:'🇩🇰'},
{code:'+46',name:'🇸🇪 Sweden',flag:'🇸🇪'},
{code:'+47',name:'🇳🇴 Norway',flag:'🇳🇴'},
{code:'+48',name:'🇵🇱 Poland',flag:'🇵🇱'},
{code:'+49',name:'🇩🇪 Germany',flag:'🇩🇪'},
{code:'+51',name:'🇵🇪 Peru',flag:'🇵🇪'},
{code:'+52',name:'🇲🇽 Mexico',flag:'🇲🇽'},
{code:'+53',name:'🇨🇺 Cuba',flag:'🇨🇺'},
{code:'+54',name:'🇦🇷 Argentina',flag:'🇦🇷'},
{code:'+55',name:'🇧🇷 Brazil',flag:'🇧🇷'},
{code:'+56',name:'🇨🇱 Chile',flag:'🇨🇱'},
{code:'+57',name:'🇨🇴 Colombia',flag:'🇨🇴'},
{code:'+58',name:'🇻🇪 Venezuela',flag:'🇻🇪'},
{code:'+60',name:'🇲🇾 Malaysia',flag:'🇲🇾'},
{code:'+61',name:'🇦🇺 Australia',flag:'🇦🇺'},
{code:'+62',name:'🇮🇩 Indonesia',flag:'🇮🇩'},
{code:'+63',name:'🇵🇭 Philippines',flag:'🇵🇭'},
{code:'+64',name:'🇳🇿 New Zealand',flag:'🇳🇿'},
{code:'+65',name:'🇸🇬 Singapore',flag:'🇸🇬'},
{code:'+66',name:'🇹🇭 Thailand',flag:'🇹🇭'},
{code:'+81',name:'🇯🇵 Japan',flag:'🇯🇵'},
{code:'+82',name:'🇰🇷 South Korea',flag:'🇰🇷'},
{code:'+84',name:'🇻🇳 Vietnam',flag:'🇻🇳'},
{code:'+86',name:'🇨🇳 China',flag:'🇨🇳'},
{code:'+90',name:'🇹🇷 Turkey',flag:'🇹🇷'},
{code:'+91',name:'🇮🇳 India',flag:'🇮🇳'},
{code:'+92',name:'🇵🇰 Pakistan',flag:'🇵🇰'},
{code:'+93',name:'🇦🇫 Afghanistan',flag:'🇦🇫'},
{code:'+94',name:'🇱🇰 Sri Lanka',flag:'🇱🇰'},
{code:'+95',name:'🇲🇲 Myanmar',flag:'🇲🇲'},
{code:'+98',name:'🇮🇷 Iran',flag:'🇮🇷'},
{code:'+212',name:'🇲🇦 Morocco',flag:'🇲🇦'},
{code:'+213',name:'🇩🇿 Algeria',flag:'🇩🇿'},
{code:'+216',name:'🇹🇳 Tunisia',flag:'🇹🇳'},
{code:'+218',name:'🇱🇾 Libya',flag:'🇱🇾'},
{code:'+220',name:'🇬🇲 Gambia',flag:'🇬🇲'},
{code:'+234',name:'🇳🇬 Nigeria',flag:'🇳🇬'},
{code:'+254',name:'🇰🇪 Kenya',flag:'🇰🇪'},
{code:'+255',name:'🇹🇿 Tanzania',flag:'🇹🇿'},
{code:'+256',name:'🇺🇬 Uganda',flag:'🇺🇬'},
{code:'+351',name:'🇵🇹 Portugal',flag:'🇵🇹'},
{code:'+352',name:'🇱🇺 Luxembourg',flag:'🇱🇺'},
{code:'+353',name:'🇮🇪 Ireland',flag:'🇮🇪'},
{code:'+354',name:'🇮🇸 Iceland',flag:'🇮🇸'},
{code:'+358',name:'🇫🇮 Finland',flag:'🇫🇮'},
{code:'+370',name:'🇱🇹 Lithuania',flag:'🇱🇹'},
{code:'+371',name:'🇱🇻 Latvia',flag:'🇱🇻'},
{code:'+372',name:'🇪🇪 Estonia',flag:'🇪🇪'},
{code:'+380',name:'🇺🇦 Ukraine',flag:'🇺🇦'},
{code:'+420',name:'🇨🇿 Czech Republic',flag:'🇨🇿'},
{code:'+421',name:'🇸🇰 Slovakia',flag:'🇸🇰'},
{code:'+880',name:'🇧🇩 Bangladesh',flag:'🇧🇩'},
{code:'+886',name:'🇹🇼 Taiwan',flag:'🇹🇼'},
{code:'+960',name:'🇲🇻 Maldives',flag:'🇲🇻'},
{code:'+961',name:'🇱🇧 Lebanon',flag:'🇱🇧'},
{code:'+962',name:'🇯🇴 Jordan',flag:'🇯🇴'},
{code:'+963',name:'🇸🇾 Syria',flag:'🇸🇾'},
{code:'+964',name:'🇮🇶 Iraq',flag:'🇮🇶'},
{code:'+965',name:'🇰🇼 Kuwait',flag:'🇰🇼'},
{code:'+966',name:'🇸🇦 Saudi Arabia',flag:'🇸🇦'},
{code:'+967',name:'🇾🇪 Yemen',flag:'🇾🇪'},
{code:'+968',name:'🇴🇲 Oman',flag:'🇴🇲'},
{code:'+970',name:'🇵🇸 Palestine',flag:'🇵🇸'},
{code:'+971',name:'🇦🇪 UAE',flag:'🇦🇪'},
{code:'+972',name:'🇮🇱 Israel',flag:'🇮🇱'},
{code:'+973',name:'🇧🇭 Bahrain',flag:'🇧🇭'},
{code:'+974',name:'🇶🇦 Qatar',flag:'🇶🇦'},
{code:'+977',name:'🇳🇵 Nepal',flag:'🇳🇵'},
{code:'+992',name:'🇹🇯 Tajikistan',flag:'🇹🇯'},
{code:'+993',name:'🇹🇲 Turkmenistan',flag:'🇹🇲'},
{code:'+994',name:'🇦🇿 Azerbaijan',flag:'🇦🇿'},
{code:'+995',name:'🇬🇪 Georgia',flag:'🇬🇪'},
{code:'+996',name:'🇰🇬 Kyrgyzstan',flag:'🇰🇬'},
{code:'+998',name:'🇺🇿 Uzbekistan',flag:'🇺🇿'}
];

const sel = document.getElementById('country');
// Sort by country name (without flag) and render as "Name (+code)"
countries
  .map(c => ({...c, label: c.name.replace(c.flag + ' ', '')}))
  .sort((a,b) => a.label.localeCompare(b.label))
  .forEach(c => {
    const opt = document.createElement('option');
    opt.value = c.code;
    opt.textContent = `${c.label} (${c.code})`;
    sel.appendChild(opt);
  });
// Set Egypt (+20) as default if present
if ([...sel.options].some(o => o.value === '+20')) {
  sel.value = '+20';
}

const form = document.getElementById('uform');
const filesInput = document.getElementById('files');
const filebox = document.getElementById('filebox');
const preview = document.getElementById('preview');
const statusEl = document.getElementById('status');
const progress = document.getElementById('progress');
const bar = document.getElementById('pbar');

let selectedFiles = [];

form.addEventListener('submit', async e => {
e.preventDefault();
const progressText = document.getElementById('progressText');
progress.classList.add('active');
progressText.style.display = 'block';
bar.style.width = '0%';
form.querySelector('.btn').disabled = true;

let pct = 0;
const interval = setInterval(() => {
    pct += Math.floor(Math.random() * 15) + 5;
    if (pct > 100) pct = 100;
    bar.style.width = pct + '%';
    progressText.textContent = `OrbitDrive_Showcase.mp4 ${pct}% · Overall ${pct}%`;
    if (pct === 100) {
        clearInterval(interval);
        showStatus('Demo Mode: File simulated as sent to WhatsApp successfully!', 'ok');
        setTimeout(() => {
            bar.style.width = '0%';
            progress.classList.remove('active');
            progressText.style.display = 'none';
            form.querySelector('.btn').disabled = false;
        }, 2000);
    }
}, 200);
});
</script>
</body>
</html>