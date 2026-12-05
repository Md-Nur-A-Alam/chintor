/* ---------- statistics (numbers come from the statsData block, written by bdmo-db/tools/update_topic_map.py) ---------- */
var ST=JSON.parse($("statsData").textContent);
var CATKEY={p:"primary",j:"junior"};
var BAND={often:["ঘন ঘন","Often"],regular:["নিয়মিত","Regular"],sometimes:["মাঝেমধ্যে","Sometimes"],rare:["বিরল","Rare"]};
var sx={view:"all",sort:"share",more:false,open:"",n:20};
function nb(x){return pair(bn(x),x);}
function pct(x){return Math.round(x*100);}
function pc(x){return pair(bn(pct(x))+"%",pct(x)+"%");}
function cname(k){var c=ST.concepts[k];return pair(c[1],c[2]);}
function ctext(k){var c=ST.concepts[k];return T(c[1],c[2]);}
function aname(a){return pair(ST.areas[a][0],ST.areas[a][1]);}
function cat(){return ST.cats[CATKEY[state.seg]];}
function topArea(c){return Object.keys(c.areas).sort(function(a,b){return c.areas[b].share-c.areas[a].share;});}
function press(box,attr,val){Array.prototype.forEach.call($(box).querySelectorAll("button"),function(b){b.setAttribute("aria-pressed",b.getAttribute(attr)===val);});}
function chipRow(box,attr,list,val){
  $(box).innerHTML=list.map(function(x){return '<button type="button" class="chip" '+attr+'="'+x[0]+'" aria-pressed="'+(x[0]===val)+'">'+pair(x[1],x[2])+'</button>';}).join("");
}

function stHead(){
  var c=cat(),seg=state.seg,areas=topArea(c),a=areas[0],b=areas[1];
  $("stLead").innerHTML=pair(
    bn(ST.years[0])+"–"+bn(ST.years[ST.years.length-1])+" সালের (২০২৫ ছাড়া) "+bn(ST.total)+"টি প্রশ্ন টপিক ধরে ভাগ করে গোনা। প্রতিটি সালকে সমান ওজন দেওয়া হয়েছে।",
    ST.total+" questions from "+ST.years[0]+"–"+ST.years[ST.years.length-1]+" (no 2025), sorted by topic and counted. Every year carries the same weight.");
  var kpi=[[nb(c.printed),"ছাপা প্রশ্ন","printed questions"],[nb(c.distinct),"আলাদা প্রশ্ন","distinct questions"],[nb(c.papers),"প্রশ্নপত্র","question papers"],
    [pc(c.coverage[19][0]),"প্রশ্নের মূল ধারণা প্রথম ২০ টপিকে","of main ideas sit in the top 20 topics"]];
  $("stKpis").innerHTML=kpi.map(function(k){return '<div class="kpi"><b class="num one">'+k[0]+'</b><span class="k">'+pair(k[1],k[2])+'</span></div>';}).join("");
  var last=c.slots[7],first=c.slots[0],f=[];
  f.push([pc(c.areas[a].share+c.areas[b].share),ST.areas[a][0]+" আর "+ST.areas[b][0]+"ই মূল",ST.areas[a][1]+" and "+ST.areas[b][1]+" lead",
    "মোট প্রশ্নের এই অংশের মূল ধারণা এই দুই ক্ষেত্রের।","This share of all questions has its main idea in these two areas."]);
  f.push([pc(last.geo),"শেষ প্রশ্নে জ্যামিতি","Geometry in the last question",
    "৮ প্রশ্নের আঞ্চলিক পেপারে ৮ নম্বরে। ১ নম্বরে এই ভাগ মাত্র "+bn(pct(first.geo))+"%।","At number 8 of an 8-question regional paper. At number 1 it is only "+pct(first.geo)+"%."]);
  if(seg==="p"){
    var r=c.areas.comb.rounds.regional+c.areas.logic.rounds.regional,na=c.areas.comb.rounds.national+c.areas.logic.rounds.national;
    f.push([pc(na),"জাতীয়তে গণনা ও যুক্তি","Counting and logic at national","আঞ্চলিকে এই দুটি মিলিয়ে "+bn(pct(r))+"%; জাতীয় পর্বে প্রায় দ্বিগুণ।","Together they are "+pct(r)+"% at regional and about double at national."]);
  }else{
    var pf=c.concepts.proof.national;
    f.push([nb(pf[0]+"/"+pf[1]),"জাতীয় প্রশ্নে প্রমাণ","National questions asking for proof","প্রমাণ বা “দেখাও” আছে। বীজগণিতের ভাগও বাড়ে: "+bn(pct(c.areas.alg.rounds.regional))+"% থেকে "+bn(pct(c.areas.alg.rounds.national))+"%।",
      "They ask you to prove or show. Algebra also rises from "+pct(c.areas.alg.rounds.regional)+"% to "+pct(c.areas.alg.rounds.national)+"%."]);
  }
  f.push([nb(ST.sameTwoYears),"দুই বছরে হুবহু একই প্রশ্ন","Questions repeated word for word across years","শব্দ মিলিয়ে খুঁজে পাওয়া যায়নি। সংখ্যা বদলানো ছাঁচ আছে হাতে গোনা, তাই মুখস্থ নয়, কৌশল।","None found by matching the wording. Only a handful reuse a pattern with new numbers, so learn methods."]);
  var t=ST.twins["2023"];
  f.push([nb(t[0]+"/"+t[1]),"২০২৩-এ যমজ প্রশ্ন","Twin questions in 2023","জুনিয়রের এতগুলো প্রশ্ন প্রাইমারিতেও ছিল, হুবহু বা সংখ্যা বদলে। প্রাইমারির সেরারা জুনিয়রের প্রশ্নও করো।","This many Junior questions also appeared in Primary, as they were or with new numbers."]);
  f.push([pc(ST.must[CATKEY[seg]][1]),"“অবশ্যই” স্তর, জাতীয় পর্বে","The Must tier at national",
    "জাতীয় প্রশ্নের এই অংশের মূল ধারণা “অবশ্যই” স্তরে। সব পর্ব মিলিয়ে "+bn(pct(ST.must[CATKEY[seg]][0]))+"%।","Share of national main ideas inside the Must tier. Across all rounds it is "+pct(ST.must[CATKEY[seg]][0])+"%."]);
  $("stFind").innerHTML=f.map(function(x){return '<div class="ins"><span class="big num one">'+x[0]+'</span><h4>'+pair(x[1],x[2])+'</h4><p>'+pair(x[3],x[4])+'</p></div>';}).join("");
}

