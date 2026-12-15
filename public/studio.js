const $=s=>document.querySelector(s);
let data,report,custom=false,failOnly=false,consumer="current",release="breaking";
const labels={stable:"Original",breaking:"Candidate",bridge:"Fixed"};
function node(tag,text="",cls=""){
 const n=document.createElement(tag);n.textContent=text;n.className=cls;return n;
}
function button(title,fn,cls=""){
 const b=node("button",title,cls);b.onclick=fn;return b;
}
function draw(){
 report=custom?data:data.matrix[consumer][release];
 const invalid=report.decision==="invalid", pass=report.decision==="pass";
 const errors=row=>invalid?row.baseline:row.candidate;
 const failing=report.cases.filter(row=>errors(row).length);
 const count=failing.reduce((sum,r)=>sum+errors(r).length,0);
 const panel=$("#summary");panel.className="summary "+report.decision;
 const msg=node("div");
 msg.append(node("small",invalid?"Inconclusive":pass?"Checks passed":"Deployment blocked"),
 node("h2",invalid?"Check the baseline":pass?"Compatible on this run":failing.length+" of "+report.cases.length+" requests failed"));
 const meter=node("div","","meter");
 for(const row of report.cases.slice(0,20)){
  const bar=node("i","",errors(row).length?"broken":"");
  bar.title=row.case;meter.append(bar);
 }
 const side=node("div","","total");
 side.append(node("b",count+" field "+(count===1?"issue":"issues")),meter);
 panel.replaceChildren(msg,side);
 $("#title").textContent=custom?"File comparison":"Network notices";
 $("#source").textContent=custom?"Local contract":"WordPress → Laravel";
 $("#build").textContent=custom?"Schema checks only · No consumer executed":"WordPress "+data.wordpress+" captures   /   Laravel "+data.laravel+" replay   /   PHP "+data.php;
 const matrix=$("#matrix");matrix.hidden=custom;
 if(!custom){
  const table=node("div","","matrix");
  table.append(node("span","Provider"),node("span","Current"),node("span","Next"));
  for (const [key,label] of Object.entries(labels)){
   table.append(node("b",label));
   for(const v of ["current","next"]){
    const decision=data.matrix[v][key].decision;
    const b=button(decision==="pass"?"✓ Pass":"× Block",()=>{consumer=v;release=key;failOnly=false;draw()},decision);
    b.setAttribute("aria-label",label+" with "+v+" consumer");
    b.setAttribute("aria-pressed",String(v===consumer&&release===key));table.append(b);
   }
  }
  matrix.replaceChildren(node("h2","Release matrix"),node("p","Select a WordPress release and a Laravel consumer."),table);
 }
 const advice=$("#advice");
 const hint=custom?(invalid?"Correct the reference responses before comparing a release.":pass?"The declared checks passed. Replay your actual client before deploying.":"Correct the candidate fields or version the interface. Keep the old contract until clients migrate."):release==="bridge"?"Deploy the provider with both date fields first. Migrate consumers next. Retire the old field only after all callers move.":release==="stable"?"The original provider only supplies ends_at. The next consumer needs window.end.":"Keep ends_at alongside window.end. Preserve integer IDs and the in_progress state until existing consumers migrate.";
 advice.replaceChildren(node("small","Release guidance"),node("p",hint));
 if(!custom)advice.append(button(release==="bridge"?"Review candidate →":"Review fix →",()=>{release=release==="bridge"?"breaking":"bridge";failOnly=false;draw()},"quiet"));
 const rows=$("#rows");rows.replaceChildren();
 const list=failOnly?failing:report.cases;
 if(!list.length)rows.append(node("p","No failed requests.","empty"));
 for(const [i,row] of list.entries()){
  const problems=errors(row),details=node("details"),head=node("summary");
  const title=node("div");title.append(node("strong",row.case),node("code",row.route));
  const status=report.http?.[row.case];
  head.append(node("span",problems.length?"×":"✓",problems.length?"flag stop":"flag ok"),title,
   node("span",status?"HTTP "+status:problems.length?"Failed":"Passed","status"),node("span","⌄","arrow"));
  details.append(head);details.open=problems.length>0&&i<2;
  if(problems.length){
   const grid=node("div","","diff");
   grid.append(node("small","Path"),node("small","Expected"),node("small",invalid?"Baseline":"Received"));
   for(const issue of problems)grid.append(node("code",issue.path),node("span",issue.expected),node("span",issue.actual,"bad"));
   details.append(grid);
  }else details.append(node("p",invalid?"Baseline agrees with this case.":"No declared contract differences.","empty"));
  rows.append(details);
 }
 $("#filter").textContent=failOnly?"All requests":"Failures only";
 $("#filter").disabled=$("#download").disabled=false;
}
async function load(){
 $("#error").hidden=true;$("#run").disabled=true;
 try{
  const res=await fetch("/api.php",{cache:"no-store"});
  if(!res.ok)throw Error("Replay unavailable. Check the installed dependencies.");
  data=await res.json();custom=failOnly=false;draw();
 }catch(e){$("#error").textContent=e.message;$("#error").hidden=false;}
 finally{$("#run").disabled=false}
}
$("#run").onclick=load;
$("#import").onclick=()=>$("dialog").showModal();
$("#close").onclick=()=>$("dialog").close();
$("#filter").onclick=()=>{failOnly=!failOnly;draw()};
$("#download").onclick=()=>{
 const blob=new Blob([JSON.stringify(custom?report:{consumer,release,...data},null,2)],{type:"application/json"});
 const url=URL.createObjectURL(blob);const link=node("a");link.href=url;link.download="releaseferry-report.json";link.click();setTimeout(()=>URL.revokeObjectURL(url),500);
};
$("form").onsubmit=async e=>{
 e.preventDefault();
 $("#formError").textContent="";
 try{
  const files=new FormData(e.target),input={};let size=0;
  for(const [key,file] of files){
   size+=file.size;if(size>2000000)throw Error("Choose files under 2 MB combined.");
   input[key]=JSON.parse(await file.text());
  }
  const r=await fetch("/api.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(input)});
  const result=await r.json();if(!r.ok)throw Error(result.error);
  data=result;custom=true;failOnly=false;draw();$("dialog").close();e.target.reset();
 }catch(err){$("#formError").textContent=err.message}
};
load();
