<style>
* { box-sizing:border-box }
body { margin:0 auto; max-width:640px; padding:32px 16px; background:#101115; color:#f4f4fa; font:15px/1.5 system-ui,sans-serif; color-scheme:dark }
h1,h2,p { margin:0 }
h1 { font-size:clamp(20px,4vw,26px); letter-spacing:-.04em }
h2 { font-size:17px; font-weight:650 }
small,p,#status { font-size:13px; color:#b5b6c4 }
section { padding:20px; background:#1b1c23; border:1px solid #30313b; border-radius:18px; margin-top:14px }
.row,header,.head,.saved { display:flex; align-items:center; gap:10px }
header,.row { flex-wrap:wrap; justify-content:space-between }
button,input { font:inherit; cursor:pointer }
button,#name { padding:10px 14px; border:0; border-radius:10px; background:#30313c; color:inherit; font-weight:550; font-size:14px }
button:hover { filter:brightness(1.2) }
.primary,header button[aria-pressed=true] { background:#c1b2ff; color:#19142e }
.danger { color:#ffa3a8 }
input[type=color] { padding:0; border:0; background:none; width:42px; height:42px; flex:none }
input[type=color]::-webkit-color-swatch-wrapper { padding:0 }
input[type=color]::-webkit-color-swatch { border:0; border-radius:12px }
input[type=color]::-moz-color-swatch { border:0; border-radius:12px }
input[type=range] { flex:1; min-width:30px; accent-color:var(--tint,#c1b2ff); margin:0 }
.head { margin-top:16px }
.head { flex-wrap:wrap }
.temperatures { display:grid; grid-template-columns:repeat(5,1fr); gap:5px; width:100% }
.temperatures button { font-size:clamp(11px,3vw,13px); padding:9px 0; white-space:nowrap }
.temperatures button[aria-pressed=true] { background:var(--tint); color:#15151b; box-shadow:inset 0 0 0 2px #fff }
.temperatures button:first-child[aria-pressed=true] { background:#c1b2ff }
.head strong { min-width:56px; font-size:14px }
output { min-width:43px; text-align:right; font-variant-numeric:tabular-nums }
#name { flex:1; min-width:110px; background:#111218; cursor:text; font-weight:400 }
form { margin-top:14px }
.saved { flex-wrap:wrap; margin-top:10px; padding:12px; border-radius:10px; background:#22232c }
.saved[aria-current=true] { background:#393052 }
#selection { color:#d5caff; overflow-wrap:anywhere; flex:1; min-width:120px }
.snapshot-info { display:flex; align-items:center; gap:5px; flex:1; min-width:130px; overflow-wrap:anywhere }
.snapshot-info span { margin-left:6px }
.dot { flex:none; width:14px; height:14px; border-radius:50%; border:1px solid #ffffff30 }
#status { position:sticky; bottom:0; background:#101115; padding:14px 0 }
#status.error { color:#ffa3a8 }
@media(max-width:480px) {
    section { padding:14px }
    button { padding:10px }
    .saved .snapshot-info { flex-basis:100% }
}
</style>