function areaValue(c,a){
  var v=c.areas[a];
  if(sx.view==="all") return v.share;
  if(v.rounds[sx.view]!==undefined) return v.rounds[sx.view];
  return v.per_year[sx.view];
}
function stBars(){
  var P=ST.cats.primary,J=ST.cats.junior,order=topArea(cat()),max=0,bh="",tb="";
  order.forEach(function(a){max=Math.max(max,areaValue(P,a),areaValue(J,a));});
  var top=Math.max(10,Math.ceil(max*10)*10);
  function bar(s,a,v){
    var tbn=SEGN[s][0]+" · "+ST.areas[a][0]+": "+bn(pct(v))+"%",ten=SEGN[s][1]+" · "+ST.areas[a][1]+": "+pct(v)+"%";
    return '<div class="bar '+s+'" tabindex="0" style="width:'+(v*100/top*100)+'%" data-tb="'+tbn+'" data-te="'+ten+'" aria-label="'+ten+'"><span class="v num one">'+pc(v)+'</span></div>';
  }
  order.forEach(function(a){
    var p=areaValue(P,a),j=areaValue(J,a);
    bh+='<div class="brow"><span class="lab one">'+aname(a)+'</span><div class="track">'+bar("p",a,p)+bar("j",a,j)+'</div></div>';
    tb+='<tr><td>'+aname(a)+'</td><td class="n one">'+pc(p)+'</td><td class="n one">'+pc(j)+'</td></tr>';
  });
  $("bars").innerHTML=bh;
  document.querySelector("#anTable tbody").innerHTML=tb;
  var ticks=[];for(var i=0;i<=5;i++){var n=Math.round(top*i/5);ticks.push("<span>"+pair(bn(n),n)+"</span>");}
  $("ticks").innerHTML=ticks.join("");
}

