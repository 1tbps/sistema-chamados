#!/usr/bin/env python3
# Gera ROADMAP.md e progresso/index.html a partir de progresso/dados.json.
# Fonte unica da verdade: progresso/dados.json. Nao edite os gerados a mao.
import json, os, html
BASE=os.path.dirname(os.path.abspath(__file__)); ROOT=os.path.dirname(BASE)
d=json.load(open(os.path.join(BASE,'dados.json'),encoding='utf-8'))
ICON={'feito':'[x]','fazendo':'[~]','a_fazer':'[ ]'}
def stats(tarefas):
    f=sum(1 for t in tarefas if t['s']=='feito'); tot=len(tarefas)
    return f,tot,(round(f/tot*100) if tot else 0)
allt=[t for fase in d['fases'] for t in fase['tarefas']]
gf,gt,gp=stats(allt)
fazendo=[t['t'] for t in allt if t['s']=='fazendo']
# ---- ROADMAP.md ----
L=['# Roteiro e progresso\n',
   f"Atualizado em {d['atualizado']}. **{gf} de {gt} tarefas concluidas ({gp}%).**",
   "",
   "> Arquivo gerado por `progresso/gerar.py` a partir de `progresso/dados.json`. Nao edite a mao.",
   ""]
if fazendo: L+= [f"Em andamento agora: {', '.join(fazendo)}",""]
for fase in d['fases']:
    f,tot,p=stats(fase['tarefas'])
    L.append(f"## {fase['nome']}  ·  {f}/{tot} ({p}%)")
    for t in fase['tarefas']:
        L.append(f"- {ICON[t['s']]} {t['t']}")
    L.append("")
open(os.path.join(ROOT,'ROADMAP.md'),'w',encoding='utf-8').write("\n".join(L))
# ---- index.html ----
def bar(p,h=10):
    return f"<div style='height:{h}px;border-radius:999px;background:var(--track)'><div style='height:{h}px;width:{p}%;border-radius:999px;background:var(--bar)'></div></div>"
BADGE={'feito':("✓","var(--ok)","var(--okbg)"),'fazendo':("●","var(--doing)","var(--doingbg)"),'a_fazer':("○","var(--muted)","var(--chip)")}
cards=[]
for fase in d['fases']:
    f,tot,p=stats(fase['tarefas'])
    rows=[]
    for t in fase['tarefas']:
        sym,col,bg=BADGE[t['s']]
        deco='text-decoration:line-through;color:var(--muted)' if t['s']=='feito' else ''
        rows.append(f"<li style='display:flex;align-items:flex-start;gap:10px;padding:7px 0;border-bottom:1px solid var(--line2)'><span style='flex:none;width:20px;height:20px;border-radius:50%;background:{bg};color:{col};font-size:12px;display:flex;align-items:center;justify-content:center'>{sym}</span><span style='font-size:14px;line-height:1.5;{deco}'>{html.escape(t['t'])}</span></li>")
    cards.append(f"""<section style="background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px 20px;display:flex;flex-direction:column;gap:12px">
<div style="display:flex;align-items:baseline;justify-content:space-between;gap:10px"><h2 style="margin:0;font-size:17px;font-weight:600">{html.escape(fase['nome'])}</h2><span style="font-size:14px;color:var(--muted);font-weight:500">{f}/{tot} · {p}%</span></div>
{bar(p,8)}
<ul style="list-style:none;margin:4px 0 0;padding:0">{''.join(rows)}</ul>
</section>""")
H=f"""<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Progresso — {html.escape(d['titulo'])}</title>
<style>
:root{{--bg:#F4F6F9;--card:#FFFFFF;--line:#E2E8F0;--line2:#F1F5F9;--text:#0F172A;--muted:#5B6576;--track:#EEF2F7;--bar:#1D4ED8;--chip:#F1F5F9;--ok:#047857;--okbg:#ECFDF5;--doing:#C2410C;--doingbg:#FFF4EC}}
@media (prefers-color-scheme:dark){{:root{{--bg:#0E0F11;--card:#17181B;--line:#26282D;--line2:#1E1F23;--text:#EDEDEF;--muted:#8B8D94;--track:#26282D;--bar:#5B8DEF;--chip:#1E1F23;--ok:#86EFAC;--okbg:#10261F;--doing:#FDBA8C;--doingbg:#2B1D12}}}}
*{{box-sizing:border-box}}body{{margin:0;background:var(--bg);color:var(--text);font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,sans-serif}}
</style></head>
<body>
<div style="max-width:860px;margin:0 auto;padding:40px 20px 56px;display:flex;flex-direction:column;gap:22px">
<header style="display:flex;flex-direction:column;gap:14px">
<div style="display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:10px">
<div style="display:flex;flex-direction:column;gap:2px"><h1 style="margin:0;font-size:26px;font-weight:700;letter-spacing:-.01em">Progresso do projeto</h1><span style="font-size:14px;color:var(--muted)">{html.escape(d['titulo'])} · atualizado em {d['atualizado']}</span></div>
<div style="text-align:right"><div style="font-size:40px;font-weight:700;line-height:1">{gp}%</div><div style="font-size:13px;color:var(--muted)">{gf} de {gt} tarefas</div></div>
</div>
{bar(gp,14)}
{"<div style='padding:12px 14px;border-radius:10px;background:var(--doingbg);color:var(--doing);font-size:14px'><strong>Em andamento:</strong> "+html.escape(', '.join(fazendo))+"</div>" if fazendo else ""}
</header>
{''.join(cards)}
<footer style="text-align:center;font-size:12px;color:var(--muted);padding-top:8px">Gerado por progresso/gerar.py · © 2026 Fernando José Ardezzoni · 1tbps.com.br</footer>
</div>
</body></html>"""
open(os.path.join(BASE,'index.html'),'w',encoding='utf-8').write(H)
print(f"Gerado: ROADMAP.md e progresso/index.html — {gf}/{gt} ({gp}%)")