var SHORT={ar:["পাটি","Arith"],nt:["সংখ্যা","NT"],alg:["বীজ","Alg"],geo:["জ্যামিতি","Geo"],comb:["গণনা","Comb"],logic:["যুক্তি","Logic"]};
function stSlots(){
  var c=cat(),keys=Object.keys(ST.areas),max=0;
  c.slots.forEach(function(d){keys.forEach(function(a){max=Math.max(max,d[a]);});});
  var h='<thead><tr><th scope="col">'+pair("প্রশ্ন","No.")+'</th>'+keys.map(function(a){return '<th scope="col" title="'+T(ST.areas[a][0],ST.areas[a][1])+'">'+pair(SHORT[a][0],SHORT[a][1])+'</th>';}).join("")+'</tr></thead><tbody>';
  c.slots.forEach(function(d,i){
    h+='<tr><th scope="row">'+nb(i+1)+'</th>'+keys.map(function(a){var al=d[a]/max;return '<td class="'+(al>.62?'hi':'')+'" style="--a:'+Math.round(al*100)+'%">'+pc(d[a])+'</td>';}).join("")+'</tr>';
  });
  $("stSlots").innerHTML=h+"</tbody>";
}

var SORTS={share:["আসার হার","How often"],presence:["পেপারে থাকার সম্ভাবনা","Chance per paper"],main:["মূল ধারণা হিসেবে","As main idea"],national:["জাতীয় পর্ব","National round"]};
function sortValue(v){return sx.sort==="national"?v.rounds.national:v[sx.sort];}
function placeName(p){return p===null?["বলা যাচ্ছে না","Not enough to say"]:p<=.35?["শুরুর দিকে","Early"]:p>=.65?["শেষের দিকে","Late"]:["মাঝামাঝি","Middle"];}
function qaLink(keys){return "bdmo-questions.html#cat="+(state.seg==="p"?0:1)+"&t="+keys.join(",");}
function detail(k,v){
  var max=0;ST.years.forEach(function(y){max=Math.max(max,v.per_year[y]);});
  var cols=ST.years.map(function(y){var x=v.per_year[y];return '<div>'+nb(pct(x))+'<i style="height:'+(max?x/max*84:0)+'px"></i></div>';}).join("");
  var pl=placeName(v.place),tip=ST.tips[k];
  var rows=[["আসার হার","How often",pc(v.share)+' <span class="one">('+pc(v.ci[0])+'–'+pc(v.ci[1])+')</span>'],
    ["আঞ্চলিক পেপারে থাকে","In a regional paper",pc(v.presence)],["মূল ধারণা","As main idea",pc(v.main)],
    ["জাতীয় প্রশ্নে","National questions",nb(v.national[0]+"/"+v.national[1])],["পেপারে অবস্থান","Place in paper",pair(pl[0],pl[1])],
    ["কয় বছরে এসেছে","Years seen",nb(v.years_seen+"/"+ST.years.length)]];
  var ex=v.examples.slice(0,2).map(function(id){var q=ST.q[id];return '<blockquote>'+pair(esc(q[0]),esc(q[1]))+'<small class="num one">'+nb(id.slice(0,4))+' · '+pair(q[2],q[3])+'</small></blockquote>';}).join("");
  return '<div class="detail"><dl>'+rows.map(function(r){return '<dt class="one">'+pair(r[0],r[1])+'</dt><dd class="num one">'+r[2]+'</dd>';}).join("")+'</dl>'+
    '<div><h4 class="one">'+pair("সালভিত্তিক আসার হার (%)","Share by year (%)")+'</h4><div class="cols num one">'+cols+'</div><div class="colx num one">'+ST.years.map(function(y){return '<span>'+nb(y)+'</span>';}).join("")+'</div></div>'+
    (tip?'<div class="advice"><p><b class="one">'+pair("শেখো: ","Master: ")+'</b>'+pair(esc(tip[0]),esc(tip[2]))+'</p><p><b class="one">'+pair("সাবধান: ","Watch out: ")+'</b>'+pair(esc(tip[1]),esc(tip[3]))+'</p></div>':'')+
    '<div class="sample">'+(ex?'<h4 class="one">'+pair("নমুনা প্রশ্ন","Sample questions")+'</h4>'+ex:'')+'<a href="'+qaLink([k])+'">'+pair("এই টপিকের সব প্রশ্ন দেখো →","See every question on this topic →")+'</a></div></div>';
}
function stRank(){
  var c=cat(),keys=Object.keys(c.concepts).sort(function(a,b){return sortValue(c.concepts[b])-sortValue(c.concepts[a])||c.concepts[b].share-c.concepts[a].share;});
  var max=sortValue(c.concepts[keys[0]])||1,shown=sx.more?keys:keys.slice(0,12);
  var SUB={share:["শতকরা কতটি প্রশ্নে টপিকটি আছে (মূল বা সহায়ক)।","Per cent of questions that use the topic, as main or second idea."],
    presence:["একটি আঞ্চলিক পেপারে টপিকটির অন্তত একটি প্রশ্ন থাকার সম্ভাবনা।","Chance that one regional paper holds at least one such question."],
    main:["শতকরা কতটি প্রশ্নের প্রধান টপিক এটি।","Per cent of questions whose main topic this is."],
    national:["জাতীয় পর্বের শতকরা কতটি প্রশ্নে টপিকটি আছে। প্রশ্ন কম, তাই ওঠানামা বেশি।","Per cent of national questions using it. Few questions, so it jumps around."]};
  $("stRankSub").innerHTML=pair(SUB[sx.sort][0]+" কোনো সারিতে চাপলে বিস্তারিত খোলে।",SUB[sx.sort][1]+" Tap a row for detail.");
  $("stRank").innerHTML=shown.map(function(k,i){
    var v=c.concepts[k],open=sx.open===k,x=sortValue(v);
    var tr=v.trend==="up"?pair("↑ বাড়ছে","↑ rising"):v.trend==="down"?pair("↓ কমছে","↓ falling"):"";
    return '<li><button type="button" class="rrow" data-k="'+k+'" aria-expanded="'+open+'"><span class="i num one">'+nb(i+1)+'</span><span class="nm">'+cname(k)+'</span><span class="tr2"><span class="fl" style="width:'+(x/max*100)+'%"></span></span><span class="v num one">'+pc(x)+'</span><span class="tg one"><span class="trend">'+tr+'</span><span class="band '+v.band+'">'+pair(BAND[v.band][0],BAND[v.band][1])+'</span></span></button>'+(open?detail(k,v):"")+'</li>';
  }).join("");
  $("stMore").innerHTML=sx.more?pair("শুধু প্রথম ১২টি দেখাও","Show the top 12 only"):pair("সব "+bn(keys.length)+"টি টপিক দেখাও","Show all "+keys.length+" topics");
}

function stCover(){
  var c=cat(),n=sx.n,N=+$("stN").max;
  $("stNLab").innerHTML=pair("প্রথম "+bn(n)+"টি টপিক","Top "+n+" topics");
  var read=[[c.coverage[n-1][0],"প্রশ্নের মূল ধারণা চেনা থাকে","of questions: you know the main idea"],
    [c.coverage[n-1][1],"প্রশ্নের সব টপিক পড়া থাকে","of questions: you know every topic in it"],
    [c.backtest[n-1][0],"২০২৬ পরীক্ষা: আগের বছর দেখে বানানো তালিকা ২০২৬-এ যতটা খেটেছে","2026 test: a list built on earlier years, tried on 2026"]];
  $("stRead").innerHTML=read.map(function(r){return '<div><b class="num one">'+pc(r[0])+'</b><span class="k">'+pair(r[1],r[2])+'</span></div>';}).join("");
  $("stCovLegend").innerHTML='<span><i class="ln"></i>'+pair("মূল ধারণা চেনা","Main idea known")+'</span><span><i class="ln full"></i>'+pair("সব টপিক পড়া","All topics known")+'</span><span><i class="ln test"></i>'+pair("২০২৬ পরীক্ষা","2026 test")+'</span>';
  var svg=$("stCov"),W=Math.max(280,svg.clientWidth||svg.parentNode.clientWidth||600),H=260,l=36,r=14,t=10,b=24;
  svg.setAttribute("viewBox","0 0 "+W+" "+H);
  function X(i){return l+(W-l-r)*(i-1)/(N-1);}
  function Y(v){return t+(H-t-b)*(1-v);}
  function line(get,style){var d="";for(var i=1;i<=N;i++)d+=(i>1?"L":"M")+X(i).toFixed(1)+" "+Y(get(i-1)).toFixed(1);return '<path d="'+d+'" fill="none" '+style+' stroke-width="2" stroke-linejoin="round"/>';}
  function num(x){return lang==="en"?x:bn(x);}
  var g="";
  [0,.25,.5,.75,1].forEach(function(v){g+='<line x1="'+l+'" x2="'+(W-r)+'" y1="'+Y(v)+'" y2="'+Y(v)+'" stroke="var(--line)"/><text x="'+(l-6)+'" y="'+(Y(v)+4)+'" text-anchor="end">'+num(v*100)+'%</text>';});
  [1,10,20,30,40].forEach(function(i){g+='<text x="'+X(i)+'" y="'+(H-6)+'" text-anchor="middle">'+num(i)+'</text>';});
  g+=line(function(i){return c.coverage[i][1];},'stroke="var(--mut)"');
  g+=line(function(i){return c.backtest[i][0];},'stroke="var(--cc)" stroke-dasharray="5 5"');
  g+=line(function(i){return c.coverage[i][0];},'stroke="var(--cc)"');
  g+='<line x1="'+X(n)+'" x2="'+X(n)+'" y1="'+t+'" y2="'+(H-b)+'" stroke="var(--ink)" stroke-opacity=".45"/>';
  [[c.coverage[n-1][0],"var(--cc)"],[c.coverage[n-1][1],"var(--mut)"],[c.backtest[n-1][0],"var(--cc)"]].forEach(function(p){g+='<circle cx="'+X(n)+'" cy="'+Y(p[0])+'" r="4.5" fill="'+p[1]+'" stroke="var(--paper)" stroke-width="2"/>';});
  svg.innerHTML=g;
  $("stOrder").innerHTML=c.order.slice(0,n).map(function(k,i){return '<li><b class="num">'+nb(i+1)+'</b>'+cname(k)+'</li>';}).join("");
}
function covAt(e){
  var svg=$("stCov"),r=svg.getBoundingClientRect(),N=+$("stN").max,x=(e.clientX-r.left-36)/(r.width-50);
  var n=Math.max(1,Math.min(N,Math.round(x*(N-1))+1));
  if(n!==sx.n){sx.n=n;$("stN").value=n;stCover();}
}

function stMethod(){
  var m=ST.method;
  var rows=[["প্রতি সালের হার আলাদা করে হিসাব করে সাত সালের গড় নেওয়া, যাতে বেশি পেপারের বছর একাই ফল ঠিক না করে।","Each year's share is worked out first and the seven years are then averaged, so a year with many papers cannot decide the result."],
    ["২০১৯-এর "+bn(m.samples)+"টি নমুনা প্রশ্ন হিসাবে নেই। ২০২৫ ও ২০১৮-এর আগের প্রশ্ন ডেটাবেসে নেই।",m.samples+" sample questions of 2019 are left out. 2025 and years before 2019 are not in the database."],
    ["টপিক ট্যাগ একজন পাঠকের বিচার; স্বাধীন দ্বিতীয় যাচাই হয়নি। লম্বা ২৪৫টি প্রশ্ন আবার পড়ে প্রায় ৫%-এর ট্যাগ বদলানো হয়েছে।","Topic tags are one reader's judgement with no independent second check. Re-reading 245 long questions changed about 5% of them."],
    [bn(m.printed)+"টি প্রশ্নের "+bn(m.unchecked)+"টির লেখা শুধু যান্ত্রিকভাবে যাচাই করা; ভুল থেকে যেতে পারে।","The text of "+m.unchecked+" of "+m.printed+" questions has only had automated checks and may hold errors."],
    ["“বাড়ছে/কমছে” চিহ্ন দুর্বল ইঙ্গিত: ৬৫টি টপিক একসঙ্গে দেখলে কাকতালেই কয়েকটিতে বদল দেখা যায়।","The rising and falling marks are weak hints: with 65 topics, a few will appear to change by chance."],
    ["এটি চিন্তর-এর বিশ্লেষণ, অফিসিয়াল সিলেবাস বা ভবিষ্যদ্বাণী নয়।","This is Chintor's analysis, not an official syllabus or a prediction."]];
  $("stMethod").innerHTML=rows.map(function(r){return '<li>'+pair(r[0],r[1])+'</li>';}).join("");
}

/* the data strip on a topic card */
function topicData(id,domain){
  var v=cat().topics[id];
  if(!v) return domain==="skill"?"":'<div class="tdata one">'+pair("এই টপিক আলাদা করে গোনা হয়নি","Not counted separately")+'</div>';
  return '<div class="tdata one"><span class="band '+v.band+'">'+pair(BAND[v.band][0],BAND[v.band][1])+'</span>'+
    '<span>'+pair("প্রশ্নে ","In ")+'<b>'+pc(v.share)+'</b>'+pair(""," of questions")+'</span>'+
    '<span>'+pair("পেপারে থাকে ","In a paper ")+'<b>'+pc(v.presence)+'</b></span>'+
    '<span>'+pair("জাতীয়তে ","National ")+'<b>'+nb(v.national[0])+'</b>'+pair("টি","")+'</span>'+
    '<a href="'+qaLink(v.concepts)+'">'+pair("প্রশ্ন দেখো →","Questions →")+'</a>'+
    (ST.moved[id]?'<span class="moved">'+pair(ST.moved[id][0],ST.moved[id][1])+'</span>':'')+'</div>';
}
function topicShare(id){var v=cat().topics[id];return v?v.share:-1;}

function renderStats(){
  var s=state.seg;
  $("analysis").setAttribute("data-seg-colour",s);
  $("seg2").setAttribute("data-v",s);
  press("seg2","data-v",s);
  stHead();
  chipRow("stView","data-view",[["all","সব","All"],["selection","বাছাই","Selection"],["regional","আঞ্চলিক","Regional"],["national","জাতীয়","National"]].concat(ST.years.map(function(y){return [y,bn(y),y];})),sx.view);
  chipRow("stSort","data-sort",Object.keys(SORTS).map(function(k){return [k,SORTS[k][0],SORTS[k][1]];}),sx.sort);
  stBars(); stSlots(); stRank(); stCover(); stMethod();
}
$("seg2").addEventListener("click",function(e){var b=e.target.closest("button[data-v]");if(b) setSeg(b.getAttribute("data-v"));});
$("stView").addEventListener("click",function(e){var b=e.target.closest("button[data-view]");if(!b)return;sx.view=b.getAttribute("data-view");press("stView","data-view",sx.view);stBars();});
$("stSort").addEventListener("click",function(e){var b=e.target.closest("button[data-sort]");if(!b)return;sx.sort=b.getAttribute("data-sort");press("stSort","data-sort",sx.sort);stRank();});
$("stRank").addEventListener("click",function(e){var b=e.target.closest(".rrow");if(!b)return;var k=b.getAttribute("data-k");sx.open=sx.open===k?"":k;stRank();var a=$("stRank").querySelector('[data-k="'+k+'"]');if(a)a.focus({preventScroll:true});});
$("stMore").addEventListener("click",function(){sx.more=!sx.more;stRank();});
$("stN").addEventListener("input",function(){sx.n=+this.value;stCover();});
$("stCov").addEventListener("pointermove",function(e){if(e.pointerType==="mouse"&&e.buttons===0)return;covAt(e);});
$("stCov").addEventListener("pointerdown",covAt);
var covT;window.addEventListener("resize",function(){clearTimeout(covT);covT=setTimeout(stCover,150);});

var tip=$("tip");
function showTip(el,x,y){tip.textContent=lang==="en"?el.getAttribute("data-te"):el.getAttribute("data-tb");var w=tip.offsetWidth;var left=Math.min(Math.max(8,x-w/2),window.innerWidth-w-8);tip.style.left=left+"px";tip.style.top=(y-44)+"px";tip.classList.add("on");}
$("bars").addEventListener("pointermove",function(e){var b=e.target.closest(".bar");if(b) showTip(b,e.clientX,e.clientY); else tip.classList.remove("on");});
$("bars").addEventListener("pointerleave",function(){tip.classList.remove("on");});
$("bars").addEventListener("focusin",function(e){var b=e.target.closest(".bar");if(!b)return;var r=b.getBoundingClientRect();showTip(b,r.left+r.width/2,r.top);});
$("bars").addEventListener("focusout",function(){tip.classList.remove("on");});
window.addEventListener("scroll",function(){tip.classList.remove("on");},{passive:true});
